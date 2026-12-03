-- =====================================================================
-- INSTALAÇÃO DO BANCO - SISATI (CGTI / SEAD)
-- =====================================================================
-- Use este script para criar o banco DO ZERO (servidor novo).
--
-- É seguro rodar mais de uma vez: ele usa CREATE TABLE IF NOT EXISTS e
-- INSERT IGNORE, então NÃO apaga nem sobrescreve dados existentes.
-- (A versão antiga usava DROP TABLE, que apagaria tudo se rodasse em produção.)
--
-- Como usar:
--   1) Se o nome do banco for outro, troque "sistema_chamados" abaixo
--      (e use o mesmo nome em DB_DATABASE no .env).
--   2) mysql -u SEU_USUARIO -p < database/install.sql
--      (ou cole no phpMyAdmin, aba "SQL").
--   3) Troque a senha do administrador (veja o final do arquivo).
-- =====================================================================

CREATE DATABASE IF NOT EXISTS sistema_chamados
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sistema_chamados;

-- As tabelas são criadas na ordem das dependências: quem é referenciado
-- (secretarias, usuarios...) vem antes de quem referencia (chamados...).

-- ---------------------------------------------------------------------
-- secretarias
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS secretarias (
    id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    -- numero: sequência própria (1, 2, 3...), independente do id interno; é o que aparece nas URLs
    numero INT UNSIGNED NOT NULL,
    nome   VARCHAR(150) NOT NULL,
    ativo  TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_secretarias_numero (numero),
    UNIQUE KEY uq_secretarias_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- localizacoes (setores/locais; cada um pertence a uma secretaria)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS localizacoes (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    secretaria_id INT UNSIGNED DEFAULT NULL,
    nome          VARCHAR(150) NOT NULL,
    ativo         TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_localizacoes_secretaria_nome (secretaria_id, nome),
    CONSTRAINT fk_localizacoes_secretaria FOREIGN KEY (secretaria_id)
        REFERENCES secretarias (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- usuarios
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome           VARCHAR(150) NOT NULL,
    email          VARCHAR(150) NOT NULL,
    secretaria_id  INT UNSIGNED DEFAULT NULL,
    localizacao_id INT UNSIGNED DEFAULT NULL,
    senha_hash     VARCHAR(255) NOT NULL,
    perfil         ENUM('solicitante','tecnico','admin','painel') NOT NULL DEFAULT 'solicitante',
    trocar_senha   TINYINT(1)   NOT NULL DEFAULT 0,
    pediu_senha_em DATETIME     DEFAULT NULL,
    ativo          TINYINT(1)   NOT NULL DEFAULT 1,
    -- cadastros pelo formulário entram 'pendente'; só 'aprovado' consegue entrar
    status_aprovacao ENUM('pendente','aprovado','rejeitado') NOT NULL DEFAULT 'aprovado',
    aprovado_em    DATETIME     DEFAULT NULL,
    aprovado_por   INT UNSIGNED DEFAULT NULL,
    criado_em      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    foto           VARCHAR(255) DEFAULT NULL,
    bio            VARCHAR(500) DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_email (email),
    KEY idx_usuarios_perfil_ativo (perfil, ativo),
    KEY idx_usuarios_aprovacao (status_aprovacao),
    CONSTRAINT fk_usuarios_aprovado_por FOREIGN KEY (aprovado_por)
        REFERENCES usuarios (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_usuarios_secretaria FOREIGN KEY (secretaria_id)
        REFERENCES secretarias (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_usuarios_localizacao FOREIGN KEY (localizacao_id)
        REFERENCES localizacoes (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- sla_prazos (prazo em horas para cada prioridade)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sla_prazos (
    prioridade  ENUM('baixa','media','alta','urgente') NOT NULL,
    prazo_horas INT UNSIGNED NOT NULL,
    PRIMARY KEY (prioridade)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- chamados
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS chamados (
    id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo                VARCHAR(150) NOT NULL,
    descricao             MEDIUMTEXT   NOT NULL,
    prioridade            ENUM('baixa','media','alta','urgente') NOT NULL DEFAULT 'media',
    categoria             VARCHAR(100) DEFAULT NULL,
    -- "aguardando" = chamado pausado (o SLA para de contar)
    status                ENUM('aberto','em_andamento','aguardando','resolvido','fechado') NOT NULL DEFAULT 'aberto',
    solicitante_id        INT UNSIGNED NOT NULL,
    responsavel_id        INT UNSIGNED DEFAULT NULL,
    localizacao_id        INT UNSIGNED DEFAULT NULL,
    secretaria_id         INT UNSIGNED DEFAULT NULL,
    criado_em             DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    assumido_em           DATETIME     DEFAULT NULL,
    fechado_em            DATETIME     DEFAULT NULL,
    avaliacao             TINYINT UNSIGNED DEFAULT NULL,   -- nota de 1 a 5 dada pelo solicitante
    comentario_avaliacao  TEXT         DEFAULT NULL,
    sla_pausado_em        DATETIME     DEFAULT NULL,
    tempo_pausado_minutos INT UNSIGNED NOT NULL DEFAULT 0,
    motivo_pausa          TEXT         DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_chamados_status_criado (status, criado_em),
    KEY idx_chamados_solicitante (solicitante_id),
    KEY idx_chamados_responsavel (responsavel_id),
    KEY idx_chamados_localizacao (localizacao_id),
    KEY idx_chamados_secretaria (secretaria_id),
    CONSTRAINT fk_chamados_solicitante FOREIGN KEY (solicitante_id)
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_chamados_responsavel FOREIGN KEY (responsavel_id)
        REFERENCES usuarios (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_chamados_localizacao FOREIGN KEY (localizacao_id)
        REFERENCES localizacoes (id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_chamados_secretaria FOREIGN KEY (secretaria_id)
        REFERENCES secretarias (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- chamado_responsaveis (um chamado pode ter vários técnicos responsáveis)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS chamado_responsaveis (
    chamado_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (chamado_id, usuario_id),
    KEY idx_cr_usuario (usuario_id),
    CONSTRAINT fk_cr_chamado FOREIGN KEY (chamado_id)
        REFERENCES chamados (id) ON DELETE CASCADE,
    CONSTRAINT fk_cr_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- comentarios
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS comentarios (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    chamado_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NOT NULL,
    texto      TEXT         NOT NULL,
    criado_em  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_comentarios_chamado (chamado_id),
    CONSTRAINT fk_comentarios_chamado FOREIGN KEY (chamado_id)
        REFERENCES chamados (id) ON DELETE CASCADE,
    CONSTRAINT fk_comentarios_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- historico (linha do tempo do chamado)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS historico (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    chamado_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED DEFAULT NULL,
    texto      TEXT         NOT NULL,
    criado_em  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_historico_chamado (chamado_id),
    CONSTRAINT fk_historico_chamado FOREIGN KEY (chamado_id)
        REFERENCES chamados (id) ON DELETE CASCADE,
    CONSTRAINT fk_historico_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- anexos (imagens guardadas dentro do banco)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS anexos (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    chamado_id    INT UNSIGNED NOT NULL,
    usuario_id    INT UNSIGNED NOT NULL,
    nome_original VARCHAR(255) NOT NULL,
    mime          VARCHAR(100) NOT NULL,
    tamanho       INT UNSIGNED NOT NULL,
    conteudo      MEDIUMBLOB   NOT NULL,
    criado_em     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_anexos_chamado (chamado_id),
    CONSTRAINT fk_anexos_chamado FOREIGN KEY (chamado_id)
        REFERENCES chamados (id) ON DELETE CASCADE,
    CONSTRAINT fk_anexos_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- relatorios (relatório técnico preenchido ao fechar o chamado)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS relatorios (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    chamado_id      INT UNSIGNED NOT NULL,
    usuario_id      INT UNSIGNED NOT NULL,
    localizacao_id  INT UNSIGNED DEFAULT NULL,
    tipo            VARCHAR(100) NOT NULL,
    equipamento     VARCHAR(100) DEFAULT NULL,
    tempo_min       INT UNSIGNED NOT NULL DEFAULT 0,
    solucao         TEXT         NOT NULL,   -- nota interna (só a TI vê)
    solucao_publica TEXT         DEFAULT NULL, -- mensagem para o solicitante (ainda não gravada pelo código)
    criado_em       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   DATETIME     DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_relatorios_chamado (chamado_id),
    KEY idx_relatorios_tipo (tipo),
    CONSTRAINT fk_relatorios_chamado FOREIGN KEY (chamado_id)
        REFERENCES chamados (id) ON DELETE CASCADE,
    CONSTRAINT fk_relatorios_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE RESTRICT,
    CONSTRAINT fk_relatorios_local FOREIGN KEY (localizacao_id)
        REFERENCES localizacoes (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- equipamentos (lista usada no relatório de fechamento)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS equipamentos (
    id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome  VARCHAR(100) NOT NULL,
    ativo TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_equipamentos_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- sessoes_lembradas ("lembrar de mim": guarda só o hash do validador)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sessoes_lembradas (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id     INT UNSIGNED NOT NULL,
    seletor        CHAR(32)     NOT NULL,
    validador_hash CHAR(64)     NOT NULL,
    expira_em      DATETIME     NOT NULL,
    criado_em      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sessoes_seletor (seletor),
    KEY idx_sessoes_usuario (usuario_id),
    CONSTRAINT fk_sessoes_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- tentativas_login (bloqueio por tentativas; o cadastro usa o marcador '__cadastro__')
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tentativas_login (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email     VARCHAR(150) NOT NULL,
    ip        VARCHAR(45)  DEFAULT NULL,
    sucesso   TINYINT(1)   NOT NULL DEFAULT 0,
    criado_em DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_tentativas_email_criado (email, criado_em),
    KEY idx_tentativas_ip_criado (ip, criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DADOS INICIAIS
-- =====================================================================
INSERT IGNORE INTO sla_prazos (prioridade, prazo_horas) VALUES
    ('baixa', 24), ('media', 12), ('alta', 8), ('urgente', 4);

INSERT IGNORE INTO secretarias (numero, nome) VALUES (1, 'SEAD');

INSERT IGNORE INTO localizacoes (secretaria_id, nome)
    SELECT id, 'CPD' FROM secretarias WHERE nome = 'SEAD'
    UNION ALL SELECT id, 'Recepção' FROM secretarias WHERE nome = 'SEAD'
    UNION ALL SELECT id, 'Arquivo'  FROM secretarias WHERE nome = 'SEAD'
    UNION ALL SELECT id, 'Protocolo' FROM secretarias WHERE nome = 'SEAD';

INSERT IGNORE INTO equipamentos (nome) VALUES
    ('Nenhum'), ('Computador'), ('Notebook'), ('Impressora'),
    ('Monitor'), ('Roteador/Switch'), ('Telefone'), ('Outro');

-- ---------------------------------------------------------------------
-- ADMINISTRADOR INICIAL
-- ---------------------------------------------------------------------
-- O hash abaixo é um PLACEHOLDER: com ele ninguém consegue entrar.
-- Gere um hash real (no PC, com PHP instalado):
--
--     php -r "echo password_hash('SuaSenhaForte123', PASSWORD_DEFAULT);"
--
-- e troque SUBSTITUA_PELO_HASH_GERADO pelo texto que aparecer ($2y$10$...).
-- Se o hash tiver "$", mantenha as aspas simples como estão.
-- trocar_senha = 1 obriga a pessoa a criar uma senha nova no primeiro login.
INSERT IGNORE INTO usuarios (nome, email, senha_hash, perfil, trocar_senha, ativo) VALUES
    ('Administrador', 'admin@sead.gov.br', 'SUBSTITUA_PELO_HASH_GERADO', 'admin', 1, 1);
