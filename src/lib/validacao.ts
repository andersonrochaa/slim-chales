// Regras do formulário de orçamento. Usadas no navegador (aviso na hora) e na API
// (conferência final). Se mudar uma regra aqui, ela muda nos dois lados.
import { opcoesKit, opcoesMontagem } from '../data/conteudo';

export type CampoFormulario = 'nome' | 'whatsapp' | 'email' | 'kit' | 'cidade' | 'montagem' | 'mensagem';

export const LIMITES = { nome: 100, cidade: 120, email: 254, mensagem: 2000 } as const;

const EMAIL_VALIDO = /^[^\s@<>()[\]\\,;:"]+@[^\s@<>()[\]\\,;:"]+\.[a-z]{2,}$/i;
const NOME_VALIDO = /^\p{L}[\p{L}\s'.-]*$/u;
const CIDADE_VALIDA = /^\p{L}[\p{L}\s'.,/-]*$/u;
const KITS = new Set(opcoesKit.map((k) => k.valor));

/** Só os dígitos do texto. */
export const digitos = (valor: string) => valor.replace(/\D/g, '');

/** Formata enquanto a pessoa digita: (79) 99152-3000. */
export function mascararTelefone(valor: string): string {
  const d = digitos(valor).slice(0, 11);
  if (d.length === 0) return '';
  if (d.length <= 2) return `(${d}`;
  if (d.length <= 6) return `(${d.slice(0, 2)}) ${d.slice(2)}`;
  const corte = d.length <= 10 ? 6 : 7;
  return `(${d.slice(0, 2)}) ${d.slice(2, corte)}-${d.slice(corte)}`;
}

/** Tira espaços das pontas e junta os do meio. */
const normalizar = (valor: string) => valor.trim().replace(/\s+/g, ' ');

export function validarNome(valor: string): string | null {
  const v = normalizar(valor);
  if (!v) return 'Informe o seu nome.';
  if (v.length > LIMITES.nome) return `Use no máximo ${LIMITES.nome} caracteres.`;
  if (v.length < 2 || !NOME_VALIDO.test(v)) return 'Informe um nome válido, com pelo menos 2 letras.';
  return null;
}

// WhatsApp é celular: 11 dígitos, DDD válido (11 a 99) e o 9 depois do DDD.
export function validarWhatsapp(valor: string): string | null {
  const d = digitos(valor);
  if (!d) return 'Informe o seu WhatsApp.';
  if (d.length !== 11 || Number(d.slice(0, 2)) < 11 || d[2] !== '9')
    return 'Informe um celular com DDD, no formato (79) 99999-9999.';
  return null;
}

export function validarEmail(valor: string): string | null {
  const v = valor.trim();
  if (!v) return 'Informe o seu e-mail.';
  if (v.length > LIMITES.email || !EMAIL_VALIDO.test(v)) return 'Informe um e-mail válido.';
  return null;
}

export function validarCidade(valor: string): string | null {
  const v = normalizar(valor);
  if (!v) return 'Informe a cidade do terreno.';
  if (v.length > LIMITES.cidade) return `Use no máximo ${LIMITES.cidade} caracteres.`;
  if (v.length < 2 || !CIDADE_VALIDA.test(v)) return 'Informe a cidade do terreno, como "Aracaju / SE".';
  return null;
}

export function validarKit(valor: string): string | null {
  return KITS.has(valor) ? null : 'Escolha um kit ou "Ainda não sei".';
}

export function validarMontagem(valor: string): string | null {
  return opcoesMontagem.includes(valor) ? null : 'Escolha uma opção de montagem.';
}

export function validarMensagem(valor: string): string | null {
  return valor.length > LIMITES.mensagem ? `Use no máximo ${LIMITES.mensagem} caracteres.` : null;
}

export const validadores: Record<CampoFormulario, (valor: string) => string | null> = {
  nome: validarNome,
  whatsapp: validarWhatsapp,
  email: validarEmail,
  kit: validarKit,
  cidade: validarCidade,
  montagem: validarMontagem,
  mensagem: validarMensagem,
};
