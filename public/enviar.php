<?php
/*
 * Formulário de orçamento da Slim Chalés. Roda no PHP-FPM da VPS; o nginx só executa este arquivo.
 *
 * As regras de validação são as mesmas de src/lib/validacao.ts. Se mudar uma, mude a outra.
 * A configuração (chave do Resend, e-mails, Turnstile) fica em config/contato.php, uma pasta acima
 * do site publicado (/var/www/slimchales/config/), fora do alcance do navegador.
 * Modelo: hospedagem/contato.exemplo.php.
 */

declare(strict_types=1);

const LIMITE_CORPO = 16000; // bytes
const LIMITE_POR_IP_PADRAO = 10; // pedidos
const JANELA_SEGUNDOS = 600; // 10 minutos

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
    $arquivo = dirname(__DIR__) . '/config/contato.php';
    if (!is_file($arquivo)) {
        return null;
    }
    $cfg = require $arquivo;
    return is_array($cfg) ? $cfg : null;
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
    $resposta = curl_exec($ch);
    curl_close($ch);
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

function enviarEmail(array $cfg, array $c): bool
{
    ['html' => $html, 'texto' => $texto] = montarEmail($c);
    $corpo = json_encode([
        'from' => $cfg['email_remetente'],
        'to' => $cfg['email_destino'],
        'reply_to' => $c['email'],
        'subject' => 'Novo orçamento — ' . str_replace(["\r", "\n"], ' ', $c['kit']) . ' — ' . $c['nome'],
        'html' => $html,
        'text' => $texto,
    ], JSON_UNESCAPED_UNICODE);

    $ch = curl_init('https://api.resend.com/emails');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $corpo,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $cfg['resend_api_key'], 'Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
    ]);
    $resposta = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $erroRede = curl_error($ch);
    curl_close($ch);

    if ($resposta === false || $status < 200 || $status >= 300) {
        // A resposta do Resend diz o motivo (ex.: domínio não verificado) e não contém a chave.
        $motivo = is_string($resposta) ? $resposta : 'sem resposta: ' . $erroRede;
        error_log('[contato] erro do Resend: HTTP ' . $status . ' ' . substr($motivo, 0, 300));
        return false;
    }
    return true;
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
if (linha($dados['empresa'] ?? '') !== '') {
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

if ($cfg === null || empty($cfg['resend_api_key']) || empty($cfg['email_destino']) || empty($cfg['email_remetente'])) {
    error_log('[contato] config/contato.php ausente ou incompleto');
    finalizar(false, 500, ['ok' => false, 'erro' => 'O envio está indisponível agora. Fale com a gente pelo WhatsApp.'], $formulario);
}

if (!empty($cfg['turnstile_secret'])) {
    $token = linha($dados['cf-turnstile-response'] ?? '');
    if ($token === '' || !turnstileValido($cfg['turnstile_secret'], $token, $ip)) {
        finalizar(false, 400, ['ok' => false, 'erro' => 'Não conseguimos confirmar o envio. Aguarde a verificação e tente de novo.'], $formulario);
    }
}

$cfg['email_destino'] = (array) $cfg['email_destino'];
if (!enviarEmail($cfg, $campos)) {
    finalizar(false, 502, ['ok' => false, 'erro' => 'Não foi possível enviar agora. Tente de novo ou fale pelo WhatsApp.'], $formulario);
}

finalizar(true, 200, ['ok' => true], $formulario);
