import { useEffect, useMemo, useRef, useState } from 'react';
import type { Candidatos, Pergunta } from '../../shared/categorias.ts';
import { formatarTelefone } from '../../shared/telefone.ts';
import { matchesSearch, searchKey } from '../text.ts';
import { BrFlag, Tick } from './icons.tsx';

interface Props {
  p: Pergunta;
  candidatos: Candidatos;
  valor: string | undefined;
  erro: string;
  tremer: number;
  onChange: (v: string) => void;
  onEscolher: (opcao: string) => void;
}

/** Lista longa de nomes com busca (aceita parte do nome ou do nome completo). */
function ListaInput({ candidatos, valor, onEscolher }: Pick<Props, 'candidatos' | 'valor' | 'onEscolher'>) {
  const [termo, setTermo] = useState('');
  const chaves = useMemo(() => candidatos.opcoes.map((o) => searchKey(o, candidatos.aliases[o])), [candidatos]);
  const selecionado = useRef<HTMLButtonElement | null>(null);
  const visiveis = candidatos.opcoes.filter((_, i) => !termo.trim() || matchesSearch(chaves[i] ?? '', termo));

  useEffect(() => { selecionado.current?.scrollIntoView({ block: 'center' }); }, []);

  return (
    <>
      <div className="field">
        <input
          className="input search" type="text" placeholder="Digite pra buscar o nome..." autoComplete="off" aria-label="Buscar nome"
          autoFocus value={termo} onChange={(e) => setTermo(e.target.value)}
          onKeyDown={(e) => {
            if (e.key === 'Enter' && !valor && visiveis.length === 1) { e.preventDefault(); e.stopPropagation(); onEscolher(visiveis[0] as string); }
          }}
        />
      </div>
      <div className="options scroll">
        {visiveis.map((opcao, k) => {
          const sel = valor === opcao;
          return (
            <button key={opcao} type="button" ref={sel ? selecionado : undefined} className={'opt' + (sel ? ' selected' : '')}
              style={{ ['--i' as string]: Math.min(k, 8) }} data-value={opcao} onClick={() => onEscolher(opcao)}>
              <span className="label">{opcao}</span>
              <Tick />
            </button>
          );
        })}
      </div>
      {visiveis.length === 0 && <p className="q-desc" style={{ margin: '8px 0 0' }}>Nenhum nome encontrado</p>}
    </>
  );
}

function TelefoneInput({ p, valor, erro, tremer, onChange }: Pick<Props, 'p' | 'valor' | 'erro' | 'tremer' | 'onChange'>) {
  const [flash, setFlash] = useState(false);
  useEffect(() => {
    if (!tremer || !erro) return;
    setFlash(false);
    const t = window.setTimeout(() => setFlash(true), 10);
    return () => window.clearTimeout(t);
  }, [tremer, erro]);

  return (
    <div className={'field' + (erro ? ' invalid' : '') + (flash ? ' shake' : '')}>
      <div className="flag"><BrFlag />+55</div>
      <input
        className="input" type="tel" inputMode="tel" autoComplete="tel-national" autoFocus maxLength={15}
        aria-label={p.titulo} placeholder="(14) 99999-9999" value={valor ?? ''} onChange={(e) => onChange(formatarTelefone(e.target.value))}
      />
    </div>
  );
}

export function QuestionInput(props: Props) {
  return props.p.tipo === 'lista' ? <ListaInput {...props} /> : <TelefoneInput {...props} />;
}
