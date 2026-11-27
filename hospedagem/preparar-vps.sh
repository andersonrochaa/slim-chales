#!/usr/bin/env bash
# Prepara a VPS para a landing da Slim Chalés. Rode como root (ou com sudo), na VPS:
#   sudo bash preparar-vps.sh
# Precisa estar na mesma pasta de nginx-slimchales.conf e contato.exemplo.json.
#
# Pode rodar de novo: não apaga o config/contato.json preenchido e não sobrescreve o site do
# nginx que já existe (o certbot escreve o HTTPS nele). Para sobrescrever: FORCAR=1.
set -euo pipefail

PASTA=$(cd "$(dirname "$0")" && pwd)
SITE=/var/www/slimchales

[ "$(id -u)" -eq 0 ] || { echo "Rode como root: sudo bash $0"; exit 1; }

echo "== PHP-FPM com cURL e mbstring"
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq php-fpm php-curl php-mbstring >/dev/null
PHPV=$(php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;')
SOCK=/run/php/php${PHPV}-fpm.sock
systemctl enable --now "php${PHPV}-fpm"
echo "PHP $PHPV (socket $SOCK)"

echo "== Pastas em $SITE"
mkdir -p "$SITE/dist" "$SITE/config" "$SITE/cache"
chown root:www-data "$SITE/config"
chmod 750 "$SITE/config"
chown www-data:www-data "$SITE/cache"
chmod 750 "$SITE/cache"
if [ ! -f "$SITE/config/contato.json" ]; then
    cp "$PASTA/contato.exemplo.json" "$SITE/config/contato.json"
    echo "Criado $SITE/config/contato.json (modelo). O deploy do GitHub Actions preenche com os secrets."
else
    echo "$SITE/config/contato.json já existe: mantido."
fi
chown root:www-data "$SITE/config/contato.json"
chmod 640 "$SITE/config/contato.json"

echo "== Site no nginx"
if [ -d /etc/nginx/sites-available ]; then
    ARQUIVO=/etc/nginx/sites-available/slimchales
    ATIVO=/etc/nginx/sites-enabled/slimchales
else
    ARQUIVO=/etc/nginx/conf.d/slimchales.conf
    ATIVO=$ARQUIVO
fi
if [ -f "$ARQUIVO" ] && [ "${FORCAR:-0}" != 1 ]; then
    echo "$ARQUIVO já existe: mantido (FORCAR=1 sobrescreve e apaga o HTTPS do certbot)."
else
    sed "s#__PHP_FPM_SOCK__#$SOCK#" "$PASTA/nginx-slimchales.conf" > "$ARQUIVO"
fi
[ "$ATIVO" = "$ARQUIVO" ] || ln -sfn "$ARQUIVO" "$ATIVO"

if nginx -t; then
    systemctl reload nginx
    echo "nginx recarregado."
else
    rm -f "$ATIVO"
    echo "nginx -t falhou: o site novo foi desligado e os outros sites seguem como estavam."
    exit 1
fi

echo
echo "Pronto. Próximos passos:"
echo "  1. No GitHub, cadastre os secrets do e-mail: SMTP_EMAIL, SMTP_SENHA e EMAIL_DESTINATARIOS"
echo "  2. Publique: GitHub Actions -> \"Deploy na VPS\" -> Run workflow (ou VPS=usuario@IP bash scripts/publicar-vps.sh)"
echo "  3. Com o DNS apontando para cá: certbot --nginx -d www.slimchales.com.br -d slimchales.com.br"
