-- =====================================================================
-- MIGRAÇÃO 02/12/2026 — aprovação de usuários + numeração das secretarias
-- Rode UMA vez em bancos já instalados:  mysql -u USUARIO -p sistema_chamados < este_arquivo.sql
-- (Bancos novos já recebem tudo via database/install.sql.)
-- =====================================================================
USE sistema_chamados;

-- 1) Aprovação de usuários.
--    Quem já existe fica 'aprovado' (DEFAULT) e continua entrando normalmente.
--    Novos cadastros pelo formulário público são gravados como 'pendente' pelo sistema.
ALTER TABLE usuarios
    ADD COLUMN status_aprovacao ENUM('pendente','aprovado','rejeitado') NOT NULL DEFAULT 'aprovado' AFTER ativo,
    ADD COLUMN aprovado_em  DATETIME     DEFAULT NULL AFTER status_aprovacao,
    ADD COLUMN aprovado_por INT UNSIGNED DEFAULT NULL AFTER aprovado_em,
    ADD KEY idx_usuarios_aprovacao (status_aprovacao),
    ADD CONSTRAINT fk_usuarios_aprovado_por FOREIGN KEY (aprovado_por)
        REFERENCES usuarios (id) ON DELETE SET NULL ON UPDATE CASCADE;

-- 2) Numeração própria das secretarias (1, 2, 3...), independente do id interno.
ALTER TABLE secretarias ADD COLUMN numero INT UNSIGNED DEFAULT NULL AFTER id;

SET @n := 0;
UPDATE secretarias SET numero = (@n := @n + 1) ORDER BY id;

ALTER TABLE secretarias
    MODIFY COLUMN numero INT UNSIGNED NOT NULL,
    ADD UNIQUE KEY uq_secretarias_numero (numero);
