<?php
/*
 * Modelo da configuração do formulário (enviar.php).
 *
 * O preparar-vps.sh copia este arquivo para /var/www/slimchales/config/contato.php, fora da pasta
 * pública. Preencha lá, na VPS (sudo nano /var/www/slimchales/config/contato.php).
 * Não suba o arquivo preenchido para o GitHub.
 */
return [
    // Chave da API do Resend (resend.com/api-keys)
    'resend_api_key' => '',

    // Quem recebe os pedidos. Pode ser mais de um endereço.
    'email_destino' => ['orcamento@seudominio.com.br'],

    // Remetente, num domínio verificado no Resend
    'email_remetente' => 'Slim Chalés <orcamento@seudominio.com.br>',

    // Cloudflare Turnstile (opcional). Deixe vazio para desligar.
    // Se usar, a chave do site (PUBLIC_TURNSTILE_SITE_KEY) também precisa estar no build.
    'turnstile_secret' => '',

    // Pedidos por IP a cada 10 minutos. Passou disso, o formulário recusa.
    'limite_por_ip' => 10,
];
