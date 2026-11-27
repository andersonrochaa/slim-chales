<?php
/*
 * Formulário de orçamento da Slim Chalés. Roda no PHP-FPM da VPS; o nginx só executa este arquivo.
 *
 * As regras de validação são as mesmas de src/lib/validacao.ts. Se mudar uma, mude a outra.
 * O e-mail sai por SMTP, pela caixa da empresa (padrão: smtp.hostinger.com:587 com STARTTLS, como a vitrine).
 * A configuração (SMTP, destinatários, Turnstile) fica em config/contato.json, uma pasta acima do site
 * publicado (/var/www/slimchales/config/), fora do alcance do navegador. O deploy do GitHub Actions gera
 * esse arquivo a partir dos secrets (hospedagem/gerar-config.mjs). Modelo: hospedagem/contato.exemplo.json.
 */

declare(strict_types=1);

const LIMITE_CORPO = 16000; // bytes
const LIMITE_POR_IP_PADRAO = 10; // pedidos
const JANELA_SEGUNDOS = 600; // 10 minutos
const NOME_REMETENTE = 'Slim Chalés';

const EMAIL_VALIDO = '/^[^\s@<>()\[\]\\\\,;:"]+@[^\s@<>()\[\]\\\\,;:"]+\.[a-z]{2,}$/i';
// Mesmos textos de src/data/conteudo.ts
const KITS = ['Kit Airbnb', 'Kit Sol', 'Kit Rio', 'Ainda não sei'];
const MONTAGENS = ['Quero orçar a montagem Slim Chalés', 'Vou montar com a minha equipe', 'Ainda não decidi'];

function responder(int $status, array $corpo): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($corpo, JSON_UNESCAPED_UNICODE);
    exit;
}

// Envio sem JavaScript: volta para uma página em vez de JSON.
function finalizar(bool $ok, int $status, array $corpo, bool $formulario): void
{
    if ($formulario) {
        header('Location: ' . ($ok ? '/obrigado' : '/#contato'), true, 303);
        exit;
    }
    responder($status, $corpo);
}

function carregarConfig(): ?array
{
    $arquivo = dirname(__DIR__) . '/config/contato.json';
    if (!is_file($arquivo)) {
        return null;
    }
    $cfg = json_decode((string) file_get_contents($arquivo), true);
    if (!is_array($cfg)) {
        return null;
    }
    // Destinatários: lista ou texto separado por vírgula. Só entram endereços válidos.
    $destino = $cfg['email_destino'] ?? [];
    $destino = is_string($destino) ? explode(',', $destino) : (array) $destino;
    $cfg['email_destino'] = array_values(array_filter(
        array_map(static fn($e) => trim((string) $e), $destino),
        static fn(string $e) => (bool) preg_match(EMAIL_VALIDO, $e)
    ));
    return $cfg;
}

// Uma linha só, sem espaços sobrando.
function linha($valor): string
{
    return is_string($valor) ? trim(preg_replace('/\s+/u', ' ', $valor) ?? '') : '';
}

function bloco($valor): string
{
    return is_string($valor) ? trim(str_replace(["\r\n", "\r"], "\n", $valor)) : '';
}

function digitos(string $valor): string
{
    return preg_replace('/\D/', '', $valor) ?? '';
}

function validarNome(string $valor): ?string
{
    $v = linha($valor);
    if ($v === '') {
        return 'Informe o seu nome.';
    }
    if (mb_strlen($v) > 100) {
        return 'Use no máximo 100 caracteres.';
    }
    if (mb_strlen($v) < 2 || !preg_match("/^\p{L}[\p{L}\s'.-]*$/u", $v)) {
        return 'Informe um nome válido, com pelo menos 2 letras.';
    }
    return null;
}

// WhatsApp é celular: 11 dígitos, DDD válido (11 a 99) e o 9 depois do DDD.
function validarWhatsapp(string $valor): ?string
{
    $d = digitos($valor);
    if ($d === '') {
        return 'Informe o seu WhatsApp.';
    }
    if (strlen($d) !== 11 || (int) substr($d, 0, 2) < 11 || $d[2] !== '9') {
        return 'Informe um celular com DDD, no formato (79) 99999-9999.';
    }
    return null;
}

function validarEmail(string $valor): ?string
{
    $v = trim($valor);
    if ($v === '') {
        return 'Informe o seu e-mail.';
    }
    if (mb_strlen($v) > 254 || !preg_match(EMAIL_VALIDO, $v)) {
        return 'Informe um e-mail válido.';
    }
    return null;
}

