-- Bloco 19 - central de notificacoes. DDL aditivo, sem alterar registros existentes.
-- Selecione o banco do Bloco 18 antes de importar. Nao use em banco vazio.
CREATE TABLE IF NOT EXISTS notification_reads (
    audience ENUM('admin','portal') NOT NULL,
    owner_id BIGINT UNSIGNED NOT NULL,
    event_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    read_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (audience,owner_id,event_key),
    KEY idx_nr_read_at (read_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notification_preferences (
    audience ENUM('admin','portal') NOT NULL,
    owner_id BIGINT UNSIGNED NOT NULL,
    module_key VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (audience,owner_id,module_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_migrations (version)
SELECT '19' FROM DUAL
WHERE (SELECT COUNT(*) FROM schema_migrations
       WHERE version IN ('09','10','11','12','13','14','15','16','17','17.1','18'))=11
ON DUPLICATE KEY UPDATE version=VALUES(version);
