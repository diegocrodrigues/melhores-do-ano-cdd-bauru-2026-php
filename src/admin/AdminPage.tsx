import { useCallback, useEffect, useState, type FormEvent } from 'react';
import { api, ErroApi, type Resultados } from '../api.ts';
import { CategoriaCard } from './CategoriaCard.tsx';
import { PainelParticipacao } from './PainelParticipacao.tsx';
import '../styles/admin.css';
import '../styles/resultados.css';

function Login({ onEntrou }: { onEntrou: () => void }) {
  const [senha, setSenha] = useState('');
  const [erro, setErro] = useState('');
  const [enviando, setEnviando] = useState(false);

  async function enviar(e: FormEvent) {
    e.preventDefault();
    setEnviando(true);
    setErro('');
    try { await api.entrar(senha); onEntrou(); }
    catch (err) { setErro(err instanceof Error ? err.message : 'Não deu pra entrar.'); }
    finally { setEnviando(false); }
  }

  return (
    <div className="login">
      <form onSubmit={(e) => void enviar(e)}>
        <h1>Melhores do Ano</h1>
        <p>Área do admin</p>
        <label className="f">Senha
          <input type="password" autoFocus autoComplete="current-password" value={senha} onChange={(e) => setSenha(e.target.value)} />
        </label>
        <div className="err" role="alert">{erro}</div>
        <button className="btn primary" disabled={enviando || !senha}>{enviando ? 'Entrando...' : 'Entrar'}</button>
      </form>
    </div>
  );
}

function Painel({ onSair }: { onSair: () => void }) {
  const [dados, setDados] = useState<Resultados | null>(null);
  const [erro, setErro] = useState('');

  const carregar = useCallback(async () => {
    try { setDados(await api.resultados()); setErro(''); }
    catch (e) {
      if (e instanceof ErroApi && e.status === 401) return onSair();
      setErro(e instanceof Error ? e.message : 'Não deu pra carregar os resultados.');
    }
  }, [onSair]);

  useEffect(() => { void carregar(); }, [carregar]);

  async function sair() { await api.sair().catch(() => undefined); onSair(); }

  return (
    <>
      <header className="top">
        <span className="brand">Melhores do Ano <small>resultados</small></span>
        <span className="spacer" />
        <button className="btn sm" onClick={() => void carregar()}>Atualizar</button>
        <a className="btn sm primary" href="/api/admin/exportar" download>Baixar Excel</a>
        <button className="btn sm" onClick={() => void sair()}>Sair</button>
      </header>
      <main className="wrap">
        {erro && <p className="err" role="alert">{erro}</p>}
        {!dados && !erro && <p className="help">Carregando...</p>}
        {dados && (
          <>
            <div className="page-head"><h1>{dados.totalVotos} {dados.totalVotos === 1 ? 'pessoa votou' : 'pessoas votaram'}</h1></div>
            <PainelParticipacao dados={dados.participacao} />
            <div className="categorias">
              {dados.categorias.map((c) => <CategoriaCard key={c.id} cat={c} />)}
            </div>
          </>
        )}
      </main>
    </>
  );
}

export default function AdminPage() {
  const [estado, setEstado] = useState<'verificando' | 'fora' | 'dentro'>('verificando');

  useEffect(() => {
    document.title = 'Admin | Melhores do Ano';
    api.sessao().then(() => setEstado('dentro'), () => setEstado('fora'));
  }, []);

  const sair = useCallback(() => setEstado('fora'), []);
  if (estado === 'verificando') return null;
  return estado === 'dentro' ? <Painel onSair={sair} /> : <Login onEntrou={() => setEstado('dentro')} />;
}
