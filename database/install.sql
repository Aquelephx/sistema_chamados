CREATE DATABASE IF NOT EXISTS sistema_chamados
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sistema_chamados;

CREATE TABLE IF NOT EXISTS secretarias (
    id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    numero INT UNSIGNED NOT NULL,
    nome   VARCHAR(150) NOT NULL,
    ativo  TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_secretarias_numero (numero),
    UNIQUE KEY uq_secretarias_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS sla_prazos (
    prioridade  ENUM('baixa','media','alta','urgente') NOT NULL,
    prazo_horas INT UNSIGNED NOT NULL,
    PRIMARY KEY (prioridade)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chamados (
    id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    titulo                VARCHAR(150) NOT NULL,
    descricao             MEDIUMTEXT   NOT NULL,
    prioridade            ENUM('baixa','media','alta','urgente') NOT NULL DEFAULT 'media',
    categoria             VARCHAR(100) DEFAULT NULL,
    status                ENUM('aberto','em_andamento','aguardando','resolvido','fechado') NOT NULL DEFAULT 'aberto',
    solicitante_id        INT UNSIGNED NOT NULL,
    responsavel_id        INT UNSIGNED DEFAULT NULL,
    localizacao_id        INT UNSIGNED DEFAULT NULL,
    secretaria_id         INT UNSIGNED DEFAULT NULL,
    nome_solicitante      VARCHAR(150) DEFAULT NULL,
    criado_em             DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    assumido_em           DATETIME     DEFAULT NULL,
    fechado_em            DATETIME     DEFAULT NULL,
    avaliacao             TINYINT UNSIGNED DEFAULT NULL,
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

CREATE TABLE IF NOT EXISTS relatorios (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    chamado_id      INT UNSIGNED NOT NULL,
    usuario_id      INT UNSIGNED NOT NULL,
    localizacao_id  INT UNSIGNED DEFAULT NULL,
    tipo            VARCHAR(100) NOT NULL,
    equipamento     VARCHAR(100) DEFAULT NULL,
    tempo_min       INT UNSIGNED NOT NULL DEFAULT 0,
    solucao         TEXT         NOT NULL,
    solucao_publica TEXT         DEFAULT NULL,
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

CREATE TABLE IF NOT EXISTS equipamentos (
    id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nome  VARCHAR(100) NOT NULL,
    ativo TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_equipamentos_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS redefinicoes_senha (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64)     NOT NULL,
    expira_em  DATETIME     NOT NULL,
    usado_em   DATETIME     DEFAULT NULL,
    ip         VARCHAR(45)  DEFAULT NULL,
    criado_em  DATETIME     NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_redefinicoes_token (token_hash),
    KEY idx_redefinicoes_usuario (usuario_id, criado_em),
    CONSTRAINT fk_redefinicoes_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

INSERT IGNORE INTO usuarios (nome, email, senha_hash, perfil, trocar_senha, ativo) VALUES
    ('Administrador', 'admin@sead.gov.br', 'SUBSTITUA_PELO_HASH_GERADO', 'admin', 1, 1);
