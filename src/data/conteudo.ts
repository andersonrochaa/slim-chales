// Dados da Slim Chalés, conforme o protótipo da landing page.
// O que está entre [colchetes] ainda falta confirmar com a empresa e aparece assim no site:
// troque antes de publicar.

export const empresa = {
  nome: 'Slim Chalés',
  descricao: 'Kits de chalés de madeira para montar no seu terreno, com telhas ecológicas.',
  whatsapp: '5579991523000', // DDI + DDD + número, só dígitos
  whatsappExibicao: '(79) 99152-3000', // como o número aparece no rodapé
  email: 'contato@slimurbanizadora.com.br',
  cnpj: '17.539.163/0001-40',
  cidade: 'Aracaju/SE',
  localidade: 'Aracaju',
  uf: 'SE',
  mensagemWhatsapp: 'Olá! Vim pelo site e quero um orçamento de um kit Chalé.',
};

export const linkWhatsapp = `https://wa.me/${empresa.whatsapp}?text=${encodeURIComponent(empresa.mensagemWhatsapp)}`;

const perfil = (usuario: string) => ({ usuario, url: `https://www.instagram.com/${usuario}/` });

export const instagram = {
  principal: perfil('slimchalesoficial_'),
  slimImoveis: perfil('slimimoveis'),
  fundador: { nome: 'Marcos Slim', ...perfil('marcos.slim') },
};

export const entrega = {
  prazo: '60 dias úteis',
  freteGratis: 'até 100 km de Aracaju',
};

export type KitId = 'airbnb' | 'sol' | 'rio';

export interface Kit {
  id: KitId;
  nome: string;
  destaque: string; // parte do nome em laranja
  area: string;
  chamada: string;
  resumo: string;
  planta: string;
  /** Preço em reais. Nos kits que têm mezanino, ele já vem incluso. */
  preco: number;
  especificacoes: [rotulo: string, valor: string][];
}

const formatoReal = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL', maximumFractionDigits: 0 });
/** R$ 29.000 (com espaço que não quebra entre "R$" e o número). */
export const real = (valor: number) => formatoReal.format(valor);

// Ordem do menor para o maior.
export const kits: Kit[] = [
  {
    id: 'airbnb',
    nome: 'Kit Airbnb',
    destaque: 'Airbnb',
    area: '15,6 m²',
    chamada: 'O mais compacto dos três.',
    resumo: 'Compacto, com varanda na frente e pé-direito de 4 m.',
    planta: '3,00 x 4,00 m',
    preco: 29000,
    especificacoes: [
      ['Varanda', '3,00 x 1,20 m (3,6 m²)'],
      ['Pé-direito', '4,00 m'],
    ],
  },
  {
    id: 'sol',
    nome: 'Kit Sol',
    destaque: 'Sol',
    area: '28,2 m²',
    chamada: 'Compacto e funcional.',
    resumo: 'Um quarto, sala e cozinha integradas e varanda na frente.',
    planta: '3,00 x 5,00 m',
    preco: 57500,
    especificacoes: [
      ['Quartos', '1'],
      ['Varanda', '3,00 x 2,00 m (6 m²)'],
      ['Pé-direito', '6,00 m'],
      ['Mezanino', '6,60 m²'],
    ],
  },
  {
    id: 'rio',
    nome: 'Kit Rio',
    destaque: 'Rio',
    area: '50,2 m²',
    chamada: 'Mais espaço para o seu projeto.',
    resumo: 'Dois quartos e uma varanda maior na frente.',
    planta: '4,00 x 8,00 m',
    preco: 110500,
    especificacoes: [
      ['Quartos', '2'],
      ['Varanda', '4,00 x 2,00 m (8 m²)'],
      ['Pé-direito', '6,00 m'],
      ['Mezanino', '10,2 m²'],
    ],
  },
];

/** Menor preço entre todos os kits. */
export const precoInicial = Math.min(...kits.map((k) => k.preco));

export const itensDoKit = [
  {
    titulo: 'Estrutura em madeira de lei',
    texto: 'A qualidade do chalé começa na escolha da madeira. A madeira de lei dá corpo à estrutura, enquanto os veios e as tonalidades naturais dão personalidade a cada ambiente.',
  },
  {
    titulo: 'Cobertura com telhas ecológicas',
    texto: 'A cobertura protege o chalé da chuva e, em conjunto com a madeira, cria a silhueta que se destaca logo na chegada.',
  },
  {
    titulo: 'Varanda em todos os modelos',
    texto: 'A varanda amplia o espaço de convivência para o lado de fora. É onde cabe uma pausa para o café, uma conversa no fim da tarde ou uma recepção acolhedora para quem chega para passar o fim de semana.',
  },
  {
    titulo: 'Mezanino nos modelos Sol e Rio',
    texto: 'Com pé-direito de 6 metros, o Sol e o Rio aproveitam a altura do chalé para criar um segundo ambiente.',
  },
];

export const passos = [
  {
    titulo: 'Escolha o kit',
    texto: 'Airbnb, Sol ou Rio, conforme o espaço que você precisa.',
  },
  {
    titulo: 'Peça o orçamento',
    texto: 'Pelo formulário ou WhatsApp, com a cidade do terreno.',
  },
  {
    titulo: 'Receba o kit',
    texto: `Entrega em até ${entrega.prazo}. Frete grátis ${entrega.freteGratis}.`,
  },
  {
    titulo: 'Monte o seu chalé',
    texto: 'Com a sua equipe ou com a nossa. A montagem Slim Chalés é opcional e orçada à parte.',
  },
];

// Opções do formulário. A API valida contra estas mesmas listas.
export const opcoesKit = [
  ...kits.map((k) => ({ valor: k.nome, texto: `${k.nome}, ${k.area}` })),
  { valor: 'Ainda não sei', texto: 'Ainda não sei' },
];

// Textos curtos para caber no select em celulares de 360 px.
export const opcoesMontagem = [
  'Quero orçar a montagem Slim Chalés',
  'Vou montar com a minha equipe',
  'Ainda não decidi',
];
