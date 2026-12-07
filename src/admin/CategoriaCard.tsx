import { useState } from 'react';
import type { Posicao, ResultadoCategoria } from '../../shared/categorias.ts';

const MEDALHA = ['🥇', '🥈', '🥉'] as const;
const VISIVEIS = 10;

/** Destaque dos 3 primeiros (podium). Só o 1º lugar sinaliza empate. */
function Podio({ top }: { top: Posicao[] }) {
  return (
    <ol className="podio">
      {top.map((p, i) => (
        <li key={p.nome} className={'podio-item lugar-' + (i + 1)}>
          <span className="medalha" aria-hidden="true">{MEDALHA[i]}</span>
          <span className="podio-nome">{p.nome}</span>
          <span className="podio-votos">{p.votos} {p.votos === 1 ? 'voto' : 'votos'}</span>
          {p.empate && <span className="chip empate">Empate no 1º lugar</span>}
        </li>
      ))}
    </ol>
  );
}

function Barras({ lista, maximo }: { lista: Posicao[]; maximo: number }) {
  return (
    <ul className="barras">
      {lista.map((p) => (
        <li key={p.nome}>
          <span className="b-pos">{p.posicao}º</span>
          <span className="b-nome" title={p.nome}>{p.nome}</span>
          <span className="b-trilho"><span className={'b-barra' + (p.posicao <= 3 ? ' top' : '')} style={{ width: (p.votos / maximo) * 100 + '%' }} /></span>
          <span className="b-votos">{p.votos}</span>
        </li>
      ))}
    </ul>
  );
}

export function CategoriaCard({ cat }: { cat: ResultadoCategoria }) {
  const [todos, setTodos] = useState(false);
  const maximo = cat.ranking[0]?.votos ?? 1;
  const lista = todos ? cat.ranking : cat.ranking.slice(0, VISIVEIS);
  return (
    <section className="card categoria">
      <div className="row">
        <h3>{cat.titulo}</h3>
        <span className="chip">{cat.totalVotos} {cat.totalVotos === 1 ? 'voto' : 'votos'}</span>
      </div>
      {cat.ranking.length === 0 ? <p className="help">Ainda sem votos.</p> : (
        <>
          <Podio top={cat.ranking.slice(0, 3)} />
          <Barras lista={lista} maximo={maximo} />
          {cat.ranking.length > VISIVEIS && (
            <button className="btn sm" onClick={() => setTodos(!todos)}>{todos ? 'Ver menos' : `Ver todos (${cat.ranking.length})`}</button>
          )}
        </>
      )}
    </section>
  );
}
