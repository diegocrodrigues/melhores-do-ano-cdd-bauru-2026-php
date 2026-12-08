import { useEffect, useRef } from 'react';
import { burst } from '../confetti.ts';
import { ChevronDown, ChevronUp } from './icons.tsx';
import { Agradecimento, AvisoVotoUnico, BoasVindas, Confirmacao, Indisponivel, TelaPergunta } from './Screens.tsx';
import { Stage } from './Stage.tsx';
import { AVISO, useVote, type Vote } from './useVote.ts';
import '../styles/form.css';

const digitando = (t: HTMLElement) => ['input', 'textarea'].includes(t.tagName.toLowerCase());

/** Atalhos de teclado: Enter avança/envia, setas navegam. */
function teclado(e: KeyboardEvent, v: Vote) {
  if (e.isComposing || e.ctrlKey || e.metaKey || e.altKey) return;
  const n = v.perguntas.length;
  const alvo = e.target as HTMLElement;
  if (v.idx < 0) { if (e.key === 'Enter') { e.preventDefault(); if (v.idx === -1) v.comecar(); else v.entender(); } return; }
  if (v.idx > n) return;
  if (v.idx === n) {
    if (e.key === 'Enter' && alvo.tagName.toLowerCase() !== 'button') { e.preventDefault(); void v.enviar(); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); v.anterior(); }
    return;
  }
  if (e.key === 'Enter') { e.preventDefault(); v.proxima(); }
  else if (e.key === 'ArrowDown' && !digitando(alvo)) { e.preventDefault(); v.proxima(); }
  else if (e.key === 'ArrowUp') { e.preventDefault(); v.anterior(); }
}

export default function VotePage() {
  const v = useVote();
  const { idx } = v;
  const n = v.perguntas.length;
  const canvas = useRef<HTMLCanvasElement>(null);

  useEffect(() => { document.title = 'Melhores do Ano'; }, []);

  useEffect(() => {
    if (v.carga.status !== 'ok' || idx !== n + 1 || !canvas.current) return;
    return burst(canvas.current, true);
  }, [v.carga.status, idx, n]);

  useEffect(() => {
    if (v.carga.status !== 'ok') return;
    const handler = (e: KeyboardEvent) => teclado(e, v);
    document.addEventListener('keydown', handler);
    return () => document.removeEventListener('keydown', handler);
  }, [v]);

  if (v.carga.status === 'carregando') {
    return <main className="stage"><div className="screen" style={{ display: 'grid', placeItems: 'center' }}><div className="loader" aria-label="Carregando" /></div></main>;
  }
  if (v.carga.status === 'erro') return <><div className="glow" aria-hidden="true" /><Indisponivel mensagem={v.carga.mensagem} /></>;

  const pct = idx < 0 ? 0 : idx > n ? 100 : Math.max(2, (idx / (n + 1)) * 100);
  const p = v.perguntas[idx];

  return (
    <>
      <div className="glow" aria-hidden="true" />
      <div className="progress" aria-hidden="true" hidden={idx < 0}>
        <div className="progress-fill" style={{ flexBasis: pct + '%' }} />
        <div className="progress-rest" />
      </div>

      <Stage screenKey={'s' + idx} dir={v.dir}>
        {idx === AVISO && <AvisoVotoUnico onEntendi={v.entender} />}
        {idx === -1 && <BoasVindas retomando={v.retomando} onComecar={v.comecar} onRecomecar={v.recomecar} />}
        {p && idx >= 0 && idx < n && <TelaPergunta v={v} p={p} indice={idx} />}
        {idx === n && <Confirmacao v={v} />}
        {idx === n + 1 && <Agradecimento />}
      </Stage>

      <nav className="nav" hidden={idx < 0 || idx > n} aria-label="Navegação">
        <button className="nav-btn" type="button" aria-label="Pergunta anterior" disabled={idx <= 0} onClick={v.anterior}><ChevronUp /></button>
        <button className="nav-btn" type="button" aria-label="Próxima pergunta" disabled={idx >= n} onClick={v.proxima}><ChevronDown /></button>
      </nav>
      <canvas id="confetti" ref={canvas} aria-hidden="true" />
    </>
  );
}
