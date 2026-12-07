import { useEffect, useState } from 'react';
import type { Participacao } from '../../shared/categorias.ts';
import { fold, primeiroNome } from '../text.ts';

const MODELO_PADRAO =
  'Oi, {nome}! Tudo bem? Ainda não vi o seu voto no Melhores do Ano Missão Bauru 2026. ' +
  'Leva só uns 2 minutinhos: {link}\nSua opinião conta muito pra gente!';

const guardado = (chave: string, padrao: string) => { try { return localStorage.getItem(chave) ?? padrao; } catch { return padrao; } };
const guardar = (chave: string, valor: string) => { try { localStorage.setItem(chave, valor); } catch { /* modo privado */ } };

export const montarMensagem = (modelo: string, opcao: string, link: string) =>
  modelo.replaceAll('{nome}', primeiroNome(opcao)).replaceAll('{link}', link);

async function copiar(texto: string): Promise<boolean> {
  try { await navigator.clipboard.writeText(texto); return true; } catch { return false; }
}

/** Indicador de participação: quantos membros já votaram e quem falta, com a mensagem pra cobrar no WhatsApp. */
export function PainelParticipacao({ dados }: { dados: Participacao }) {
  const [modelo, setModelo] = useState(() => guardado('cobranca:modelo', MODELO_PADRAO));
  const [link, setLink] = useState(() => guardado('cobranca:link', window.location.origin + '/'));
  const [filtro, setFiltro] = useState('');
  const [copiado, setCopiado] = useState('');

  useEffect(() => guardar('cobranca:modelo', modelo), [modelo]);
  useEffect(() => guardar('cobranca:link', link), [link]);

  const pct = dados.totalMembros ? Math.round((dados.votaram / dados.totalMembros) * 100) : 0;
  const lista = dados.faltam.filter((n) => !filtro.trim() || fold(n).includes(fold(filtro.trim())));

  async function copiarPara(opcao: string) {
    if (await copiar(montarMensagem(modelo, opcao, link))) {
      setCopiado(opcao);
      window.setTimeout(() => setCopiado((c) => (c === opcao ? '' : c)), 1800);
    }
  }

  return (
    <section className="card participacao" aria-label="Participação">
      <div className="row">
        <h3>Participação</h3>
        <span className="chip">{dados.votaram} de {dados.totalMembros} membros ({pct}%)</span>
      </div>
      <div className="b-trilho grande" role="progressbar" aria-valuenow={pct} aria-valuemin={0} aria-valuemax={100}>
        <span className="b-barra top" style={{ width: pct + '%' }} />
      </div>

      {dados.faltam.length === 0 ? <p className="help">Todo mundo da lista já votou. 🎉</p> : (
        <div className="cobranca">
          <div className="cobranca-modelo">
            <label className="f">Mensagem pra cobrar (use {'{nome}'} e {'{link}'})
              <textarea value={modelo} onChange={(e) => setModelo(e.target.value)} rows={5} />
            </label>
            <label className="f">Link da votação
              <input type="text" value={link} onChange={(e) => setLink(e.target.value)} />
            </label>
            <button className="btn sm" onClick={() => { setModelo(MODELO_PADRAO); }}>Voltar ao texto padrão</button>
          </div>

          <div className="cobranca-lista">
            <div className="row">
              <strong>Faltam votar ({dados.faltam.length})</strong>
              <input type="text" className="filtro" placeholder="Filtrar nome..." aria-label="Filtrar quem falta" value={filtro} onChange={(e) => setFiltro(e.target.value)} />
            </div>
            <ul className="faltam">
              {lista.map((n) => (
                <li key={n}>
                  <span title={n}>{n}</span>
                  <button className="btn sm" onClick={() => void copiarPara(n)}>{copiado === n ? 'Copiado!' : 'Copiar mensagem'}</button>
                </li>
              ))}
              {lista.length === 0 && <li className="help">Nenhum nome encontrado.</li>}
            </ul>
          </div>
        </div>
      )}
    </section>
  );
}
