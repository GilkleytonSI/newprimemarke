-- Bloco 23: metas mensais do dashboard. Não modifica dados dos módulos existentes.
CREATE TABLE IF NOT EXISTS strategic_goals (
 month_start DATE NOT NULL PRIMARY KEY,
 leads_goal INT UNSIGNED NOT NULL DEFAULT 0,
 proposals_goal INT UNSIGNED NOT NULL DEFAULT 0,
 receipts_goal_cents BIGINT UNSIGNED NOT NULL DEFAULT 0,
 projects_goal INT UNSIGNED NOT NULL DEFAULT 0,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 updated_by BIGINT UNSIGNED NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 CONSTRAINT fk_strategic_goals_actor FOREIGN KEY(updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_migrations(version)
SELECT '23' FROM DUAL
WHERE (SELECT COUNT(*) FROM schema_migrations
       WHERE version IN ('09','10','11','12','13','14','15','16','17','17.1','18','19','20','21','22'))=15
ON DUPLICATE KEY UPDATE version=VALUES(version);
