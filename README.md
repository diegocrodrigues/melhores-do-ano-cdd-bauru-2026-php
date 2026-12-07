# Melhores do Ano (versão PHP)

Formulário de votação + área do admin com resultados (pódio dos 3 mais votados e barras de votos) e exportação pra Excel.
É a mesma aplicação do repositório em Node, reescrita em **PHP** pra rodar em hospedagem compartilhada comum (HostGator e parecidas), que não tem Node.

O front (React) já vem compilado em `public/`. A hospedagem só precisa de PHP, não precisa de Node, banco MySQL nem acesso por terminal.

## Como funciona

- **Votação** (`/`): a pessoa escolhe o próprio nome, informa o WhatsApp e vota nas categorias. Um WhatsApp só vota uma vez.
- **Admin** (`/admin`): com senha. Mostra, por categoria, o pódio dos 3 primeiros e as barras de votos. Se houver empate no 1º lugar, ele é sinalizado (empate no 2º ou 3º não). O botão **Baixar Excel** gera a planilha com as abas *Resultados* e *Votos*.
- **Dados**: SQLite num arquivo (`storage/votos.db`). Nome, WhatsApp e escolhas ficam cifrados (AES-256-GCM). A lista de membros fica cifrada no repositório (`data/membros.enc.json`).

## Estrutura

```
public/    a única pasta que o site expõe: index.php, .htaccess e o front compilado (assets/, img/)
app/       o servidor em PHP: Api.php (rotas), Votos.php (banco), Resultados.php (apuração), Xlsx.php/Exportar.php (Excel),
           Cifra.php, Sessao.php, Senha.php, Limite.php, Config.php
shared/    categorias.json (edite aqui) e telefone.ts, usados pelo front; o PHP lê o mesmo categorias.json
src/       código-fonte do front (React), só necessário se for mexer nas telas
data/      membros.enc.json (cifrado)
storage/   votos.db (criado sozinho no primeiro acesso, fora do Git)
tests/     testes (php tests/run.php)
bin/       cli.php (gerar chaves, hash de senha, cifrar a lista de membros)
```

## Subir na HostGator (hospedagem compartilhada, cPanel)

Vale pra qualquer plano compartilhado com **PHP 8.1 ou mais novo** (a HostGator oferece de 8.0 a 8.4). O repositório já traz o `.env.producao` pronto.

1. **Baixe o projeto.** No GitHub, **Code > Download ZIP** (o repositório é privado, então precisa estar logado).
2. **Envie pro servidor.** No cPanel, abra o **Gerenciador de Arquivos**, entre na pasta pessoal (a que contém `public_html`, **não** entre em `public_html`), clique em **Carregar** e envie o ZIP. Depois clique com o botão direito no arquivo, **Extrair**, e renomeie a pasta extraída pra `melhores`.
3. **Crie o `.env`.** Em **Configurações** (canto superior direito do Gerenciador de Arquivos), marque **Mostrar arquivos ocultos**. Dentro de `melhores`, copie o `.env.producao` com o nome `.env`.
4. **Aponte o domínio pra pasta `public`.** Em **Domínios** (ou **Subdomínios**, dependendo do plano), crie o domínio ou subdomínio (por exemplo `votacao.seudominio.com.br`) e, em **Raiz do documento**, coloque `melhores/public`. Deixe o domínio principal como está.
5. **Escolha o PHP.** Em **Gerenciador MultiPHP** (ou **Selecionar versão do PHP**), escolha **8.3** (serve 8.1 ou mais novo) pro domínio criado. Confira em *Extensões* que estão ativas `pdo_sqlite`, `sqlite3`, `openssl` e `mbstring` (na maioria dos planos já vêm ligadas).
6. **Ative o HTTPS.** Em **Status do SSL/TLS**, selecione o domínio e clique em **Executar AutoSSL**. Leva alguns minutos. Sem HTTPS o login do admin não funciona (o `.htaccess` já redireciona `http` pra `https`).
7. **Confira.** Abra `https://seu-dominio/api/health`: tem que aparecer `{"ok":true}`. A votação fica em `/` e o admin em `/admin`.

