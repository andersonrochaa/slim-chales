// Gera a configuração do formulário (config/contato.json na VPS) a partir das variáveis de ambiente.
// O deploy do GitHub Actions passa os secrets para cá. Uso: node hospedagem/gerar-config.mjs saida.json
// Nunca imprime o e-mail nem a senha: o log do Actions mostra só o servidor e quantos destinatários há.
import { writeFileSync } from 'node:fs';

const saida = process.argv[2];
if (!saida) {
  console.error('Uso: node hospedagem/gerar-config.mjs saida.json');
  process.exit(1);
}

const e = process.env;
const lista = (valor) =>
  (valor || '')
    .split(',')
    .map((s) => s.trim())
    .filter(Boolean);

const config = {
  smtp_host: (e.SMTP_HOST || '').trim() || 'smtp.hostinger.com',
  smtp_porta: Number(e.SMTP_PORTA || 587),
  smtp_email: (e.SMTP_EMAIL || '').trim(),
  // A senha vai como está: espaços e símbolos fazem parte dela.
  smtp_senha: e.SMTP_SENHA || '',
  email_destino: lista(e.EMAIL_DESTINATARIOS),
  turnstile_secret: (e.TURNSTILE_SECRET || '').trim(),
  limite_por_ip: 10,
};

// JSON.stringify faz o escape certo de aspas, barras e qualquer caractere da senha.
// Permissão 644 de propósito: a action de SCP roda como outro usuário (uid 1000) e não lê um arquivo 600.
// O runner é descartável; na VPS o arquivo chega numa pasta 700 e o instalador grava com 640 (root:www-data).
writeFileSync(saida, JSON.stringify(config, null, 2) + '\n', { mode: 0o644 });

const faltando = ['SMTP_EMAIL', 'SMTP_SENHA', 'EMAIL_DESTINATARIOS'].filter((nome) => !(e[nome] || '').trim());
if (faltando.length) {
  console.log(`::warning::Faltam os secrets ${faltando.join(', ')}: o formulário vai responder que o envio está indisponível.`);
} else {
  console.log(`Configuração do formulário gerada: ${config.smtp_host}:${config.smtp_porta}, ${config.email_destino.length} destinatário(s).`);
}
