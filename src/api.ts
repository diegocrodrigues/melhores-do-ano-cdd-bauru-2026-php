import type { Candidatos, Participacao, ResultadoCategoria, Voto } from '../shared/categorias.ts';

export class ErroApi extends Error {
  readonly status: number;
  readonly campos: Record<string, string>;

  constructor(status: number, message: string, campos: Record<string, string> = {}) {
    super(message);
    this.status = status;
    this.campos = campos;
  }
}

async function chamar<T>(url: string, init?: RequestInit): Promise<T> {
  let r: Response;
  try {
    r = await fetch(url, { ...init, headers: { 'Content-Type': 'application/json' } });
  } catch {
    throw new ErroApi(0, 'Sem conexão. Confere a internet e tenta de novo.');
  }
  const corpo = (await r.json().catch(() => ({}))) as { error?: string; campos?: Record<string, string> };
  if (!r.ok) throw new ErroApi(r.status, corpo.error ?? 'Algo deu errado.', corpo.campos);
  return corpo as T;
}

export interface Resultados { totalVotos: number; participacao: Participacao; categorias: ResultadoCategoria[] }

export const api = {
  candidatos: () => chamar<Candidatos>('/api/candidatos'),
  votar: (v: Voto) => chamar<{ ok: true }>('/api/votos', { method: 'POST', body: JSON.stringify(v) }),
  verificar: (v: { nome: string; whatsapp?: string }) => chamar<{ ok: true }>('/api/votos/verificar', { method: 'POST', body: JSON.stringify(v) }),
  sessao: () => chamar<{ ok: true }>('/api/admin/sessao'),
  entrar: (senha: string) => chamar<{ ok: true }>('/api/admin/login', { method: 'POST', body: JSON.stringify({ senha }) }),
  sair: () => chamar<{ ok: true }>('/api/admin/logout', { method: 'POST', body: '{}' }),
  resultados: () => chamar<Resultados>('/api/admin/resultados'),
};
