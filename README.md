# SISATI — Sistema de Serviços e Atendimento de TI

Sistema web de **chamados de TI** para órgãos públicos (CGTI/SEAD). Serve para abrir, atender e acompanhar chamados, controlar prazos (SLA), gerar relatórios e exibir um painel de indicadores em TV.

Feito em **PHP 8.2+** puro (MVC próprio, sem framework) e **MySQL/MariaDB**.

---

## Índice

1. [O que o sistema faz](#1-o-que-o-sistema-faz)
2. [Quem pode fazer o quê (perfis)](#2-quem-pode-fazer-o-quê-perfis)
3. [Como o sistema funciona, passo a passo](#3-como-o-sistema-funciona-passo-a-passo)
4. [Requisitos](#4-requisitos)
5. [Instalação](#5-instalação)
6. [Atualizando um sistema que já está no ar](#6-atualizando-um-sistema-que-já-está-no-ar)
7. [Configuração (`.env`)](#7-configuração-env)
8. [Colocando em produção](#8-colocando-em-produção)
9. [Segurança](#9-segurança)
10. [Estrutura de pastas](#10-estrutura-de-pastas)
11. [Testes](#11-testes)
12. [Problemas comuns](#12-problemas-comuns)

---

## 1. O que o sistema faz

- **Chamados:** abertura (com fotos), comentários, anexos, avaliação do atendimento, fechamento e reabertura.
- **Status:** `aberto`, `em_andamento`, `aguardando`, `resolvido` e `fechado`.
- **Prioridades e SLA:** baixa, média, alta e urgente, cada uma com prazo em horas.
- **Aprovação de cadastros:** quem se cadastra fica *pendente* até um administrador aprovar.
- **Secretarias e locais:** cada secretaria tem número próprio (1, 2, 3…) e sua própria página para cadastrar os locais dela.
- **Equipamentos:** lista usada no relatório de encerramento.
- **Relatórios:** filtros, exportação para Excel e versão pública para o painel da TV.
- **Painel (TV):** indicadores em tempo real.
- **Usuários:** busca, filtro por situação, foto de perfil, troca e redefinição de senha, ativar/desativar.

---

## 2. Quem pode fazer o quê (perfis)

| Perfil | Quem é | O que acessa |
|---|---|---|
| `solicitante` | Servidor que abre chamados | Abre e acompanha **só os próprios** chamados. Em chamado fechado, vê apenas a **mensagem pública** de encerramento. **Não** tem a aba Relatórios. |
| `tecnico` | Equipe de TI | Todos os chamados e **todos os relatórios**, com a mensagem pública **e** as notas internas de TI. Exporta para Excel. |
| `admin` | Administrador | Tudo o que o técnico vê, mais: aprovar/rejeitar cadastros, gerenciar usuários, secretarias, locais e equipamentos. |
| `painel` | Login usado na TV | Vê o painel de indicadores e uma versão **pública e somente leitura** dos relatórios (sem nomes, sem descrição do problema, sem mensagens, sem exportar). |

> Novos cadastros entram como `solicitante`. Só o administrador muda o perfil de alguém (em *Usuários*).

---

## 3. Como o sistema funciona, passo a passo

### 3.1 Cadastro e aprovação de usuários

1. A pessoa abre **Criar conta** e preenche os dados, incluindo o **código da instituição** (veja o `.env`).
2. A conta nasce **pendente**. Ela **consegue entrar**, mas só vê a tela *"Cadastro aguardando aprovação"*. Qualquer outra página a leva de volta para essa tela.
3. O administrador abre **Usuários**. Os pendentes aparecem no topo, com os botões **Aprovar** e **Rejeitar** (o menu mostra quantos estão esperando).
4. Ao **aprovar**, o acesso completo é liberado na hora (basta a pessoa atualizar a página).
5. Ao **rejeitar**, a pessoa perde a sessão e **não consegue mais entrar**. O administrador pode aprovar depois, se mudar de ideia.

Usuários que já existiam antes dessa função continuam **aprovados** automaticamente.

### 3.2 Abrir um chamado (com foto)

1. Em **Novo chamado**, escolha a secretaria e o local, descreva o problema e a prioridade.
2. Para fotos, use **Câmera** (no celular abre a câmera) ou **Galeria**. Dá para tirar várias fotos seguidas, até **5 por chamado**.
3. As fotos são reduzidas no próprio navegador antes de enviar (fotos de celular são grandes). O servidor ainda confere o tipo do arquivo, corrige a rotação e guarda em JPEG.
4. Formatos aceitos: JPG, PNG e WebP, até 5 MB cada.

### 3.3 Encerrar um chamado (técnico ou administrador)

Ao fechar, o formulário tem **dois campos de texto separados**, **ambos obrigatórios**:

| Campo | Quem lê | Para que usar |
|---|---|---|
| **Mensagem para o Solicitante (Pública)** | O solicitante, na página do chamado fechado | Explicar em linguagem simples o que foi feito. |
| **Notas Internas de TI (Privado)** | Só técnicos e administradores | Senhas, IPs, detalhes técnicos. |

O solicitante **nunca** recebe a nota interna: o servidor nem envia esse texto para a tela dele. Se o chamado for reaberto, a mensagem pública some para ele até um novo encerramento.

### 3.4 Secretarias e locais

- Cada secretaria tem um **número próprio** (1, 2, 3, 4…), independente do ID interno do banco. É esse número que aparece na tela e no endereço (`/secretarias/2`).
- Ao **excluir** uma secretaria, os números seguintes sobem uma posição, sem buracos na sequência.
- **Clique no nome da secretaria** para abrir a página dela: ali você cadastra, ativa/desativa e exclui os **locais** daquela secretaria. O vínculo é automático, sem escolher a secretaria num campo.
- Não dá para excluir secretaria ou local que já tenha chamados ou usuários ligados. Nesse caso, **desative**.

### 3.5 Relatórios

| Perfil | O que vê em `/relatorios` |
|---|---|
| Técnico / Admin | Lista completa, filtros (data, tipo, técnico), botão para o chamado e exportação para Excel (com as colunas *Mensagem Pública* e *Notas Internas de TI*). |
| Painel (TV) | Resumo público: chamado, local, tipo, tempo e se cumpriu o SLA. |
| Solicitante | Sem acesso (a aba nem aparece). Vê só a mensagem pública dentro do próprio chamado. |

### 3.6 Senha

- O ícone de olho no login e no cadastro mostra/oculta a senha.
- **Esqueci a senha:** a pessoa registra o pedido e o administrador gera uma **senha temporária** em *Usuários*. No próximo login ela é obrigada a trocar.
- **Aviso por e-mail:** quando alguém pede acesso (cadastro) ou senha temporária, a equipe recebe um e-mail com os dados da pessoa e um botão que abre a tela de Usuários. Veja a seção 7.
- O login tem limite de tentativas (5 erros bloqueiam por 15 minutos).

---

## 4. Requisitos

- PHP **8.2 ou superior** com as extensões `pdo_mysql`, `mbstring`, `xml`, `zip` e `gd` (a extensão `exif` é recomendada: corrige a rotação das fotos).
- MySQL 5.7+ ou MariaDB 10.4+.
- [Composer](https://getcomposer.org/) (dispensável se o pacote já veio com a pasta `vendor/`).

---

## 5. Instalação

### 5.1 Instalação rápida (recomendada)

```bash
composer install     # baixa as dependências
composer setup       # cria o .env, o banco, as tabelas e o administrador
composer serve       # sobe o servidor em http://localhost:8000
```

O `composer setup` pergunta os dados do banco (o usuário precisa poder criar bancos), o e-mail e a senha do administrador, e gera o `.env` sozinho. No primeiro login, o administrador é obrigado a trocar a senha.

### 5.2 Sem Composer (pacote com `vendor/`)

- **Windows:** dois cliques em `instalar.bat`
- **Linux/Mac:** `./instalar.sh`

### 5.3 Instalação manual

1. Copie `.env.example` para `.env` e preencha os dados do banco.
2. Gere o hash da senha do administrador:
   ```bash
   php -r "echo password_hash('SuaSenhaForte123', PASSWORD_DEFAULT);"
   ```
3. Em `database/install.sql`, troque `SUBSTITUA_PELO_HASH_GERADO` pelo hash gerado.
4. Importe o banco:
   ```bash
   mysql -u SEU_USUARIO -p < database/install.sql
   ```
   O script é seguro para rodar de novo: usa `CREATE TABLE IF NOT EXISTS` e `INSERT IGNORE`, então não apaga dados.

> **Banco novo?** O `install.sql` já traz tudo (aprovação de usuários e numeração das secretarias). **Não** rode as migrações.

---

## 6. Atualizando um sistema que já está no ar

Siga sempre esta ordem:

1. **Faça backup do banco:**
   ```bash
   mysqldump -u SEU_USUARIO -p sistema_chamados > backup_antes_da_atualizacao.sql
   ```
2. **Rode a migração SQL** (uma única vez):
   ```bash
   mysql -u SEU_USUARIO -p < database/migrations/2026_12_02_aprovacao_usuarios_e_numero_secretarias.sql
   ```
   Se o seu sistema é anterior ao campo "Seu nome" do chamado, rode também:
   ```bash
   mysql -u SEU_USUARIO -p sistema_chamados < database/migrations/2026_12_07_nome_solicitante_chamados.sql
   ```
   As migrações só **adicionam colunas** (nada é apagado):
   - `usuarios`: `status_aprovacao`, `aprovado_em`, `aprovado_por` (quem já existe fica *aprovado*).
   - `secretarias`: `numero` (preenchido 1, 2, 3… na ordem atual).
3. **Copie os arquivos novos** por cima dos antigos. Se o seu servidor tem arquivos personalizados (título, cores, textos), copie só os arquivos alterados e compare antes de sobrescrever.
4. **Confira** a tabela `relatorios`: ela precisa da coluna `solucao_publica` (já vem no `install.sql`).
5. Abra o sistema e teste: login, abrir chamado, fechar chamado e a tela *Usuários*.

> Atenção: se a migração der erro de *"Duplicate column"*, ela já foi aplicada antes. Não rode de novo.

---

## 7. Configuração (`.env`)

| Variável | Para que serve |
|---|---|
| `APP_ENV` / `APP_DEBUG` | `local`/`true` em desenvolvimento; `production`/`false` em produção |
| `APP_URL` | Endereço público do sistema |
| `APP_TIMEZONE` | Fuso horário (ex.: `America/Fortaleza`) |
| `APP_BASE_PATH` | Vazio se o sistema roda na raiz; `/chamados` se roda numa subpasta |
| `APP_CODIGO_INSTITUICAO` | Código exigido no cadastro de novos usuários (use algo longo) |
| `DB_HOST`, `DB_PORT` | Servidor e porta do MySQL |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Banco e credenciais |
| `MAIL_HOST`, `MAIL_PORT` | Servidor SMTP e porta. Deixe `MAIL_HOST` vazio para desligar os avisos |
| `MAIL_ENCRYPTION` | `tls` (porta 587), `ssl` (porta 465) ou `none` (porta 25) |
| `MAIL_USERNAME`, `MAIL_PASSWORD` | Login do e-mail que envia (Gmail e Outlook pedem *senha de app*) |
| `MAIL_FROM`, `MAIL_FROM_NAME` | Endereço e nome que aparecem como remetente |
| `MAIL_NOTIFY` | Quem recebe os avisos, separados por vírgula. Vazio = todos os administradores ativos |

Se o e-mail falhar (servidor fora do ar, senha errada), o sistema continua normal: o pedido é registrado e o erro vai para o log do PHP.

---

## 8. Colocando em produção

- Aponte o `DocumentRoot` (Apache) ou `root` (Nginx) para a pasta **`public/`**.
- Use `APP_ENV=production` e `APP_DEBUG=false`.
- Crie um usuário de banco só com acesso a este banco, em vez de usar o `root`.
- Troque o `APP_CODIGO_INSTITUICAO` de tempos em tempos.
- Faça backup do banco com frequência.

---

## 9. Segurança

- Senhas guardadas com `password_hash` e política de senha mínima.
- Proteção **CSRF** em todos os formulários.
- Limite de tentativas de login e de cadastro.
- Cadastro só com o código da instituição.
- Contas novas só usam o sistema depois de **aprovadas por um administrador**.
- O solicitante só vê **os próprios chamados**; notas internas de TI nunca são enviadas a ele.
- Anexos só abrem para o dono do chamado e para a equipe de TI.
- O `.htaccess` bloqueia `app/`, `vendor/`, `.env`, `.sql` e outros arquivos sensíveis.

---

## 10. Estrutura de pastas

```
app/
  Controllers/   recebem as requisições
  Services/      regras de negócio
  Repositories/  consultas ao banco
  Models/        entidades
  Core/          rotas, telas, sessão, CSRF, autenticação
  Middleware/    controle de acesso (inclui o bloqueio de conta pendente)
bin/setup.php    instalador automático
bootstrap/       carrega o autoload e o .env
config/          banco e listas fixas (tipos de chamado, equipamentos)
database/
  install.sql    banco completo (instalação nova)
  migrations/    ajustes para bancos já instalados
public/          único diretório exposto na web (index.php e assets)
resources/views/ telas
routes/web.php   todas as rotas
tests/manual/    scripts de teste
```

**Onde mexer quando quiser mudar algo:**

| Quero mudar… | Arquivo |
|---|---|
| Itens do menu | `resources/views/layouts/main.php` |
| Tipos de problema / tipos de equipamento | `config/listas.php` |
| Quem pode ver os relatórios | `app/Controllers/RelatorioController.php` |
| Formulário de encerramento | `resources/views/chamados/fechar.php` e `ChamadoController::fechar` |
| Regras de login e cadastro | `app/Services/AuthService.php` |

---

## 11. Testes

Os scripts ficam em `tests/manual/` e são executados no terminal, com o `.env` apontando para um banco **de teste** (nunca o de produção):

```bash
php tests/manual/auth_test.php
```

---

## 12. Problemas comuns

| Sintoma | Causa provável e solução |
|---|---|
| `composer install` reclama do `composer.json` | O arquivo tinha marcas de conflito do Git (`<<<<<<<`). Já corrigido nesta versão. |
| Erro de coluna desconhecida (`status_aprovacao`, `numero`) | A migração da seção 6 ainda não foi rodada. |
| Mensagem pública não aparece para o solicitante | Confira se a coluna `solucao_publica` existe em `relatorios` e se o chamado está **fechado**. |
| Câmera não abre no celular | Use o botão **Câmera** na tela de novo chamado. Em alguns navegadores, a câmera só funciona em `https://`. |
| Cadastro novo não consegue usar o sistema | É o esperado: precisa de aprovação do administrador em *Usuários*. |
| Esqueci a senha do administrador | Gere um novo hash (seção 5.3, passo 2) e atualize o campo `senha_hash` do usuário no banco. |
| Página sem estilo ou rota 404 numa subpasta | Defina `APP_BASE_PATH` (ex.: `/chamados`) no `.env`. |

---

## Licença

Uso interno. Defina aqui a licença do projeto, se for publicá-lo.
