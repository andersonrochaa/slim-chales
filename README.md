# Slim Chalés — landing page

Astro 7 + Tailwind 4, página estática com uma única rota de servidor (`/api/contato`) na Vercel.

## Rodar

```bash
npm install
cp .env.example .env   # preencha as chaves
npm run dev            # http://localhost:4321
npm run build          # gera .vercel/output
```

## Antes de publicar: o que ainda falta

O layout segue o protótipo em `referencias/imagens/` (fora de `public/` para não ir ao ar). O protótipo ainda tem o nome antigo, SunChalés; o site é da Slim Chalés. Os textos entre [colchetes] aparecem assim no site até serem trocados:

| O quê | Onde |
|---|---|
| E-mail e CNPJ | `src/data/conteudo.ts` → `empresa` |
| O que acompanha "Portas e janelas" e "Projeto e manual de montagem" | `src/data/conteudo.ts` → `itensDoKit` |

Kits e preços: Airbnb 15,6 m², sem mezanino (R$ 29.000); Sol 28,2 m², com mezanino incluso (R$ 57.500); e Rio 50,2 m², com mezanino incluso (R$ 110.500), conforme a tabela enviada pela empresa. Prazo (60 dias úteis) e frete grátis até 100 km de Aracaju vêm do protótipo.

### Imagens

- Fotos dos chalés: `src/assets/images/chale-a-frame-15m2-kit-airbnb*.jpg` (Kit Airbnb, enviada pela equipe de design), `chale-a-frame-28m2-kit-sol*.jpg` (Kit Sol) e `chale-a-frame-54m2-kit-rio*.jpg` (Kit Rio), em até três versões: 4:3 inteira, quadrada (cards) e, no Rio, um recorte alto para o banner no desktop. O card "Por dentro" usa `interior-chale-a-frame-quarto*.jpg`. O nome do arquivo aparece no endereço final da imagem e ajuda no Google Imagens. Os originais em PNG ficam em `referencias/fotos/`.
- **As duas fotos foram geradas por IA** (o PNG original traz a assinatura C2PA da OpenAI, que some ao converter). Troque por fotos de um chalé construído assim que houver.
- Fotos e textos alternativos ficam num lugar só: `src/data/imagens.ts`. Banner, cards e fotos dos kits saem em AVIF (qualidade 50), com WebP (68) de reserva, pelo componente `src/components/Foto.astro`.
- Plantas (`planta-*.jpg`): as do Sol e do Rio foram recortadas do protótipo; a do Airbnb, da prancha da equipe de design (`referencias/imagens/planta-kit-airbnb-original.png`).
- `logo-slim-chales.png`: logo dourado da Slim Chalés (header e rodapé).

### Vídeo do banner

- Fonte: `referencias/videos/chale-a-frame-original-1080p.mp4` (5,9 s, 1080p). Fica fora de `public/` para não ir ao ar. No site entram só os primeiros 4,4 s: os últimos 1,5 s (cena do deck) foram cortados.
- No site: `public/videos/chale-a-frame-banner-*.mp4`, sem áudio, já recortados no formato do banner: desktop 816×866 e celular 720×540, cada um em AV1 (navegadores novos) e H.264 (os demais). Entre 0,6 e 0,9 MB.
- A foto do Kit Rio aparece primeiro e conta para o LCP. O vídeo só é baixado depois que a página carregou, entra por cima com fade, pausa fora da tela e tem botão de pausar. Com "reduzir movimento" ou "economia de dados" ligados, não toca sozinho.
- Para trocar o vídeo, gere os quatro arquivos com os mesmos nomes. Os comandos do ffmpeg estão abaixo; ajuste o `crop` se o enquadramento mudar.

```bash
D="crop=1018:1080:451:0,scale=816:866:flags=lanczos"   # desktop (recorte alto)
C="crop=1440:1080:240:0,scale=720:540:flags=lanczos"   # celular (4:3)
X264="-c:v libx264 -preset slow -crf 27 -profile:v high -pix_fmt yuv420p -g 48 -movflags +faststart -an"
AV1="-c:v libaom-av1 -crf 38 -b:v 0 -cpu-used 4 -row-mt 1 -pix_fmt yuv420p -g 48 -movflags +faststart -an"
T=4.4167   # duração usada: o original menos os últimos 1,5 s
ffmpeg -i original.mp4 -t $T -vf "$D" $X264 public/videos/chale-a-frame-banner-desktop.mp4
ffmpeg -i original.mp4 -t $T -vf "$C" $X264 public/videos/chale-a-frame-banner-celular.mp4
ffmpeg -i original.mp4 -t $T -vf "$D" $AV1  public/videos/chale-a-frame-banner-desktop-av1.mp4
ffmpeg -i original.mp4 -t $T -vf "$C" $AV1  public/videos/chale-a-frame-banner-celular-av1.mp4
```