function validarCidade(string $valor): ?string
{
    $v = linha($valor);
    if ($v === '') {
        return 'Informe a cidade do terreno.';
    }
    if (mb_strlen($v) > 120) {
        return 'Use no máximo 120 caracteres.';
    }
    if (mb_strlen($v) < 2 || !preg_match("/^\p{L}[\p{L}\s'.,\/-]*$/u", $v)) {
        return 'Informe a cidade do terreno, como "Aracaju / SE".';
    }
    return null;
}

function validarKit(string $valor): ?string
{
    return in_array($valor, KITS, true) ? null : 'Escolha um kit ou "Ainda não sei".';
}

function validarMontagem(string $valor): ?string
{
    return in_array($valor, MONTAGENS, true) ? null : 'Escolha uma opção de montagem.';
}

function validarMensagem(string $valor): ?string
{
    return mb_strlen($valor) > 2000 ? 'Use no máximo 2000 caracteres.' : null;
}

function validar(array $c): array
{
    $regras = [
        'nome' => 'validarNome',
        'whatsapp' => 'validarWhatsapp',
        'email' => 'validarEmail',
        'kit' => 'validarKit',
        'cidade' => 'validarCidade',
        'montagem' => 'validarMontagem',
        'mensagem' => 'validarMensagem',
    ];
    $erros = [];
    foreach ($regras as $campo => $regra) {
        $msg = $regra($c[$campo]);
        if ($msg !== null) {
            $erros[$campo] = $msg;
        }
    }
    return $erros;
}

function turnstileValido(string $segredo, string $token, string $ip): bool
{
    $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    $corpo = ['secret' => $segredo, 'response' => $token];
    if ($ip !== '') {
        $corpo['remoteip'] = $ip;
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($corpo),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
    ]);
    // Sem curl_close(): não faz nada desde o PHP 8.0 e é obsoleto no 8.5 (o handle fecha sozinho).
    $resposta = curl_exec($ch);
    if (!is_string($resposta)) {
        return false;
    }
    $dados = json_decode($resposta, true);
    return is_array($dados) && ($dados['success'] ?? false) === true;
}

// Conta os pedidos por IP. O IP é guardado em hash, não em texto puro.
// Devolve false quando o IP passou do limite na janela de tempo.
function dentroDoLimite(string $ip, int $limite): bool
{
    $pasta = dirname(__DIR__) . '/cache/limite-contato';
    if (!is_dir($pasta) && !@mkdir($pasta, 0700, true)) {
        return true; // sem como gravar, não bloqueia o formulário
    }
    $arquivo = $pasta . '/' . hash('sha256', $ip) . '.json';
    $agora = time();
    $pedidos = [];
    if (is_file($arquivo)) {
        $lidos = json_decode((string) file_get_contents($arquivo), true);
        if (is_array($lidos)) {
            $pedidos = array_values(array_filter($lidos, static fn($t) => is_int($t) && $t > $agora - JANELA_SEGUNDOS));
        }
    }
    if (count($pedidos) >= $limite) {
        return false;
    }
    $pedidos[] = $agora;
    file_put_contents($arquivo, json_encode($pedidos), LOCK_EX);
    return true;
}

function montarEmail(array $c): array
{
    $linhas = [
        ['Nome', $c['nome']],
        ['WhatsApp', $c['whatsapp']],
        ['E-mail', $c['email']],
        ['Kit de interesse', $c['kit']],
        ['Cidade do terreno', $c['cidade']],
        ['Montagem', $c['montagem']],
        ['Mensagem', $c['mensagem'] !== '' ? $c['mensagem'] : '(sem mensagem)'],
    ];
    $e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $zap = 'https://wa.me/' . preg_replace('/^(?!55)(\d{10,11})$/', '55$1', digitos($c['whatsapp']));

    $tabela = '';
    foreach ($linhas as [$rotulo, $valor]) {
        $tabela .= '<tr><th align="left" valign="top" style="border-bottom:1px solid #ddd;white-space:nowrap">' . $e($rotulo)
            . '</th><td style="border-bottom:1px solid #ddd;white-space:pre-wrap">' . $e($valor) . "</td></tr>\n";
    }
    $html = '<!doctype html><html lang="pt-BR"><body style="font-family:Arial,sans-serif;color:#1a130f;line-height:1.5">'
        . '<h2 style="margin:0 0 16px">Novo pedido de orçamento</h2>'
        . '<table cellpadding="8" cellspacing="0" style="border-collapse:collapse;max-width:640px">' . "\n" . $tabela . '</table>'
        . '<p style="margin-top:16px"><a href="' . $e($zap) . '">Responder no WhatsApp</a> · ou responda este e-mail para falar com '
        . $e($c['nome']) . '.</p></body></html>';

    $texto = implode("\n", array_map(static fn($l) => $l[0] . ': ' . $l[1], $linhas));
    return ['html' => $html, 'texto' => $texto];
}

// ---------- E-mail por SMTP (STARTTLS + AUTH LOGIN) ----------

