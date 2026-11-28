# CuiDados

Sistema web de denúncias de vazamento de dados, alinhado à LGPD (Lei nº 13.709/2018).
**Projeto Integrador VI-B · CESMAC · Autor: Vinícius Stanley**

O CuiDados protege a integridade e a confidencialidade de informações sensíveis das empresas: colaboradores, parceiros e terceiros relatam, de forma segura e confidencial, incidentes de vazamento, práticas inadequadas de segurança e atividades suspeitas, com opção de anonimato.

> **Documentação completa do código** (arquitetura, cada arquivo, fluxos, segurança, roteiro de apresentação e perguntas da banca): [`docs/DOCUMENTACAO.md`](docs/DOCUMENTACAO.md)

## Sumário
[Funcionalidades](#funcionalidades) · [Início rápido](#início-rápido) · [Estrutura](#estrutura-do-projeto) · [Implantação](#implantação) · [API](#api) · [Segurança e LGPD](#segurança-e-lgpd) · [RIPD](#relatório-de-impacto-ripd) · [Melhorias futuras](#melhorias-futuras)

## Funcionalidades
- **Denúncias** de vazamento de dados, prática inadequada de segurança e atividade suspeita, feitas por colaborador, parceiro ou terceiro.
- **Anonimato ou sigilo:** denúncia anônima não guarda contato; se houver contato, ele é cifrado e só o Encarregado (DPO) o lê.
- **Acompanhamento** por protocolo e chave de acesso, com troca de mensagens e acesso do titular aos dados armazenados.
- **Painel da equipe** (administrador, analista e DPO): triagem, status, notas internas ou públicas, busca e filtros.
- **Auditoria** de quem acessou o quê e quando, com hash encadeado para detectar adulteração.
- **Contas:** troca de senha, livre acesso da equipe aos próprios dados, gestão de usuários, bloqueio após senhas erradas e sessão que expira por inatividade.
- **Retenção:** eliminação de denúncias encerradas após um prazo definido.
- **Interface:** tema claro/escuro, responsiva (com menu hambúrguer), accent color `#FF7001`, cor secundária `#0190FF` e gradientes laranja→azul só em pontos de destaque.
- **Política de privacidade** pública (no rodapé) e página **Sobre** com o objetivo do projeto.

## Início rápido
**Requisitos:** PHP 8.1+ com as extensões `pdo_sqlite`, `sqlite3`, `openssl` e `mbstring`. Confira com:

```
php -m | grep -Ei "sqlite|openssl|mbstring"
```

Se faltar o SQLite:
- Debian/Ubuntu: `sudo apt install php-sqlite3 php-mbstring`
- Fedora: `sudo dnf install php-pdo php-mbstring`
- Arch: `sudo pacman -S php-sqlite` (pacote separado). Se necessário, descomente `extension=pdo_sqlite` e `extension=sqlite3` em `/etc/php/php.ini`

**Executar** (na pasta do projeto):

```
php -S localhost:8000 -t public
```

O `-t public` é necessário para que `src/` e `data/` não fiquem acessíveis pelo navegador.

**Primeiro acesso:** na primeira requisição, `data/primeiro_acesso.txt` traz o login do administrador. Entre em *Painel da equipe*, troque a senha em *Minha conta* e apague o arquivo. O painel avisa enquanto isso não for feito.

## Estrutura do projeto
```
public/              única pasta exposta na web (docroot)
  index.php          ponto de entrada
  assets/css/        tokens (tema), style, pages, panel, mobile, text, motion
  assets/js/         theme, core, report, panel, account, retention, main
src/                 backend: bootstrap, security, crypto, database, audit, helpers, api
views/               layout, telas (home, denunciar, acompanhar, sobre, privacidade, painel, conta) e partials
scripts/backup.sh    backup do banco
docs/                documentação completa do código (DOCUMENTACAO.md)
data/                SQLite, chave e arquivos locais (criada automaticamente; nunca versionar nem expor)
```

## Implantação

### Servidor web
Aponte o *document root* para `public/`. As pastas `src/`, `views/` e `data/` ficam fora da raiz pública.

**Nginx (trecho)**

```nginx
root /var/www/cuidados/public;
index index.php;
location / { try_files $uri $uri/ /index.php?$query_string; }
location ~ \.php$ { include fastcgi_params; fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name; fastcgi_pass unix:/run/php/php-fpm.sock; }
# não use cache na rota ?r=...
```

**Apache:** `DocumentRoot /var/www/cuidados/public` e `AllowOverride None`.

### HTTPS
Use um certificado válido (por exemplo, Let's Encrypt). O sistema redireciona HTTP para HTTPS e envia HSTS fora do `localhost`. Atrás de proxy reverso, encaminhe `X-Forwarded-Proto: https`. O limite de tentativas usa `REMOTE_ADDR`; configure o PHP ou o proxy para que ele reflita o IP real do cliente.

### Chave mestra
Ela cifra o conteúdo das denúncias, os contatos e as notas. Gere um valor com `openssl rand -base64 32` e informe pela variável de ambiente `CANAL_SEGURO_KEY`:

```
CANAL_SEGURO_KEY="valor-gerado" php -S localhost:8000 -t public
```

Apache: `SetEnv CANAL_SEGURO_KEY "..."` · PHP-FPM: `env[CANAL_SEGURO_KEY] = "..."`. Sem a variável, a chave é criada em `data/app.key`.

**Guarde a chave em local separado dos backups do banco e defina-a desde o primeiro uso.** Se ela for perdida ou trocada, as denúncias já cifradas não podem mais ser lidas.

### Permissões
```
chmod 700 data && chmod 600 data/*
```

### Backup e restauração
- `scripts/backup.sh` gera `backups/canal-AAAA-MM-DD-HHMM.tar.gz` com o banco.
- Guarde a chave mestra à parte. Para restaurar, copie o `canal.sqlite` de volta para `data/` e inicie o sistema com a mesma chave.
- Os backups contêm dados cifrados, mas também metadados (tipo, gravidade, datas): proteja-os.

### Rotina recomendada
- Definir o prazo de retenção e usar a aba *Retenção* (DPO ou administrador) periodicamente.
- Revisar a *Auditoria* e conferir o indicador de integridade da cadeia.
- Manter o PHP e o sistema operacional atualizados.

## API
Rotas em `index.php?r=<rota>`, com respostas em JSON. Requisições POST exigem o header `X-CSRF-Token` (obtido em `session`).

| Acesso | Rotas |
|---|---|
| Público | `session`, `report`, `track`, `reply`, `login`, `logout` |
| Equipe (admin, analista, DPO) | `reports`, `report_get&id=`, `status`, `note`, `password`, `my_data` |
| Admin e DPO | `audit`, `retention`, `purge` |
| Admin | `users`, `user_add`, `user_reset`, `user_del` |

## Segurança e LGPD
Todas as regras que o sistema ajuda a fiscalizar valem também para ele:

| Princípio | Como é aplicado |
|---|---|
| Minimização | Só o essencial; contato opcional; o IP do denunciante não é gravado |
| Sigilo do denunciante | Anonimato real; contato cifrado e visível só ao DPO; cada leitura é auditada |
| Segurança | HTTPS, AES-256-GCM em repouso, senhas com hash forte, acesso por função, CSP, CSRF, limite de tentativas, bloqueio de conta |
| Finalidade | Dados usados apenas para tratar o incidente relatado |
| Livre acesso | Denunciante: aba *Acompanhar*. Equipe: *Minha conta → Livre acesso* |
| Responsabilização | Auditoria com hash encadeado; política de privacidade pública; RIPD |

## Relatório de impacto (RIPD)
*Modelo inicial para o projeto acadêmico. Em uso real, deve ser revisado pelo Encarregado (DPO) e pelo jurídico da organização. Versão: novembro de 2026.*

### 1. Descrição do tratamento
Canal para receber denúncias de vazamento de dados, práticas inadequadas de segurança e atividades suspeitas, feitas por colaboradores, parceiros e terceiros, de forma anônima ou identificada.

| Item | Descrição |
|---|---|
| Controlador | Organização que opera o canal |
| Encarregado (DPO) | Designado pela organização; único perfil que vê a identidade de quem se identifica |
| Titulares | Denunciantes, pessoas citadas nas denúncias e equipe do painel |
| Dados tratados | Relato, organização envolvida, data, gravidade, tipos de dados, contato (opcional), mensagens; dados da equipe e registros de auditoria |
| Dados sensíveis | Podem aparecer no relato; o formulário orienta a não incluí-los e registra apenas as categorias |
| Finalidade | Apurar o incidente relatado, garantir a segurança do sistema e prestar contas |
| Retenção | Prazo definido pela organização (sugestão: 365 dias após o encerramento), com eliminação pelo painel |

### 2. Necessidade e proporcionalidade
- **Minimização:** contato opcional; o IP do denunciante não é gravado (apenas um hash com validade de 1 h para limitar abusos).
- **Finalidade:** os dados só servem à apuração; não há compartilhamento comercial.
- **Transparência:** política de privacidade pública e acesso do titular via protocolo e chave.

### 3. Riscos e medidas
| Risco | Medida adotada | Risco residual |
|---|---|---|
| Identificação de denunciante (retaliação) | Anonimato real; contato cifrado e visível só ao DPO; leitura auditada | Baixo |
| Vazamento do banco | AES-256-GCM em conteúdo, contato e notas; chave fora do banco | Baixo/médio: metadados ficam sem cifra |
| Acesso indevido por equipe | Perfis (admin, analista, DPO); auditoria encadeada por hash | Médio: sem 2FA |
| Força bruta no login | Limite por origem, bloqueio de conta por 15 min, sessão expira em 30 min | Baixo |
| Interceptação | HTTPS obrigatório e HSTS | Baixo |
| Ataques web (XSS, CSRF) | CSP restritiva, escape de saída, token CSRF, cookies HttpOnly/SameSite | Baixo |
| Guarda excessiva | Função de eliminação por prazo, registrada na auditoria | Baixo, se usada com regularidade |
| Perda da chave mestra | Backup da chave separado do banco (ver [Implantação](#implantação)) | Médio: depende de procedimento |

### 4. Direitos dos titulares
Denunciante: consulta em *Acompanhar*. Equipe: *Minha conta → Livre acesso*. Demais pedidos: Encarregado (DPO).

## Melhorias futuras
Autenticação em dois fatores, avisos automáticos ao DPO, cifragem dos metadados, anexos com remoção de metadados e testes de segurança independentes.

## Créditos
Projeto Integrador VI-B · CESMAC · Desenvolvido por **Vinícius Stanley**.