### Fora da página (arquivos que sobraram)

A seção 3D não está no protótipo e não aparece na página, mas ainda está no projeto: `src/components/Visualizador3D.astro`, `src/assets/images/3d-kit-*.jpg`, `src/three/`, `src/scripts/model-viewer.ts`, `scripts/gerar-modelos.mjs` e as dependências `three` e `@google/model-viewer`. As pastas `public/models/` e `public/texturas/` já foram apagadas, então o gerador de modelos não funciona mais.

## SEO e compartilhamento

- `<head>` em `src/layouts/Base.astro`: title, description, canonical, robots, Open Graph (WhatsApp, Facebook, Instagram, LinkedIn), X/Twitter, ícones e manifest.
- Dados estruturados (schema.org) em `src/pages/index.astro`: `Organization` (com endereço em Aracaju/SE, fundador e Instagram), `WebSite` e um `Product` por kit, com preço em reais. Telefone e e-mail entram sozinhos quando deixarem de estar [entre colchetes] em `conteudo.ts`.
- `/robots.txt` e `/sitemap.xml` são gerados no build (`src/pages/robots.txt.ts` e `sitemap.xml.ts`). O sitemap lista também as fotos e as plantas (sitemap de imagens do Google). A página `/obrigado` tem `noindex`.
- Fotos para o Google: cada kit tem imagem em 1:1, 4:3 e 16:9 nos dados estruturados, e a página aponta a foto principal (`primaryImageOfPage`). Se o Google vai mostrar miniaturas no resultado, ele decide; isso só aumenta as chances.
- Ícones em `public/`: `favicon.ico` (16, 32 e 48 px), `favicon.svg`, `favicon-96x96.png`, `apple-touch-icon.png` e os do manifest (`site.webmanifest`). O Google pede favicon em múltiplos de 48 px. Todos saem do símbolo do sol do logo, com traço mais grosso para ler a 16 px.
- `logo-slim-chales-512.png`: logo para o Google (painel da empresa), sobre fundo escuro.

Para indexar:

1. Cadastre `SITE_URL` com o domínio final (ex.: `https://www.slimchales.com.br`). Canonical, Open Graph, sitemap e dados estruturados usam essa URL.
2. No Google Search Console, adicione a propriedade, cole o código da meta tag em `PUBLIC_GOOGLE_SITE_VERIFICATION`, faça o deploy e envie `/sitemap.xml`. Para o Bing, use `PUBLIC_BING_SITE_VERIFICATION`.
3. Teste os dados estruturados em https://search.google.com/test/rich-results e a prévia de compartilhamento em https://developers.facebook.com/tools/debug/.

## Formulário e e-mail

- O formulário envia para `public/enviar.php` (PHP), que roda na hospedagem. Ele valida no servidor com as mesmas regras de `src/lib/validacao.ts` (se mudar uma, mude a outra), tem honeypot, checagem de origem, limite de 10 pedidos por IP a cada 10 minutos e Turnstile opcional.
- O e-mail sai por SMTP, pela caixa da empresa (padrão `smtp.hostinger.com:587` com STARTTLS, como a vitrine), para os destinatários configurados, com assunto `Novo orçamento — {kit} — {nome}` e reply-to do cliente. O remetente é a própria caixa (a Hostinger recusa outro endereço no "De").
- A configuração fica em `/var/www/slimchales/config/contato.json`, na VPS, fora da pasta pública. O deploy do Actions gera esse arquivo dos secrets (`hospedagem/gerar-config.mjs`) a cada publicação; modelo em `hospedagem/contato.exemplo.json`.
- Turnstile: cadastre o secret `TURNSTILE_SECRET` e a variável `PUBLIC_TURNSTILE_SITE_KEY`, as duas juntas. Só a secreta bloqueia todos os envios.

## Versão de teste no GitHub Pages

Para validar o design, o site também é publicado em `https://andersonrochaa.github.io/slim-chales/` pelo workflow `.github/workflows/github-pages.yml`, a cada push na `main`.

