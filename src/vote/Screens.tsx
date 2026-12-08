import type { Pergunta } from '../../shared/categorias.ts';
import { Clock, Warn } from './icons.tsx';
import { QuestionInput } from './QuestionInput.tsx';
import type { Vote } from './useVote.ts';

export function ErroLinha({ mensagem }: { mensagem: string }) {
  return <div role="alert">{mensagem && <div className="error"><Warn />{mensagem}</div>}</div>;
}

export function AvisoVotoUnico({ onEntendi }: { onEntendi: () => void }) {
  return (
    <section className="welcome aviso">
      <p className="rise"><strong>Atenção:</strong> será válido somente 1 voto por pessoa, então selecione o seu nome e informe seu whatsapp corretamente.</p>
      <div className="rise">
        <button type="button" className="btn" autoFocus onClick={onEntendi}>Entendi</button>
      </div>
    </section>
  );
}

export function BoasVindas({ retomando, onComecar, onRecomecar }: { retomando: boolean; onComecar: () => void; onRecomecar: () => void }) {
  return (
    <section className="welcome">
      <img className="hero-img rise" src="/img/boas-vindas-melhores.png" alt="" decoding="async" draggable={false} />
      <h1 className="rise">MELHORES DO ANO MISSÃO BAURU 2026 - ANO RAÍZES</h1>
      <p className="rise">Vote nas categorias e escolha os destaques do ano!</p>
      <div className="rise">
        <button type="button" className="btn" autoFocus onClick={onComecar}>{retomando ? 'Continuar' : 'Começar'}</button>
        {retomando && <button type="button" className="btn btn-sec" onClick={onRecomecar}>Recomeçar</button>}
      </div>
      <div className="time rise"><Clock />Leva 2 min</div>
    </section>
  );
}

export function TelaPergunta({ v, p, indice }: { v: Vote; p: Pergunta; indice: number }) {
  const erro = v.erros[p.id] ?? '';
  const dica = p.tipo === 'lista' ? 'busque e clique no nome' : 'pressione Enter ↵';
  return (
    <section className="question">
      <div className="q-head">
        <span className="badge">{indice + 1}</span>
        <h2 className="q-title">{p.titulo}<span className="req">*</span></h2>
      </div>
      {p.descricao && <p className="q-desc">{p.descricao}</p>}
      <div className="q-body">
        <QuestionInput p={p} candidatos={v.candidatos} valor={v.respostas[p.id]} erro={erro} tremer={v.tremer}
          onChange={(x) => v.responder(p, x)} onEscolher={(o) => v.escolher(p, o)} />
        <ErroLinha mensagem={erro} />
        <div className="actions">
          <button type="button" className="btn" onClick={v.proxima}>{v.voltarConfirmacao ? 'Voltar pra confirmação' : 'OK'}</button>
          <span className="hint">{dica}</span>
        </div>
      </div>
    </section>
  );
}

export function Confirmacao({ v }: { v: Vote }) {
  return (
    <section className="review">
      <h2 className="q-title">Confere suas respostas</h2>
      <p className="q-desc rv-sub">Se estiver tudo certo, é só enviar. Pra mudar algo, clique em editar.</p>
      <div className="rv-list">
        {v.perguntas.map((p, i) => {
          const r = v.respostas[p.id];
          return (
            <div className="rv-item" key={p.id} style={{ ['--i' as string]: Math.min(i, 10) }}>
              <div className="rv-txt">
                <div className="rv-q">{p.titulo}</div>
                <div className={'rv-a' + (r ? '' : ' empty')}>{r || 'Sem resposta'}</div>
              </div>
              <button type="button" className="rv-edit" aria-label={'Editar resposta: ' + p.titulo} onClick={() => v.editar(i)}>Editar</button>
            </div>
          );
        })}
      </div>
      <ErroLinha mensagem={v.erroEnvio} />
      <div className="actions">
        <button type="button" className="btn" disabled={v.enviando} onClick={() => void v.enviar()}>
          {v.enviando ? 'Enviando...' : v.erroEnvio ? 'Tentar de novo' : 'Enviar'}
        </button>
        <span className="hint">pressione Enter ↵</span>
      </div>
    </section>
  );
}

export function Agradecimento() {
  return (
    <section className="thanks">
      <img className="trophy-img" src="/img/final-melhores.png" alt="" decoding="async" draggable={false} />
      <h1>Voto registrado! 🏆</h1>
      <p>Obrigado por participar. O resultado sai na festa!</p>
    </section>
  );
}

export function Indisponivel({ mensagem }: { mensagem: string }) {
  return <main className="stage"><section className="unavailable screen"><h1>Ops!</h1><p>{mensagem}</p></section></main>;
}

