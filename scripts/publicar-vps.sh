#!/usr/bin/env bash
# Gera o site e publica na VPS pelo seu computador, sem o GitHub Actions (no Windows, pelo Git Bash),
# na raiz do projeto:
#   VPS=usuario@IP bash scripts/publicar-vps.sh
# Opcionais:
#   SSH_OPTS="-i ~/.ssh/minha_chave -p 22"     chave e porta do SSH
#   SITE_URL=https://www.slimchales.com.br     domínio usado no canonical, sitemap e Open Graph
# Na VPS, o usuário precisa ser root ou ter sudo sem senha. Antes, rode uma vez o hospedagem/preparar-vps.sh.
set -euo pipefail

: "${VPS:?Defina a VPS. Ex.: VPS=root@200.0.0.1 bash scripts/publicar-vps.sh}"
SITE_URL=${SITE_URL:-https://www.slimchales.com.br}
SSH_OPTS=${SSH_OPTS:-}

cd "$(dirname "$0")/.."

echo "== Build ($SITE_URL)"
SITE_URL="$SITE_URL" npm run build

echo "== Envio e instalação em $VPS"
PACOTE=$(mktemp -d)
trap 'rm -rf "$PACOTE"' EXIT
tar -czf "$PACOTE/slimchales-dist.tgz" -C dist .
cp hospedagem/instalar-site.sh "$PACOTE/"

# Uma conexão só: envia o site e o instalador e instala, do mesmo jeito que o deploy do GitHub Actions.
# shellcheck disable=SC2086
tar -C "$PACOTE" -cf - . | ssh $SSH_OPTS "$VPS" "rm -rf /tmp/slimchales && mkdir -p /tmp/slimchales \
  && tar -xf - -C /tmp/slimchales \
  && sudo bash /tmp/slimchales/instalar-site.sh /tmp/slimchales/slimchales-dist.tgz"