Se aparecer uma mensagem de PHP antigo ou de extensão faltando, ajuste no passo 5. Se aparecer "Servidor sem configuração" ou "Algo deu errado", veja o arquivo `error_log` (na pasta `public` ou em **Métricas > Erros**) e confira se o `.env` existe (passo 3).

### Se não der pra apontar pra `public`

Aponte o domínio pra pasta `melhores` mesmo. O `.htaccess` da raiz redireciona tudo pra `public/` e bloqueia `app/`, `data/`, `storage/` e o `.env`. Funciona, mas o certo é a raiz do documento ser `melhores/public`.

### Backup e atualização

- Os votos ficam em `melhores/storage/votos.db`. Pra fazer backup, baixe esse arquivo pelo Gerenciador de Arquivos (de preferência fora do horário de votação).
- Guarde a `ENCRYPTION_KEY` num gerenciador de senhas. **Sem ela os votos não abrem.**
- Pra atualizar o sistema, envie os arquivos novos por cima, **sem apagar** `.env` e `storage/`.
- O limite de tentativas de login e de votos fica no próprio banco, então sobrevive a reinício.

### Valores do `.env`

`APP_ENV=production`, `TRUST_PROXY` (quantos proxies existem na frente: `0` na hospedagem direta, `1` se usar Cloudflare), `ENCRYPTION_KEY` (chave dos dados, não perca), `ADMIN_PASSWORD_HASH`, `SESSION_SECRET`. Opcional: `DB_FILE` (padrão `storage/votos.db`).

Pra gerar outros valores (precisa de PHP na sua máquina):
`php bin/cli.php gen-key`, `php bin/cli.php gen-secret` e `php bin/cli.php hash-password "senha"`.

## Vindo da versão em Node

A chave (`ENCRYPTION_KEY`) e a lista de membros são compatíveis: o `.env.producao` deste repositório usa a mesma chave, e o `data/membros.enc.json` é o mesmo arquivo. O que muda é a senha do admin, que aqui é um hash do PHP (bcrypt) em vez do scrypt do Node. A senha continua a mesma. Os votos do banco `votos.db` do Node também abrem aqui, é só copiar o arquivo pra `storage/` (o formato da tabela e da cifra é o mesmo).

## Lista de membros

`data/membros.enc.json` guarda `{ "options": [...], "aliases": {...} }` cifrado. Pra trocar a lista, edite um JSON local (fora do Git), rode `php bin/cli.php membros-cifrar lista.json` e envie o arquivo novo. Pra ver o conteúdo: `php bin/cli.php membros-decifrar`.

## Categorias

Edite `shared/categorias.json` (o `id` fica salvo nos votos, então não mude de uma edição pra outra). Como o texto das telas é compilado, depois de mudar rode `npm ci && npm run build` e envie a pasta `public/` junto.

## Rodando local

Precisa de PHP 8.1+ (com `pdo_sqlite`, `openssl`, `mbstring`) e, pra mexer nas telas, Node 22+.

```bash
npm ci
php bin/cli.php setup "uma-senha-de-admin"   # cria o .env com chave, segredo e hash
npm run dev                                  # http://localhost:5173 (front) + PHP em :3000 (API)
```

O `data/membros.enc.json` do repositório só abre com a `ENCRYPTION_KEY` de quem o cifrou. Com uma chave nova, recifre a lista (veja "Lista de membros").

Pra gerar de novo o front compilado: `npm run build` (escreve em `public/`).

## Segurança (resumo)

Senha do admin com bcrypt · cookie de sessão assinado, HttpOnly, SameSite=Strict e Secure em produção · limite de tentativas de login e de votos · validação de tudo no servidor (só aceita nomes da lista) · cabeçalhos de segurança (CSP, HSTS) · corpo limitado a 20 KB · votos cifrados no banco · só a pasta `public/` é exposta.
Limite: quem hospeda o servidor tem acesso à chave.

## Testes

`php tests/run.php` (sem dependências; confere cifra compatível com a versão Node, regras de voto, apuração, login, limites e o Excel) e `npm run typecheck`.
