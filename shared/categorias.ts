import categorias from './categorias.json';

export interface Categoria { id: string; titulo: string; descricao: string }

/** Categorias da votação: vêm de shared/categorias.json, o mesmo arquivo que o PHP lê. */
export const CATEGORIAS: readonly Categoria[] = categorias;

export type Pergunta =
  | { id: 'nome'; tipo: 'lista'; titulo: string; descricao?: string }
  | { id: 'whatsapp'; tipo: 'telefone'; titulo: string; descricao?: string }
  | { id: string; tipo: 'lista'; titulo: string; descricao?: string };

/** Ordem do formulário: quem está votando, WhatsApp e as categorias. */
export const PERGUNTAS: readonly Pergunta[] = [
  { id: 'nome', tipo: 'lista', titulo: 'Qual o seu nome?' },
  { id: 'whatsapp', tipo: 'telefone', titulo: 'Qual o seu WhatsApp?' },
  ...CATEGORIAS.map((c): Pergunta => ({ id: c.id, tipo: 'lista', titulo: c.titulo, descricao: c.descricao })),
];

/** Dados que o formulário envia e a API guarda. */
export type Voto = { nome: string; whatsapp: string; respostas: Record<string, string> };

/** Lista de candidatos + nome completo de cada um (usado só na busca). */
export interface Candidatos { opcoes: string[]; aliases: Record<string, string> }

/** Linha do ranking de uma categoria. */
export interface Posicao { posicao: number; nome: string; votos: number; empate: boolean }

export interface ResultadoCategoria {
  id: string;
  titulo: string;
  totalVotos: number;
  ranking: Posicao[];
  /** Mais de um candidato com o maior número de votos. Só o 1º lugar é sinalizado. */
  empatePrimeiro: boolean;
}

export interface Participacao {
  totalMembros: number;
  votaram: number;
  faltam: string[];
}
