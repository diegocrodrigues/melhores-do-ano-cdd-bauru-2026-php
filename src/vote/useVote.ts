import { useCallback, useEffect, useRef, useState } from 'react';
import { PERGUNTAS, type Candidatos, type Pergunta } from '../../shared/categorias.ts';
import { validarTelefone } from '../../shared/telefone.ts';
import { api, ErroApi } from '../api.ts';
import { prefersReducedMotion } from '../confetti.ts';

export type Direction = 'fwd' | 'back';
export type Respostas = Record<string, string>;
type Carga = { status: 'carregando' } | { status: 'erro'; mensagem: string } | { status: 'ok'; candidatos: Candidatos };

const TRAVA_MS = 420;
const RASCUNHO = 'melhores:rascunho';

const lerRascunho = (): Respostas => { try { return JSON.parse(sessionStorage.getItem(RASCUNHO) ?? '{}') as Respostas; } catch { return {}; } };
const salvarRascunho = (r: Respostas | null) => { try { r ? sessionStorage.setItem(RASCUNHO, JSON.stringify(r)) : sessionStorage.removeItem(RASCUNHO); } catch { /* modo privado */ } };

/** Devolve a resposta normalizada ou a mensagem de erro. */
export function validar(p: Pergunta, valor: string | undefined, c: Candidatos): { valor: string } | { erro: string } {
  const v = (valor ?? '').trim();
  if (!v) return { erro: 'Essa resposta é obrigatória' };
  if (p.tipo === 'telefone') {
    const tel = validarTelefone(v);
    return tel ? { valor: tel } : { erro: 'Confere o telefone: DDD + número, tipo (14) 99999-9999' };
  }
  return c.opcoes.includes(v) ? { valor: v } : { erro: 'Escolhe uma das opções da lista' };
}

/**
 * Controller do formulário: carrega os candidatos, guarda as respostas, decide pra onde ir e envia.
 * Índices: boas-vindas = -1, perguntas = 0..n-1, confirmação = n, agradecimento = n+1.
 */
export function useVote() {
  const n = PERGUNTAS.length;
  const [carga, setCarga] = useState<Carga>({ status: 'carregando' });
  const [respostas, setRespostas] = useState<Respostas>(lerRascunho);
  const [idx, setIdx] = useState(-1);
  const [dir, setDir] = useState<Direction>('fwd');
  const [voltarConfirmacao, setVoltarConfirmacao] = useState(false);
  const [enviando, setEnviando] = useState(false);
  const [erros, setErros] = useState<Record<string, string>>({});
  const [erroEnvio, setErroEnvio] = useState('');
  const [tremer, setTremer] = useState(0);
  const trava = useRef(0);
  const vivo = useRef({ idx, respostas, voltarConfirmacao, enviando });
  vivo.current = { idx, respostas, voltarConfirmacao, enviando };

  useEffect(() => {
    let cancelado = false;
    api.candidatos()
      .then((candidatos) => !cancelado && setCarga({ status: 'ok', candidatos }))
      .catch((e: unknown) => !cancelado && setCarga({ status: 'erro', mensagem: e instanceof Error ? e.message : 'A votação não está disponível.' }));
    return () => { cancelado = true; };
  }, []);

  const candidatos = carga.status === 'ok' ? carga.candidatos : { opcoes: [], aliases: {} };
  const bloqueado = () => Date.now() < trava.current;
  const ir = useCallback((i: number, d: Direction) => {
    trava.current = prefersReducedMotion() ? 0 : Date.now() + TRAVA_MS;
    setDir(d);
    setIdx(i);
  }, []);

  const responder = useCallback((p: Pergunta, valor: string) => {
    setRespostas((prev) => { const next = { ...prev, [p.id]: valor }; salvarRascunho(next); return next; });
    setErros((e) => (e[p.id] ? { ...e, [p.id]: '' } : e));
  }, []);

  const avancar = useCallback(() => {
    if (vivo.current.voltarConfirmacao) { setVoltarConfirmacao(false); ir(n, 'fwd'); } else ir(vivo.current.idx + 1, 'fwd');
  }, [ir, n]);

  const proxima = useCallback(() => {
    const { idx: i, respostas: r, enviando: busy } = vivo.current;
    const p = PERGUNTAS[i];
    if (bloqueado() || busy || !p) return;
    const v = validar(p, r[p.id], candidatos);
    if ('erro' in v) { setErros((e) => ({ ...e, [p.id]: v.erro })); setTremer((t) => t + 1); return; }
    responder(p, v.valor);
    avancar();
  }, [avancar, candidatos, responder]);

  const anterior = useCallback(() => {
    const { idx: i, enviando: busy } = vivo.current;
    if (bloqueado() || busy || i <= 0 || i > n) return;
    setVoltarConfirmacao(false);
    ir(i - 1, 'back');
  }, [ir, n]);

  const comecar = useCallback(() => {
    if (bloqueado()) return;
    const primeira = PERGUNTAS.findIndex((p) => 'erro' in validar(p, vivo.current.respostas[p.id], candidatos));
    ir(primeira === -1 ? n : primeira, 'fwd');
  }, [candidatos, ir, n]);

  /** Escolha numa lista: grava e, depois de um respiro, avança sozinho. */
  const escolher = useCallback((p: Pergunta, opcao: string) => {
    if (bloqueado()) return;
    responder(p, opcao);
    const de = vivo.current.idx;
    window.setTimeout(() => { if (vivo.current.idx === de) avancar(); }, prefersReducedMotion() ? 0 : TRAVA_MS);
  }, [avancar, responder]);

  const editar = useCallback((i: number) => {
    if (bloqueado() || vivo.current.enviando) return;
    setVoltarConfirmacao(true);
    ir(i, 'back');
  }, [ir]);

  const enviar = useCallback(async () => {
    if (vivo.current.enviando || bloqueado()) return;
    setEnviando(true);
    setErroEnvio('');
    try {
      const { nome = '', whatsapp = '', ...respostasCategorias } = vivo.current.respostas;
      await api.votar({ nome, whatsapp, respostas: respostasCategorias });
      salvarRascunho(null);
      setEnviando(false);
      ir(n + 1, 'fwd');
    } catch (e) {
      setEnviando(false);
      if (e instanceof ErroApi && e.status === 422) {
        const ruim = PERGUNTAS.findIndex((p) => e.campos[p.id]);
        setErros(e.campos);
        if (ruim >= 0) { setVoltarConfirmacao(true); ir(ruim, 'back'); return; }
      }
      setErroEnvio(e instanceof Error ? e.message : 'Não deu pra enviar agora.');
    }
  }, [ir, n]);

  return { carga, candidatos, perguntas: PERGUNTAS, respostas, idx, dir, voltarConfirmacao, enviando, erros, erroEnvio, tremer, retomando: Object.keys(respostas).length > 0, responder, proxima, anterior, comecar, escolher, editar, enviar };
}

export type Vote = ReturnType<typeof useVote>;
