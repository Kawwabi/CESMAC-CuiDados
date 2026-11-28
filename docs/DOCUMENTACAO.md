# CuiDados: documentação técnica e guia de apresentação

**Projeto Integrador VI-B · CESMAC · Autor: Vinícius Stanley**

Este documento explica o que cada parte do código faz, por que foi feita daquele jeito e como apresentar o trabalho. O `README.md` diz *como instalar e rodar*; aqui está o *como funciona por dentro*.

## Como usar este documento

| Se você quer... | Leia |
|---|---|
| Entender o sistema em 2 minutos | [1. Visão geral](#1-visão-geral) |
| Saber onde fica cada coisa | [3. Arquitetura](#3-arquitetura) e [4. Estrutura de arquivos](#4-estrutura-de-arquivos) |
| Explicar o backend | [5. Backend, arquivo por arquivo](#5-backend-arquivo-por-arquivo) |
| Explicar o banco de dados | [6. Banco de dados](#6-banco-de-dados) |
| Mostrar que o sistema é seguro | [7. Segurança](#7-segurança) |
| Acompanhar uma ação do início ao fim | [8. Fluxos ponta a ponta](#8-fluxos-ponta-a-ponta) |
| Explicar a interface | [9. Frontend](#9-frontend) |
| Relacionar com a LGPD | [10. LGPD no sistema](#10-lgpd-no-sistema) |
| Montar a apresentação | [13. Roteiro](#13-roteiro-de-apresentação) e [14. Perguntas da banca](#14-perguntas-prováveis-da-banca) |

---

## 1. Visão geral

### O problema
Informações sensíveis das empresas (dados pessoais, financeiros, estratégicos) vazam por descuido, por falha de processo ou por má-fé. Quem percebe o problema primeiro costuma ser alguém de dentro ou de perto, mas muitas vezes tem medo de retaliação ou não sabe a quem avisar.

### O objetivo
O **CuiDados** é um canal web confidencial para que **colaboradores, parceiros e terceiros** relatem:
- **vazamentos de dados**;
- **práticas inadequadas de segurança**;
- **atividades suspeitas**.

Ao mesmo tempo, o sistema ajuda a fiscalizar a **LGPD** (Lei nº 13.709/2018) e **cumpre a própria lei**: as regras que ele ajuda a fiscalizar também valem para ele.

### Quem usa

| Perfil | Quem é | O que faz no sistema |
|---|---|---|
| **Denunciante** | Colaborador, parceiro ou terceiro | Registra a denúncia (anônima ou identificada), acompanha o andamento, conversa com a equipe e consulta seus dados |
| **Analista** | Equipe autorizada | Lê e trata as denúncias: muda o status, escreve notas |
| **DPO (Encarregado)** | Responsável por dados da organização | Faz o que o analista faz, **mais**: vê a identidade de quem se identificou, vê a auditoria e elimina dados antigos |
| **Administrador** | Gestor do sistema | Faz o que o analista faz, mais: gerencia usuários, vê a auditoria e elimina dados antigos (**não** vê a identidade dos denunciantes) |

### O que o sistema faz (resumo)
Denúncia anônima ou com sigilo · acompanhamento por protocolo e chave · painel da equipe · criptografia em trânsito e em repouso · auditoria encadeada por hash · gestão de usuários e senhas · bloqueio de conta e expiração de sessão · retenção e eliminação de dados · livre acesso do titular · política de privacidade · tema claro/escuro e interface responsiva.

### O que o sistema **não** faz (limites assumidos)
Não tem autenticação em dois fatores, não envia e-mails, não aceita anexos e não cifra os metadados (tipo, gravidade, status, datas). Veja [12. Limitações](#12-limitações-conhecidas-e-melhorias-futuras).

---

## 2. Tecnologias e decisões

| Escolha | Por quê |
|---|---|
| **PHP 8.1+ puro, sem framework** | O código fica pequeno e legível: dá para explicar cada linha. Fácil de hospedar |
| **SQLite (via PDO)** | Banco em um único arquivo, sem servidor para configurar. Suficiente para o escopo do projeto |
| **OpenSSL (AES-256-GCM)** | Criptografia autenticada: cifra e ainda detecta adulteração |
| **JavaScript puro (sem bibliotecas)** | Nada para instalar; o navegador executa direto. Menos superfície de ataque |
| **CSS puro com variáveis** | Tema claro/escuro e cores controlados por *tokens* |
| **Página única (SPA simples) + API JSON** | O PHP entrega a página uma vez; depois o JavaScript conversa com a API sem recarregar |
| **Sem dependências externas** | Nenhuma fonte, script ou CSS vem de terceiros. Isso permite uma política de segurança (CSP) muito restritiva |

---

## 3. Arquitetura

```
Navegador
   │  1) GET /                         → página HTML (views/layout.php)
   │  2) fetch('?r=report', POST JSON) → API JSON (src/api.php)
   ▼
public/index.php  (único ponto de entrada)
   │
   ├─ src/bootstrap.php   → confere extensões PHP, cria data/, carrega os módulos
   │     ├─ security.php  → HTTPS, sessão, CSRF, cabeçalhos de segurança
   │     ├─ crypto.php    → cifrar/decifrar (AES-256-GCM), chave mestra
   │     ├─ database.php  → conexão SQLite, criação de tabelas, migrações, 1º admin
   │     ├─ audit.php     → registro de auditoria encadeado por hash
   │     └─ helpers.php   → funções comuns (JSON, permissões, limite de tentativas...)
   │
   ├─ src/api.php         → se existe ?r=..., responde JSON e ENCERRA
   └─ views/layout.php    → senão, monta a página HTML com as telas (views/*.php)
```

**Ideia central:** existe **um único endereço** (`index.php`). Se a URL tem `?r=nome`, ele é uma chamada de **API** (resposta em JSON). Se não tem, ele devolve a **página**. O navegador carrega a página uma vez e, a partir daí, o JavaScript chama a API.

**Por que `public/` separada?** Só a pasta `public/` é exposta na web. `src/` (código), `views/` e `data/` (banco e chave) ficam **fora** do alcance do navegador. Por isso o servidor é iniciado com `php -S localhost:8000 -t public`.

---

## 4. Estrutura de arquivos

```
cuidados/
├── public/                  ← única pasta acessível pela web
│   ├── index.php            Ponto de entrada
│   └── assets/
│       ├── css/             tokens, style, pages, panel, mobile, text, motion, hover
│       └── js/              theme, core, report, panel, account, retention, main
├── src/                     ← backend (fora da web)
│   ├── bootstrap.php        Inicialização
│   ├── security.php         HTTPS, sessão, CSRF, cabeçalhos
│   ├── crypto.php           Criptografia
│   ├── database.php         Banco de dados
│   ├── audit.php            Auditoria
│   ├── helpers.php          Funções auxiliares
│   └── api.php              Todas as rotas da API
├── views/                   ← telas em HTML (PHP só para incluir)
│   ├── layout.php           Esqueleto da página
│   ├── home.php  denunciar.php  acompanhar.php  sobre.php
│   ├── privacidade.php  painel.php  conta.php
│   └── partials/            header.php  footer.php
├── scripts/backup.sh        Backup do banco
├── data/                    ← criada automaticamente (banco, chave, senha inicial)
├── docs/DOCUMENTACAO.md     Este documento
├── README.md  .gitignore  .gitattributes
```

---

## 5. Backend, arquivo por arquivo

### 5.1 `public/index.php`
Três linhas que importam: carrega `bootstrap.php`, depois `api.php` (que responde e encerra se houver `?r=`) e por fim `layout.php` (a página).

### 5.2 `src/bootstrap.php`: inicialização
1. Define as constantes `ROOT` (raiz do projeto) e `DIR` (pasta `data/`).
2. Cria `data/` (permissão `0700`: só o dono acessa) e um `.htaccess` que nega acesso, como proteção extra caso a pasta fique exposta no Apache.
3. **Confere extensões** (`pdo_sqlite`, `sqlite3`, `openssl`, `mbstring`). Se faltar alguma, mostra uma mensagem clara em vez de um erro confuso.
4. Carrega os módulos: `security`, `crypto`, `database`, `audit`, `helpers`.

### 5.3 `src/security.php`: transporte, sessão e cabeçalhos
- **HTTPS obrigatório:** se a conexão não é HTTPS e o servidor não é `localhost`, redireciona (301) para a versão `https://`. Reconhece proxies reversos pelo cabeçalho `X-Forwarded-Proto`.
- **Sessão:** cookie chamado `cs_sess`, com `HttpOnly` (JavaScript não lê), `Secure` (só HTTPS) e `SameSite=Strict` (não vai em requisições de outros sites).
- **Token CSRF:** gerado uma vez por sessão (32 bytes aleatórios). Toda requisição POST precisa devolvê-lo (ver `api.php`).
- **Expiração por inatividade:** se há um usuário logado e passaram mais de **1800 s (30 min)** desde a última requisição, o login é descartado. `$_SESSION['last']` guarda o horário da última atividade.
- **Cabeçalhos de segurança:**
  - `Content-Security-Policy`: só permite scripts e estilos do **próprio site** (`'self'`), sem inline. Isso barra quase todo ataque de injeção de script (XSS).
  - `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer`, `Cache-Control: no-store` (nada de dados sensíveis em cache).
  - `Strict-Transport-Security` (HSTS) quando em HTTPS: o navegador passa a exigir HTTPS por 2 anos.

### 5.4 `src/crypto.php`: criptografia em repouso
- **`masterKey()`**: devolve a chave mestra de 32 bytes. Vem da variável de ambiente `CANAL_SEGURO_KEY` (passada por SHA-256 para ter exatamente 32 bytes) ou, se não existir, do arquivo `data/app.key` (criado na primeira vez, permissão `0600`). Fica em cache na execução (`static`).
- **`enc($texto)`**: gera um IV aleatório de 12 bytes, cifra com **AES-256-GCM** e devolve `base64(IV + tag + texto cifrado)`. A *tag* de 16 bytes é a "assinatura" que permite detectar adulteração.
- **`dec($valor)`**: separa IV (12 bytes), tag (16 bytes) e conteúdo (`substr(..., 28)`), decifra e verifica a tag. Se o dado foi alterado ou a chave é outra, devolve `[falha de integridade]` em vez de lixo.

> **Em uma frase:** o banco guarda apenas texto ilegível; sem a chave mestra, ninguém lê o conteúdo das denúncias, nem quem copiar o arquivo do banco.

### 5.5 `src/database.php`: banco de dados
A função **`db()`** é chamada em todo lugar e sempre devolve **a mesma conexão** (padrão *singleton*, com `static`).
1. Abre `data/canal.sqlite` (permissão `0600`) com erros em modo exceção.
2. Cria as tabelas se não existirem (`CREATE TABLE IF NOT EXISTS`): `users`, `reports`, `notes`, `rate`, `audit`.
3. **Migrações:** confere as colunas de `users` e adiciona as que faltam (`pw_changed_at`, `initial`, `fail_count`, `locked_until`). Assim, quem já tinha o banco antigo não perde dados ao atualizar.
4. **Primeiro acesso:** se não existe nenhum usuário, cria o administrador `admin@canalseguro.local` com uma senha aleatória, grava em `data/primeiro_acesso.txt` e marca a conta como `initial=1`. A senha é guardada no banco só como hash (Argon2id, quando disponível).

> O e-mail `admin@canalseguro.local` e a variável `CANAL_SEGURO_KEY` mantêm o nome antigo do projeto de propósito, para não quebrar instalações existentes.

### 5.6 `src/audit.php`: auditoria à prova de adulteração
A função **`audit($quem, $acao, $alvo, $equipe)`** grava uma linha na tabela `audit`:
- busca o `hash` da linha anterior (`prev`);
- calcula `hash = SHA-256(prev + data/hora + quem + ação + alvo + ip)`;
- grava tudo.

Cada registro "carrega" o hash do anterior, como os blocos de uma corrente. **Se alguém alterar ou apagar uma linha antiga, todos os hashes seguintes deixam de bater** e o painel mostra "ADULTERADA". O IP só é gravado para a **equipe** (`$equipe = true`); ações de denunciantes **não** guardam IP (minimização).

### 5.7 `src/helpers.php`: funções de apoio

| Função | O que faz |
|---|---|
| `out($dados, $codigo)` | Envia a resposta em JSON com o código HTTP e **encerra** a execução |
| `body()` | Lê o corpo da requisição (JSON) como um array |
| `me()` | Devolve o usuário da sessão, ou `null` |
| `need($funcoes)` | **Porteiro das rotas restritas.** Sem login: erro 401. Função não permitida: erro 403. Também confere se o usuário ainda existe (se foi removido, encerra a sessão) |
| `hashPw($senha)` | Gera o hash da senha (Argon2id se disponível, senão o padrão do PHP) |
| `accountAlerts($usuario)` | Calcula os avisos de segurança: `troque_senha` (conta inicial com a senha original) e `apague_arquivo` (admin e `primeiro_acesso.txt` ainda existe) |
| `clip($texto, $max)` | Remove espaços das pontas e limita o tamanho (proteção contra entradas gigantes) |
| `rateLimit($balde, $max, $janela)` | **Limite de tentativas por origem** (veja abaixo) |
| `findReport($protocolo, $chave)` | Acha a denúncia pelo protocolo e confere a chave comparando hashes com `hash_equals` (comparação segura contra ataques de tempo) |
| `STATUS` | Lista dos status válidos: Recebida, Em análise, Em apuração, Concluída, Arquivada |

**Como funciona o `rateLimit`:** monta uma chave `balde + HMAC-SHA256(IP, chave mestra)`. Ou seja, **não guarda o IP**, só um código irreversível. Cada chamada registra o horário na tabela `rate`; se já houve `max` chamadas nos últimos 600 s, responde 429 ("Muitas tentativas"). Registros com mais de 1 hora são apagados a cada chamada.

| Balde | Onde é usado | Limite (por 10 min) |
|---|---|---|
| `rep` | Criar denúncia | 8 |
| `trk` | Acompanhar | 15 |
| `rpl` | Responder no acompanhamento | 20 |
| `log` | Login | 6 |
| `pwd` | Trocar senha | 6 |
| `myd` | Livre acesso da equipe | 20 |

### 5.8 `src/api.php`: as rotas da API
Todas usam o formato `index.php?r=<rota>`. No início:
1. Se o método é **POST**, exige o cabeçalho `X-CSRF-Token` igual ao da sessão (senão, erro 419).
2. Lê o JSON do corpo e abre o banco.
3. Cada `if ($r === '...')` trata uma rota.

#### Rotas públicas (qualquer pessoa)

**`session`** (GET): devolve o token CSRF, o usuário logado (se houver) e os avisos de segurança. É a primeira chamada do site.

**`report`** (POST): cria uma denúncia.
- Limite: 8 por 10 min por origem.
- **Validações:** descrição entre 20 e 8000 caracteres; categoria, tipo de denunciante e gravidade são conferidos contra listas permitidas (valor inválido vira um padrão seguro); tipos de dados são filtrados por uma lista; textos são cortados (`clip`).
- **Anônima:** se `anonymous` é verdadeiro, o contato **não é guardado**.
- Gera o **protocolo** (`CS-` + 8 caracteres hexadecimais aleatórios) e a **chave de acesso** (16 caracteres hexadecimais em grupos de 4, 64 bits de aleatoriedade).
- **Cifra** descrição, organização e contato com `enc()`. A chave de acesso é guardada só como **hash SHA-256**: nem o sistema consegue recuperá-la.
- Registra na auditoria (`denuncia_criada`) e devolve protocolo e chave **uma única vez**.

**`track`** (POST): acompanhamento e livre acesso do titular.
- Limite: 15 por 10 min. Confere protocolo e chave (`findReport`).
- Devolve status, datas, **todos os dados armazenados** (decifrados) e as mensagens públicas.
- Registra `consulta_titular` na auditoria.

**`reply`** (POST): o denunciante envia mensagem à equipe (nota pública, cifrada, autor `denunciante`).

**`login`** (POST): autentica a equipe.
- Limite: 6 por 10 min por origem.
- Se o e-mail não existe, a conta está bloqueada ou a senha está errada: espera 0,4 s e devolve uma **mensagem genérica**, para não revelar se o e-mail existe.
- A cada senha errada, soma em `fail_count`. Ao chegar a **5**, bloqueia a conta por **15 min** (`locked_until`).
- Sucesso: zera os contadores, **troca o ID da sessão** (`session_regenerate_id`, contra fixação de sessão) e registra `login`.

**`logout`** (POST): encerra a sessão e registra.

#### Rotas da equipe (admin, analista, DPO), protegidas por `need()`

| Rota | O que faz |
|---|---|
| `reports` | Lista as denúncias **sem** decifrar (só metadados) |
| `report_get&id=` | Abre uma denúncia, **decifrando** o conteúdo e as notas. O **contato** só é decifrado se quem pede for o **DPO**, e essa leitura gera um registro especial na auditoria (`leu_identidade_denunciante`) |
| `status` | Muda o status (validado contra `STATUS`) e atualiza a data de atualização |
| `note` | Adiciona nota **interna** (só a equipe vê) ou **pública** (o denunciante vê) |
| `password` | Troca a própria senha: confere a atual, exige 10+ caracteres e diferente da atual, renova o ID da sessão |
| `my_data` | **Livre acesso da equipe:** devolve os dados da conta, os registros de auditoria sobre a pessoa e as notas que ela escreveu |

#### Rotas de DPO e administrador

| Rota | O que faz |
|---|---|
| `audit` | Devolve os últimos 300 registros e **verifica a corrente de hashes inteira** (campo `integra`) |
| `retention` | Conta quantas denúncias encerradas (Concluída/Arquivada) estão sem movimentação há mais de N dias (padrão 365, mínimo 30) |
| `purge` | **Elimina** essas denúncias e suas mensagens, em uma transação, e registra `eliminou_denuncias:N` |

#### Rotas só do administrador

| Rota | O que faz |
|---|---|
| `users` | Lista usuários (sem hash de senha) |
| `user_add` | Cadastra usuário (e-mail válido, senha de 10+ caracteres, função válida) |
| `user_reset` | Redefine a senha de **outra** pessoa (não a própria) |
| `user_del` | Remove um usuário. Não permite remover a si mesmo nem o **último administrador** |

---

## 6. Banco de dados

Arquivo: `data/canal.sqlite`. Cinco tabelas.

### `users`: equipe

| Coluna | Descrição |
|---|---|
| `id`, `email` (único), `name` | Identificação |
| `pass` | **Hash** da senha (nunca a senha) |
| `role` | `admin`, `analista` ou `dpo` |
| `pw_changed_at` | Quando a senha foi trocada pela última vez (vazio = nunca) |
| `initial` | `1` se é a conta criada automaticamente |
| `fail_count`, `locked_until` | Controle de bloqueio de conta |

### `reports`: denúncias

| Coluna | Descrição | Cifrada? |
|---|---|---|
| `protocol` | Código público da denúncia | não |
| `key_hash` | **Hash** da chave de acesso | não (é hash) |
| `created`, `updated` | Datas | não |
| `status`, `category`, `rtype`, `severity` | Andamento, tipo, vínculo do denunciante, gravidade | não |
| `anonymous` | 1 se a denúncia é anônima | não |
| `data_types` | Categorias de dados envolvidos (JSON) | não |
| `occurred` | Data do fato | não |
| `body` | Descrição do fato | **sim** |
| `company` | Organização/sistema envolvido | **sim** |
| `contact` | Contato do denunciante (nulo se anônima) | **sim** |

### `notes`: mensagens e notas
`report_id`, `author` (e-mail da equipe ou `denunciante`), `visibility` (`interna` ou `publica`), `text` (**cifrado**), `created`.

### `rate`: limite de tentativas
`k` (balde + hash do IP) e `ts` (horário). Registros somem após 1 hora.

### `audit`: auditoria
`ts`, `actor`, `action`, `target`, `ip` (só equipe), `prev` (hash anterior) e `hash` (hash deste registro).

> **Por que os metadados não são cifrados?** Para a equipe conseguir listar, filtrar e priorizar as denúncias sem decifrar uma por uma. Isso é um risco residual assumido e está descrito no RIPD (no `README.md`).

---

## 7. Segurança

Mapa **ameaça → defesa → onde está**.

| Ameaça | Defesa | Onde |
|---|---|---|
| Alguém copiar o banco | AES-256-GCM em conteúdo, contato e notas; chave fora do banco | `crypto.php` |
| Interceptar a comunicação | HTTPS obrigatório + HSTS | `security.php` |
| Identificar quem denunciou | Anonimato real (nada guardado); contato cifrado e só o DPO lê; cada leitura auditada | `api.php` (`report`, `report_get`) |
| Equipe acessar além do permitido | Perfis e `need()`; conferência a cada requisição | `helpers.php` |
| Adulterar o histórico de acessos | Auditoria encadeada por hash, verificada no painel | `audit.php`, `api.php` (`audit`) |
| Adivinhar senhas ou chaves | Limite por origem, bloqueio da conta após 5 erros, atraso de 0,4 s, hash forte | `helpers.php`, `api.php` (`login`) |
| Roubo de senha em vazamento | Senhas guardadas só como hash Argon2id | `database.php`, `helpers.php` |
| Sessão esquecida aberta | Expira em 30 min de inatividade | `security.php` |
| Fixação/roubo de sessão | Cookie `HttpOnly`/`Secure`/`SameSite`; ID renovado no login e na troca de senha | `security.php`, `api.php` |
| CSRF (comando forjado por outro site) | Token em todo POST + `SameSite=Strict` | `security.php`, `api.php` |
| XSS (injeção de script) | CSP sem inline; todo texto dinâmico passa por `esc()` no JavaScript | `security.php`, `core.js` |
| Injeção de SQL | Somente consultas preparadas (`prepare`/`execute`) | todo o backend |
| Entradas gigantes/inválidas | `clip()`, listas permitidas e validações | `api.php` |
| Guardar dados além do necessário | Retenção e eliminação por prazo | `api.php` (`purge`) |
| Senha inicial esquecida | Avisos no painel até trocar a senha e apagar o arquivo | `helpers.php` (`accountAlerts`) |
| Arquivos sensíveis expostos | Só `public/` é servida; `data/` fora da web + `.htaccess` + `.gitignore` | estrutura de pastas |

---

## 8. Fluxos ponta a ponta

### 8.1 Denunciar
1. A pessoa abre **Denunciar**, preenche e marca (ou não) "Denúncia anônima".
2. `report.js` envia `POST ?r=report` com o JSON e o token CSRF.
3. `api.php` valida, **cifra**, guarda só o hash da chave, registra na auditoria.
4. Resposta: `{protocol, key}`. A tela mostra os dois **uma única vez**, com botões de copiar.

### 8.2 Acompanhar e livre acesso do denunciante
1. Em **Acompanhar**, a pessoa informa protocolo e chave.
2. `POST ?r=track` → o servidor compara o hash da chave → decifra → devolve tudo o que está armazenado, mais as mensagens públicas.
3. Ela pode enviar mensagens (`reply`). Cada consulta fica na auditoria.

### 8.3 Login e tratamento pela equipe
1. Ícone de login → formulário → `POST ?r=login`.
2. Com sucesso, o cabeçalho passa a mostrar o círculo da conta e o painel é aberto.
3. A lista vem de `reports` (sem decifrar). Ao abrir uma denúncia: `report_get` decifra, audita a leitura e (só para o DPO) mostra o contato.
4. O analista muda o status e adiciona notas (`status`, `note`).

### 8.4 Primeiro acesso do administrador
1. Na primeira requisição, `db()` cria o admin e o arquivo `data/primeiro_acesso.txt`.
2. Ao entrar, o painel exibe um quadro de aviso: trocar a senha e apagar o arquivo.
3. Em **Minha conta**, a troca grava `pw_changed_at`; o aviso de senha some. O aviso do arquivo some quando ele é apagado do servidor.

### 8.5 Retenção
**Retenção** (DPO/admin) → escolhe o prazo → `retention` mostra quantas denúncias são elegíveis → **Eliminar** (confirmação) → `purge` apaga notas e denúncias em uma transação e audita.

### 8.6 Livre acesso da equipe
**Minha conta → Ver meus dados** → `my_data` devolve conta, auditoria e notas → pode **baixar em JSON** (o arquivo é montado no navegador, com `Blob`).

---

## 9. Frontend

### 9.1 Como a página é montada
`views/layout.php` monta o HTML: carrega `theme.js` **primeiro e sem adiar** (para o tema escuro valer antes da primeira pintura, evitando um "flash" branco), depois os CSS, o cabeçalho, as telas, o rodapé e, por último, os scripts com `defer`.

Todas as telas ficam na mesma página. Cada uma é uma `<section id="v-nome">`. Apenas uma está visível; as outras têm a classe `hid` (`display:none`). Trocar de aba = mostrar uma seção e esconder as demais.

| Tela | Arquivo | Conteúdo |
|---|---|---|
| `v-home` | `home.php` | Apresentação, como funciona, o que protegemos, perguntas frequentes |
| `v-denunciar` | `denunciar.php` | Formulário de denúncia e tela de confirmação |
| `v-acompanhar` | `acompanhar.php` | Consulta por protocolo e chave |
| `v-sobre` | `sobre.php` | Objetivo do projeto |
| `v-privacidade` | `privacidade.php` | Política de privacidade (link no rodapé) |
| `v-painel` | `painel.php` | Login e painel da equipe |
| `v-conta` | `conta.php` | Minha conta e livre acesso da equipe |

### 9.2 Convenções que aparecem no código
- `data-v="nome"`: botões do cabeçalho; `go('nome')` mostra a tela correspondente.
- `data-go="nome"`: qualquer botão/link que leva a uma tela.
- `data-p="aba"`: abas internas do painel.
- `data-copy="id"`: botão que copia o texto de um elemento.
- `.hid`: esconde um elemento.
- `$()` e `$$()`: atalhos para `querySelector` e `querySelectorAll`.

### 9.3 JavaScript, arquivo por arquivo

**`theme.js`**: aplica o tema salvo (`localStorage`) ou o do sistema (`prefers-color-scheme`).

**`core.js`**: o "miolo" compartilhado:
- `esc(texto)`: **escapa HTML** (`<`, `>`, `&`, aspas). Todo texto vindo do usuário passa por aqui antes de ir para a tela: é a defesa contra XSS.
- `fmt(data)`: formata datas em pt-BR.
- `api(rota, corpo, extra)`: **única porta de comunicação com o servidor**. Faz o `fetch`, inclui o token CSRF nos POST, trata erros e, se a sessão expirou (401), volta para a tela de login com um aviso.
- `flash(seletor, texto, tipo)`: mostra mensagem de erro/sucesso.
- `go(tela, empurrar)`: troca de tela, atualiza o item ativo, lembra a aba na sessão, mantém o botão Voltar funcionando **sem alterar a URL** (usa `history.pushState` com a mesma URL) e rola ao topo (suave ao trocar de aba, instantâneo ao carregar).
- Menu hambúrguer (`setNav`), alternância de tema, animação do FAQ (abre e anima no mesmo instante) e *listeners* globais de `data-v` / `data-go`.

**`report.js`**: formulário de denúncia (monta os tipos de dados, mostra/oculta o campo de contato conforme "anônima", envia `report`, exibe protocolo e chave), acompanhamento (`track`, mensagens com `reply`) e o botão **Copiar**.

**`panel.js`**: painel da equipe e conta.
- `panel()`: reage ao estado de login (mostra/esconde login, painel, círculo da conta, abas por função).
- `showP(aba)`: troca a aba interna (Denúncias, Auditoria, Retenção, Usuários).
- `setAlerts` / `renderAlerts` / `refreshAlerts`: avisos de segurança (senha inicial, arquivo de primeiro acesso) e ponto vermelho.
- `ask({...})`: janela de confirmação (`<dialog>`) reutilizada para redefinir senha e remover usuário.
- `loadList`, `renderStats`, `renderTable`: lista, contadores e filtros de denúncias.
- `open_(id)`: detalhe da denúncia, notas e mudança de status.
- `loadAudit`, `loadUsers`, `renderAcc`: auditoria, gestão de usuários e a tela Minha conta (troca de senha).
- Menu do círculo da conta (Minha conta / Sair).

**`account.js`**: livre acesso da equipe: `loadMyData`, `renderMyData` e o download em JSON.

**`retention.js`**: tela de retenção (`loadRet`, botão de eliminar).

**`main.js`**: **inicialização**. Restaura a aba, mostra a tela, chama `session`, guarda o token CSRF e o usuário e, se o servidor falhar, mostra um aviso em vez de uma tela vazia.

### 9.4 CSS, arquivo por arquivo
A **ordem** importa (os últimos vencem em empates): `tokens → style → pages → panel → mobile → text → motion → hover`.

| Arquivo | Papel |
|---|---|
| `tokens.css` | **Variáveis de cor** (design tokens) dos temas claro e escuro: `--ac` (laranja `#FF7001`), `--bl` (azul `#0190ff`), fundos, textos, bordas e as versões de texto `--ac-t`/`--bl-t` |
| `style.css` | Base: tipografia, cabeçalho, botões, formulários, cartões, tabelas |
| `pages.css` | Páginas: início, passos, ícones, FAQ, política, rodapé, logo, alternância laranja/azul, página Sobre |
| `panel.css` | Painel: avatar, menu da conta, abas, contadores, filtros, diálogo |
| `mobile.css` | Celular: menu hambúrguer, ajustes de espaçamento |
| `text.css` | Centralização óptica do texto em círculos e etiquetas |
| `motion.css` | Transições e animações simples (entrada de telas, hover, fade) |
| `hover.css` | Anel de gradiente que gira no hover |

**Decisões de design**
- **Laranja é a cor primária; o azul é secundário** e entra de forma alternada (1 laranja, 2 azul, 3 laranja...). Gradientes laranja/azul aparecem em poucos pontos: marca do logo, faixa dos blocos finais e anel do hover.
- **Contraste:** texto pequeno usa versões mais escuras de laranja/azul no tema claro (`--ac-t`, `--bl-t`).
- **Sem estilos inline:** a CSP bloqueia `style="..."`, por isso há classes utilitárias (`mt12`, `w420`...).

**Técnicas de CSS que valem citar**
- **Variáveis CSS + atributo `data-theme`** trocam o tema inteiro mudando poucos valores.
- **Hover em gradiente (`hover.css`)**: um pseudo-elemento `::before` com `conic-gradient` e uma *máscara* (`mask-composite`) que deixa **só a borda** visível. A propriedade registrada `@property --ang` permite **animar o ângulo**, o que faz o gradiente girar. O anel aparece com *fade* (`opacity`) e a animação só roda com o mouse em cima (`animation-play-state`).
- **`text-box: trim-both cap alphabetic`** (`text.css`): apara o espaço vazio da fonte para o número/letra ficar centralizado de verdade. Navegadores sem suporte usam um ajuste simples de reserva.
- **Menu móvel animado:** a altura do painel passa de `max-height:0` para um valor, o que empurra o conteúdo suavemente.
- **`prefers-reduced-motion`:** quem pede menos movimento no sistema não vê animações.

### 9.5 Acessibilidade e experiência
Rótulos `aria-label`, `aria-current` na aba ativa, `aria-expanded` nos menus, foco visível por teclado, linhas de tabela acessíveis por teclado, `<dialog>` nativo para confirmações, tema que respeita a preferência do sistema.

---

## 10. LGPD no sistema

### Princípios → implementação

| Princípio | Como o sistema aplica | Onde |
|---|---|---|
| **Minimização** | Contato opcional; anônima não guarda contato; IP do denunciante nunca gravado (só um hash por 1 h para limitar abusos) | `api.php`, `helpers.php` |
| **Sigilo do denunciante** | Contato cifrado; só o DPO lê; leitura auditada | `api.php` |
| **Segurança** | HTTPS, AES-256-GCM, hash de senhas, perfis, CSP, CSRF, bloqueio de conta | vários |
| **Finalidade** | Dados usados só para tratar o incidente; política deixa isso explícito | `privacidade.php` |
| **Livre acesso** | Denunciante: `track`. Equipe: `my_data` | `api.php` |
| **Responsabilização** | Auditoria encadeada; política pública; RIPD | `audit.php`, `README.md` |
| **Limitação da guarda** | Retenção e eliminação por prazo | `api.php` (`purge`) |

### Conceitos (arts. 5º)
- **Dado pessoal:** identifica alguém (nome, CPF, e-mail, IP).
- **Dado sensível:** origem racial, saúde, biometria, opinião política, religião.
- **Titular:** a pessoa a quem os dados se referem (denunciante, pessoa citada, membro da equipe).
- **Controlador:** quem decide como e por que tratar (a organização que opera o canal).
- **Operador:** quem trata em nome do controlador (por exemplo, o provedor de hospedagem).
- **Encarregado (DPO):** canal entre a organização, os titulares e a ANPD.

### Tratamento das pessoas citadas
Quem é citado em uma denúncia também é titular. Os pedidos dessas pessoas passam pelo DPO, que preserva a identidade de quem denunciou e a apuração em andamento. Isso está na política de privacidade.

---

## 11. Papéis e permissões

| Ação | Denunciante | Analista | DPO | Admin |
|---|:-:|:-:|:-:|:-:|
| Criar denúncia / acompanhar / responder | ✔ | | | |
| Listar e abrir denúncias | | ✔ | ✔ | ✔ |
| Mudar status e escrever notas | | ✔ | ✔ | ✔ |
| **Ver identidade (contato) do denunciante** | | | ✔ | |
| Ver auditoria | | | ✔ | ✔ |
| Eliminar denúncias antigas (retenção) | | | ✔ | ✔ |
| Gerenciar usuários | | | | ✔ |
| Trocar a própria senha / livre acesso | | ✔ | ✔ | ✔ |

---

## 12. Limitações conhecidas e melhorias futuras

Conhecer os limites e dizê-los com clareza é parte de um bom trabalho.

| Limitação | Observação |
|---|---|
| **Sem autenticação em dois fatores** | Reduz a proteção das contas da equipe. Melhoria natural |
| **Metadados sem cifra** | Tipo, gravidade, status e datas ficam legíveis no banco para permitir a triagem |
| **Chave mestra única** | Quem tem a chave lê tudo. Em produção, guardar fora do servidor (variável de ambiente, cofre de segredos) e fazer backup separado |
| **Sem avisos automáticos** | Nenhum e-mail ao DPO quando chega denúncia grave |
| **Sem anexos** | Evita arquivos com metadados que identificam o autor |
| **Auditoria detecta, não impede** | A corrente de hashes mostra a adulteração, mas não a bloqueia |
| **Prefixo `CS-` do protocolo** | Vem do nome antigo ("Canal Seguro"). É só estético e pode ser trocado |
| **SQLite** | Ótimo para o projeto; para muita concorrência, migrar para PostgreSQL/MySQL |
| **IP atrás de proxy** | O limite de tentativas usa o endereço que o PHP enxerga. Atrás de proxy reverso é preciso configurar para refletir o IP real |
| **Sem testes automatizados** | Os testes foram manuais. Uma suíte de testes de API seria o próximo passo |
| **Retenção manual** | A eliminação é feita pelo DPO/admin no painel (não roda sozinha) |

---

## 13. Roteiro de apresentação

Sugestão para **8 a 10 minutos**.

1. **Problema e objetivo (1 min).** "Quem percebe um descuido com dados muitas vezes tem medo ou não sabe a quem avisar. O CuiDados é um canal confidencial para isso, e que cumpre a LGPD que ajuda a fiscalizar."
2. **Demonstração como denunciante (2 min).** Faça uma denúncia **anônima**; mostre protocolo e chave; abra **Acompanhar** e mostre os dados armazenados (livre acesso).
3. **Demonstração como equipe (2 min).** Entre como admin (mostre o aviso de primeiro acesso), abra a denúncia, mude o status e escreva uma nota pública; volte ao acompanhamento e mostre a mensagem. Crie um usuário **DPO** e mostre que só ele vê a identidade em uma denúncia **identificada**.
4. **Segurança (2 min).** Mostre a **Auditoria** com o indicador de integridade. Explique a cifragem (mostre o banco com o conteúdo ilegível, se possível), o bloqueio de conta e o limite de tentativas.
5. **LGPD (1 min).** Política de privacidade, livre acesso, retenção/eliminação.
6. **Decisões e limitações (1 min).** PHP puro e SQLite para ficar claro e explicável; sem 2FA e metadados sem cifra como melhorias futuras.

**Dica de demonstração do banco cifrado:** abra `data/canal.sqlite` com um visualizador de SQLite e mostre que `body`, `company` e `contact` são texto ilegível, enquanto `status` e `category` aparecem normais. Isso torna a criptografia "visível" para a banca.

---

## 14. Perguntas prováveis da banca

**Por que PHP e SQLite, sem framework?**
Para o código ser pequeno e totalmente explicável. Para o escopo do projeto, SQLite basta; a troca por outro banco é simples porque o acesso é feito via PDO.

**Como o anonimato é garantido?**
Na denúncia anônima, o contato nem é gravado e o IP do denunciante não é registrado. O acesso posterior é feito por protocolo e chave aleatórios, sem conta.

**E se o DPO ou um administrador quiser descobrir quem denunciou?**
Só o DPO decifra o contato (e só existe contato se a pessoa escolheu se identificar), e cada leitura gera um registro na auditoria. O administrador **não** vê o contato.

**O que acontece se alguém roubar o arquivo do banco?**
Conteúdo, organização, contato e notas estão cifrados com AES-256-GCM. Sem a chave mestra, que fica fora do banco, o conteúdo é ilegível. Metadados (como status e categoria) ficam visíveis. É um risco residual documentado.

**E se alguém alterar a auditoria?**
Cada registro guarda o hash do anterior. Alterar ou apagar uma linha quebra a corrente e o painel mostra "ADULTERADA". A auditoria detecta, mas não impede a alteração por quem tem acesso direto ao arquivo.

**Por que a chave de acesso é guardada como hash?**
Como acontece com senhas: se o banco vazar, as chaves não podem ser usadas. O custo é que uma chave perdida não pode ser recuperada, e a política avisa isso.

**Como o sistema se protege de força bruta?**
Limite de tentativas por origem (sem guardar o IP, só um hash por 1 hora), atraso de 0,4 s por erro, bloqueio da conta por 15 minutos após 5 erros e senhas com hash forte.

**Como o sistema evita XSS?**
Todo texto dinâmico passa por `esc()` antes de ir para a tela e a política de segurança (CSP) bloqueia scripts e estilos inline e de outros sites.

**Como o sistema cumpre o "livre acesso"?**
O denunciante vê tudo o que está armazenado em "Acompanhar". A equipe faz o mesmo em "Minha conta", com opção de baixar em JSON. Cada consulta é auditada.

**Os dados ficam guardados para sempre?**
Não. O DPO ou o administrador elimina denúncias encerradas após um prazo (sugestão: 365 dias). A função de eliminação existe no painel e é auditada.

**O que vocês melhorariam?**
Autenticação em dois fatores, avisos automáticos ao DPO, cifragem dos metadados, anexos com remoção de metadados e testes automatizados.

---

## 15. Glossário

| Termo | Significado |
|---|---|
| **AES-256-GCM** | Algoritmo de criptografia que cifra e verifica integridade |
| **Argon2id** | Algoritmo moderno de hash para senhas |
| **Auditoria** | Registro de quem fez o quê e quando |
| **API** | Conjunto de rotas que o navegador chama para falar com o servidor |
| **CSP** | Política de segurança de conteúdo: define de onde a página pode carregar scripts e estilos |
| **CSRF** | Ataque em que outro site força uma ação em nome do usuário logado |
| **DPO / Encarregado** | Responsável pela proteção de dados na organização |
| **Hash** | "Impressão digital" irreversível de um dado |
| **HMAC** | Hash com chave secreta |
| **HSTS** | Cabeçalho que obriga o navegador a usar HTTPS |
| **JSON** | Formato de texto para trocar dados entre navegador e servidor |
| **LGPD** | Lei Geral de Proteção de Dados (Lei nº 13.709/2018) |
| **Metadados** | Dados "sobre" os dados (tipo, status, datas) |
| **PDO** | Camada do PHP para acessar bancos de dados com segurança |
| **RIPD** | Relatório de Impacto à Proteção de Dados Pessoais |
| **Singleton** | Padrão em que existe uma única instância (como a conexão `db()`) |
| **SPA** | Página única: troca de tela sem recarregar |
| **XSS** | Ataque que injeta scripts em uma página |

---

*CuiDados · Projeto Integrador VI-B · CESMAC · Desenvolvido por Vinícius Stanley.*