- Primeira vez: o repositório precisa ser público (ou ter GitHub Pro). Depois, em Settings → Pages → Build and deployment → Source, escolha "GitHub Actions". Se o primeiro workflow falhou antes disso, rode de novo em Actions → "Publicar no GitHub Pages" → "Run workflow".
- Essa versão é só estática: o formulário valida os campos mas não envia (aviso de "versão de teste") e a página leva `noindex`, para não competir no Google com o site oficial.
- Os caminhos internos usam `comBase()` (`src/lib/site.ts`), porque no Pages o site fica em `/slim-chales/`. Na Vercel o `base` fica vazio e nada muda.

## Deploy na VPS (nginx + PHP-FPM)

O nginx serve o site estático (`dist/`) e só executa o `enviar.php`, pelo PHP-FPM. O deploy é pelo GitHub Actions
(`.github/workflows/deploy-vps.yml`); os arquivos de apoio ficam em `hospedagem/`. Na VPS, tudo fica em `/var/www/slimchales`:

- `dist/`: o site publicado (raiz do nginx), com o `enviar.php`;
- `config/contato.json`: SMTP e destinatários do formulário, fora da pasta pública (gerado pelo deploy);
- `cache/`: o limite de envios por IP.

### Primeira vez

1. **DNS**: aponte os registros A de `www.slimchales.com.br` e `slimchales.com.br` para o IP da VPS.
2. **Preparar a VPS** (no seu computador). Instala PHP-FPM com cURL e mbstring, cria as pastas e o site no nginx, e só
   recarrega o nginx se o `nginx -t` passar. Não mexe nos outros sites:
   ```bash
   scp -r hospedagem usuario@IP:/tmp/
   ssh usuario@IP 'sudo bash /tmp/hospedagem/preparar-vps.sh'
   ```
3. **Secrets** no GitHub (Settings → Secrets and variables → Actions → Secrets):
   - deploy: `VPS_HOST` (IP da VPS), `VPS_USER` (`root` ou um usuário com sudo sem senha) e `VPS_PASSWORD` (o deploy
     entra por senha); `VPS_PORT` só se o SSH não for na porta 22; `VPS_SSH_PRIVATE_KEY` só se um dia trocar a senha por chave;
   - e-mail: `SMTP_EMAIL` (a caixa que envia, ex.: `orcamento@slimchales.com.br`), `SMTP_SENHA` (a senha dessa caixa) e
     `EMAIL_DESTINATARIOS` (quem recebe os pedidos; mais de um, separados por vírgula);
   - opcionais: `SMTP_HOST` e `SMTP_PORTA` (padrão `smtp.hostinger.com` e `587`) e `TURNSTILE_SECRET`.

   Opcionais, na aba Variables: `SITE_URL` (padrão `https://www.slimchales.com.br`), `PUBLIC_TURNSTILE_SITE_KEY`,
   `PUBLIC_GOOGLE_SITE_VERIFICATION` e `PUBLIC_BING_SITE_VERIFICATION`.
4. **Primeiro deploy**: Actions → "Deploy na VPS" → Run workflow (ou um push na `main`). O deploy grava a configuração do
   e-mail na VPS; mudou um secret, rode o deploy de novo.
5. **HTTPS**, depois que o DNS propagar: `ssh usuario@IP 'sudo certbot --nginx -d www.slimchales.com.br -d slimchales.com.br'`.
6. **Teste**: mande um pedido pelo formulário com o seu e-mail e confira a caixa de entrada e o spam.

### Atualizar o site

Um push na `main` dispara o deploy: o workflow gera o build, envia e troca a pasta do site de uma vez
(`hospedagem/instalar-site.sh`). Sem os secrets da VPS, ele só compila.

Para publicar sem o Actions, do seu computador (Git Bash, na raiz do projeto): `VPS=usuario@IP bash scripts/publicar-vps.sh`.
Com chave ou porta diferentes: `SSH_OPTS="-i ~/.ssh/minha_chave -p 2222" VPS=usuario@IP bash scripts/publicar-vps.sh`.

O `publicar-vps.sh` não mexe na configuração do e-mail: ela vem do deploy do Actions (ou edite
`/var/www/slimchales/config/contato.json` na VPS).

Se o formulário responder "O envio está indisponível", falta algum secret do e-mail (o log do deploy avisa qual). Se
responder "Não foi possível enviar agora", o servidor SMTP recusou: o motivo (ex.: senha errada) fica no log de erros do
nginx, `/var/log/nginx/error.log`.
