/** Minúsculas e sem acento, pra busca. */
export const fold = (t: string) => t.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();

/** Índice de busca de uma opção: o rótulo mais o nome completo (alias). */
export const searchKey = (label: string, alias = '') => fold(`${label} ${alias}`).replace(/[()]/g, ' ');

/** Todos os termos digitados precisam começar alguma palavra do índice. */
export function matchesSearch(key: string, term: string): boolean {
  const hay = ' ' + key;
  return fold(term.trim()).split(/\s+/).filter(Boolean).every((t) => hay.includes(' ' + t));
}

/** Primeiro nome de "Nome Sobrenome // Cidade" (mantém "Pe." junto do nome). */
export function primeiroNome(opcao: string): string {
  const partes = (opcao.split('//')[0] ?? '').trim().split(/\s+/);
  const [a = '', b] = partes;
  return /\.$/.test(a) && b ? `${a} ${b}` : a;
}

export const slugify = (s: string) =>
  s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 60);

export const fmtDate = (iso: string) => new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short' }).format(new Date(iso));
