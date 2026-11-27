#!/usr/bin/env bash
# Instala uma versão do site na VPS: extrai numa pasta nova e troca de uma vez, então o site nunca
# fica pela metade. Chamado pelo deploy do GitHub Actions (.github/workflows/deploy-vps.yml) e pelo
# scripts/publicar-vps.sh. Uso, na VPS, como root ou com sudo:
#   sudo bash instalar-site.sh /tmp/slimchales/slimchales-dist.tgz [/tmp/slimchales/contato.json]
# O segundo arquivo (opcional) é a configuração do formulário que o Actions gera dos secrets.
set -euo pipefail

PACOTE=${1:?Informe o .tgz do site}
CONFIG=${2:-}
SITE=/var/www/slimchales

[ "$(id -u)" -eq 0 ] || { echo "Rode como root: sudo bash $0 $*"; exit 1; }
[ -d "$SITE/config" ] || { echo "A VPS ainda não foi preparada: rode hospedagem/preparar-vps.sh (ver README)."; exit 1; }

rm -rf "$SITE/dist.novo" "$SITE/dist.antigo"
mkdir -p "$SITE/dist.novo"
tar -xzf "$PACOTE" -C "$SITE/dist.novo"
if [ ! -f "$SITE/dist.novo/index.html" ]; then
    rm -rf "$SITE/dist.novo"
    echo "O pacote não tem index.html: nada foi trocado."
    exit 1
fi
chmod -R a+rX "$SITE/dist.novo"

# Configuração do formulário: só o root escreve e só o PHP (www-data) lê. A cópia temporária some.
if [ -n "$CONFIG" ]; then
    install -o root -g www-data -m 640 "$CONFIG" "$SITE/config/contato.json"
    rm -f "$CONFIG"
    rm -f "$SITE/config/contato.php" # formato antigo (Resend), não é mais usado
    echo "Configuração do formulário atualizada."
fi

if [ -d "$SITE/dist" ]; then mv "$SITE/dist" "$SITE/dist.antigo"; fi
mv "$SITE/dist.novo" "$SITE/dist"
rm -rf "$SITE/dist.antigo"
rm -f "$PACOTE"

echo "Publicado: $(find "$SITE/dist" -type f | wc -l) arquivos em $SITE/dist"