/** Lê a resposta do servidor, que pode ter várias linhas ("250-..." e, por último, "250 ..."). */
function smtpLer($conexao): array
{
    $texto = '';
    while (($linha = fgets($conexao, 1024)) !== false) {
        $texto .= $linha;
        if (strlen($linha) < 4 || $linha[3] === ' ') {
            break;
        }
    }
    return [(int) substr($texto, 0, 3), trim($texto)];
}

function smtpEscrever($conexao, string $dados): void
{
    while ($dados !== '') {
        $escritos = fwrite($conexao, $dados);
        if ($escritos === false || $escritos === 0) {
            throw new RuntimeException('a conexão caiu durante o envio');
        }
        $dados = substr($dados, $escritos);
    }
}

/** Manda um comando e confere o código da resposta. Se vier outro, lança a resposta do servidor. */
function smtpComando($conexao, ?string $comando, array $esperados, string $etapa): void
{
    if ($comando !== null) {
        smtpEscrever($conexao, $comando . "\r\n");
    }
    [$codigo, $texto] = smtpLer($conexao);
    if (!in_array($codigo, $esperados, true)) {
        throw new RuntimeException($etapa . ': ' . ($texto !== '' ? $texto : 'sem resposta'));
    }
}

// Cabeçalho com acentos (RFC 2047).
function cabecalhoUtf8(string $texto): string
{
    return '=?UTF-8?B?' . base64_encode($texto) . '?=';
}

function montarMensagem(string $de, array $para, string $responderPara, string $assunto, string $texto, string $html): string
{
    $limite = 'slimchales-' . bin2hex(random_bytes(12));
    $dominio = substr((string) strrchr($de, '@'), 1) ?: 'localhost';
    $partes = [
        'Date: ' . date('r'),
        'From: ' . cabecalhoUtf8(NOME_REMETENTE) . " <$de>",
        'To: ' . implode(', ', $para),
        'Reply-To: ' . $responderPara,
        'Subject: ' . cabecalhoUtf8($assunto),
        'Message-ID: <' . bin2hex(random_bytes(16)) . "@$dominio>",
        'MIME-Version: 1.0',
        "Content-Type: multipart/alternative; boundary=\"$limite\"",
        '',
        "--$limite",
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        '',
        rtrim(chunk_split(base64_encode($texto), 76, "\r\n")),
        "--$limite",
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        '',
        rtrim(chunk_split(base64_encode($html), 76, "\r\n")),
        "--$limite--",
    ];
    // Linha que começa com ponto ganha outro ponto: um ponto sozinho encerra a mensagem no SMTP.
    return preg_replace('/^\./m', '..', implode("\r\n", $partes)) ?? '';
}

function enviarEmail(array $cfg, array $c): bool
{
    $host = (string) ($cfg['smtp_host'] ?? 'smtp.hostinger.com');
    $porta = (int) ($cfg['smtp_porta'] ?? 587);
    $de = (string) $cfg['smtp_email'];
    $para = $cfg['email_destino'];
    ['html' => $html, 'texto' => $texto] = montarEmail($c);
    $mensagem = montarMensagem($de, $para, $c['email'], 'Novo orçamento — ' . $c['kit'] . ' — ' . $c['nome'], $texto, $html);

    // O certificado do servidor SMTP é conferido (nome e cadeia), como em qualquer conexão TLS.
    $contexto = stream_context_create(['ssl' => ['peer_name' => $host, 'verify_peer' => true, 'verify_peer_name' => true]]);
    $conexao = @stream_socket_client("tcp://$host:$porta", $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $contexto);
    if ($conexao === false) {
        error_log("[contato] SMTP: não conectou em $host:$porta ($errstr)");
        return false;
    }
    stream_set_timeout($conexao, 15);

    try {
        $ehlo = 'EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'localhost');
        smtpComando($conexao, null, [220], 'conexão');
        smtpComando($conexao, $ehlo, [250], 'EHLO');
        smtpComando($conexao, 'STARTTLS', [220], 'STARTTLS');
        if (!@stream_socket_enable_crypto($conexao, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
            throw new RuntimeException('TLS: não foi possível proteger a conexão (certificado inválido?)');
        }
        smtpComando($conexao, $ehlo, [250], 'EHLO com TLS');
        smtpComando($conexao, 'AUTH LOGIN', [334], 'login');
        smtpComando($conexao, base64_encode($de), [334], 'login (usuário)');
        smtpComando($conexao, base64_encode((string) $cfg['smtp_senha']), [235], 'login (senha)');
        smtpComando($conexao, "MAIL FROM:<$de>", [250], 'remetente');
        foreach ($para as $destino) {
            smtpComando($conexao, "RCPT TO:<$destino>", [250, 251], 'destinatário ' . $destino);
        }
        smtpComando($conexao, 'DATA', [354], 'DATA');
        smtpComando($conexao, $mensagem . "\r\n.", [250], 'envio');
        // A mensagem já foi aceita; o QUIT é só cortesia.
        @fwrite($conexao, "QUIT\r\n");
        return true;
    } catch (RuntimeException $e) {
        // A resposta do servidor diz o motivo (ex.: senha errada) e não contém a senha.
        error_log('[contato] SMTP: ' . substr($e->getMessage(), 0, 300));
        return false;
    } finally {
        fclose($conexao);
    }
}

// ---------- Fluxo ----------

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responder(405, ['ok' => false, 'erro' => 'Método não permitido.']);
}

