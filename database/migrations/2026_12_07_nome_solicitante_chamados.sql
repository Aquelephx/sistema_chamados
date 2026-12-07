ALTER TABLE chamados
    ADD COLUMN nome_solicitante VARCHAR(150) DEFAULT NULL AFTER secretaria_id;
