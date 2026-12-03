# SISATI — Sistema de Serviços e Atendimento de TI

Sistema web de chamados de TI para órgãos públicos (CGTI/SEAD): abertura, atendimento e acompanhamento de chamados, com prazos de SLA, relatórios e painel de indicadores.

Feito em **PHP 8.2+** puro (MVC próprio, sem framework) e **MySQL/MariaDB**.

## Funcionalidades

- **Chamados**: abertura, comentários, anexos (imagens JPG, PNG e WebP), avaliação do atendimento, fechamento e reabertura.
- **Status**: `aberto`, `em_andamento`, `aguardando`, `resolvido` e `fechado`.
- **Prioridades e SLA**: baixa, média, alta e urgente, cada uma com prazo em horas.
- **Perfis de acesso**: `solicitante`, `tecnico`, `admin` e `painel` (telão de indicadores).
- **Cadastros**: secretarias, locais (setores) e equipamentos.
- **Relatórios**: filtros e exportação para Excel.
- **Painel** com indicadores em tempo real.
- **Usuários**: perfil com foto, troca e redefinição de senha, ativar/desativar contas.

## Segurança

- Senhas com `password_hash` e política de senha mínima.
- Proteção CSRF em todos os formulários.
- Limite de tentativas de login.
- Cadastro de novos usuários só com o código da instituição (`APP_CODIGO_INSTITUICAO`).
- `.htaccess` bloqueia `app/`, `vendor/`, `.env`, `.sql` e demais arquivos sensíveis.

## Requisitos

- PHP **8.2 ou superior** com as extensões `pdo_mysql`, `mbstring`, `xml`, `zip` e `gd`
- MySQL 5.7+ ou MariaDB 10.4+
- [Composer](https://getcomposer.org/) (dispensável se você usar o pacote pronto, com `vendor/` incluído)

## Instalação rápida

```bash
composer install     # baixa as dependências
composer setup       # cria o .env, o banco, as tabelas e o administrador
composer serve       # sobe o servidor em http://localhost:8000
```

O `composer setup` pergunta os dados do banco (o usuário precisa poder criar bancos), o e-mail e a senha do administrador, e gera o `.env` sozinho. Se o `.env` já existir, ele pergunta antes de sobrescrever.

No primeiro login o administrador é obrigado a trocar a senha.

### Instalação sem Composer (pacote pronto)

Se o pacote já veio com a pasta `vendor/`, basta rodar:

- **Windows:** dois cliques em `instalar.bat`
- **Linux/Mac:** `./instalar.sh`

## Instalação manual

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
   O script é seguro para rodar mais de uma vez: usa `CREATE TABLE IF NOT EXISTS` e `INSERT IGNORE`, então não apaga dados existentes.

## Configuração (`.env`)

| Variável | Para que serve |
|---|---|
| `APP_ENV` / `APP_DEBUG` | `local`/`true` em desenvolvimento; `production`/`false` em produção |
| `APP_URL` | Endereço público do sistema |
| `APP_BASE_PATH` | Vazio se o sistema roda na raiz; `/chamados` se roda numa subpasta |
| `APP_CODIGO_INSTITUICAO` | Código exigido no cadastro de novos usuários (use algo longo) |
| `DB_HOST`, `DB_PORT` | Servidor e porta do MySQL |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Banco e credenciais |

## Produção

- Aponte o `DocumentRoot` (Apache) ou `root` (Nginx) para a pasta **`public/`**.
- Use `APP_ENV=production` e `APP_DEBUG=false`.
- Crie um usuário de banco só com acesso a este banco, em vez de usar o `root`.
- Troque o `APP_CODIGO_INSTITUICAO` de tempos em tempos.

## Estrutura

```
app/
  Controllers/   recebem as requisições
  Services/      regras de negócio
  Repositories/  consultas ao banco
  Models/        entidades
  Core/          router, view, sessão, CSRF, autenticação
  Middleware/    controle de acesso
bin/setup.php    instalador automático
bootstrap/       carrega o autoload e o .env
config/          banco e listas fixas
database/        install.sql
public/          único diretório exposto na web (index.php e assets)
resources/views/ telas
routes/          rotas da aplicação
```

## Licença

Uso interno. Defina aqui a licença do projeto, se for publicá-lo.

## Atualização 02/12/2026
Em bancos **já instalados**, rode uma vez `database/migrations/2026_12_02_aprovacao_usuarios_e_numero_secretarias.sql`
(aprovação de usuários + numeração das secretarias). Bancos novos usam `database/install.sql`, que já inclui tudo.
- Novos cadastros ficam **pendentes** até um admin aprovar/rejeitar em *Usuários*.
- Secretarias têm numeração própria (1, 2, 3…); clicar no nome abre `/secretarias/{número}` para gerenciar os locais.
- O perfil `painel` (público) vê `/relatorios` em versão resumida e somente leitura.