// Só aceita envios vindos do próprio site.
$origem = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origem !== '') {
    $hostOrigem = parse_url($origem, PHP_URL_HOST);
    $hostSite = explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0];
    if ($hostOrigem !== $hostSite) {
        responder(403, ['ok' => false, 'erro' => 'Origem não permitida.']);
    }
}

$tipo = $_SERVER['CONTENT_TYPE'] ?? '';
$ehJson = stripos($tipo, 'application/json') !== false;
$ehFormulario = stripos($tipo, 'application/x-www-form-urlencoded') !== false
    || stripos($tipo, 'multipart/form-data') !== false;
if (!$ehJson && !$ehFormulario) {
    responder(415, ['ok' => false, 'erro' => 'Formato não suportado.']);
}
$formulario = $ehFormulario;

if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > LIMITE_CORPO) {
    responder(413, ['ok' => false, 'erro' => 'Mensagem grande demais.']);
}

if ($ehJson) {
    $bruto = (string) file_get_contents('php://input', false, null, 0, LIMITE_CORPO + 1);
    if (strlen($bruto) > LIMITE_CORPO) {
        responder(413, ['ok' => false, 'erro' => 'Mensagem grande demais.']);
    }
    $dados = json_decode($bruto, true);
    if (!is_array($dados)) {
        responder(400, ['ok' => false, 'erro' => 'Não foi possível ler o formulário.']);
    }
} else {
    $dados = $_POST;
}

$cfg = carregarConfig();
// Honeypot: robô preencheu o campo escondido. Finge sucesso e não envia nada.
if (linha($dados['nao_preencha'] ?? '') !== '') {
    error_log('[contato] descartado: campo da armadilha antispam preenchido (nada foi enviado)');
    finalizar(true, 200, ['ok' => true], $formulario);
}

$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$limite = (int) ($cfg['limite_por_ip'] ?? LIMITE_POR_IP_PADRAO);
if (!dentroDoLimite($ip, $limite)) {
    finalizar(false, 429, ['ok' => false, 'erro' => 'Muitos pedidos seguidos. Aguarde alguns minutos ou fale pelo WhatsApp.'], $formulario);
}

$campos = [
    'nome' => linha($dados['nome'] ?? ''),
    'whatsapp' => linha($dados['whatsapp'] ?? ''),
    'email' => strtolower(linha($dados['email'] ?? '')),
    'kit' => linha($dados['kit'] ?? ''),
    'cidade' => linha($dados['cidade'] ?? ''),
    'montagem' => linha($dados['montagem'] ?? ''),
    'mensagem' => bloco($dados['mensagem'] ?? ''),
];

$erros = validar($campos);
if ($erros) {
    finalizar(false, 422, ['ok' => false, 'erro' => 'Confira os campos destacados.', 'campos' => $erros], $formulario);
}

if ($cfg === null || empty($cfg['smtp_email']) || empty($cfg['smtp_senha']) || $cfg['email_destino'] === []) {
    error_log('[contato] config/contato.json ausente ou incompleto (smtp_email, smtp_senha ou email_destino)');
    finalizar(false, 500, ['ok' => false, 'erro' => 'O envio está indisponível agora. Fale com a gente pelo WhatsApp.'], $formulario);
}

if (!empty($cfg['turnstile_secret'])) {
    $token = linha($dados['cf-turnstile-response'] ?? '');
    if ($token === '' || !turnstileValido($cfg['turnstile_secret'], $token, $ip)) {
        finalizar(false, 400, ['ok' => false, 'erro' => 'Não conseguimos confirmar o envio. Aguarde a verificação e tente de novo.'], $formulario);
    }
}

if (!enviarEmail($cfg, $campos)) {
    finalizar(false, 502, ['ok' => false, 'erro' => 'Não foi possível enviar agora. Tente de novo ou fale pelo WhatsApp.'], $formulario);
}

error_log('[contato] SMTP aceitou o envio para ' . count($cfg['email_destino']) . ' destinatário(s)');
finalizar(true, 200, ['ok' => true], $formulario);
