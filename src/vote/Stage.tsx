import { useEffect, useRef, useState, type ReactNode } from 'react';
import type { Direction } from './useVote.ts';

interface Leaving { key: string; node: ReactNode; dir: Direction }

/** Mantém a tela anterior por um instante pra animar a saída enquanto a nova entra. */
export function Stage({ screenKey, dir, children }: { screenKey: string; dir: Direction; children: ReactNode }) {
  const [leaving, setLeaving] = useState<Leaving[]>([]);
  const last = useRef({ key: screenKey, node: children });

  useEffect(() => {
    if (last.current.key !== screenKey) {
      const gone: Leaving = { ...last.current, dir };
      setLeaving((l) => [...l, gone]);
      window.setTimeout(() => setLeaving((l) => l.filter((x) => x !== gone)), 800);
    }
    last.current = { key: screenKey, node: children };
  });

  return (
    <main className="stage" aria-live="polite">
      {leaving.map((l) => (
        <div key={'out-' + l.key} className={`screen leaving leave-${l.dir}`} inert>{l.node}</div>
      ))}
      <div key={screenKey} className={`screen enter-${dir}`}>{children}</div>
    </main>
  );
}
