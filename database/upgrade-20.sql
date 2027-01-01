-- Bloco 20 - Agenda comercial e operacional. Importar no banco do Bloco 19.
-- Nao remove dados, nao altera tabelas anteriores.
CREATE TABLE IF NOT EXISTS agenda_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(160) NOT NULL,
 kind ENUM('meeting','presentation','followup','delivery','task','internal','other') NOT NULL,
 priority ENUM('low','normal','high') NOT NULL DEFAULT 'normal',
 status ENUM('scheduled','confirmed','completed','cancelled') NOT NULL DEFAULT 'scheduled',
 starts_at DATETIME NOT NULL,
 ends_at DATETIME NOT NULL,
 assigned_to BIGINT UNSIGNED NULL,
 relation_type ENUM('none','lead','client','proposal','contract','project','support') NOT NULL DEFAULT 'none',
 relation_id BIGINT UNSIGNED NULL,
 client_id BIGINT UNSIGNED NULL,
 location VARCHAR(200) NOT NULL DEFAULT '',
 meeting_url VARCHAR(500) NOT NULL DEFAULT '',
 internal_notes TEXT NOT NULL,
 portal_visible TINYINT(1) NOT NULL DEFAULT 0,
 public_title VARCHAR(160) NOT NULL DEFAULT '',
 public_note TEXT NOT NULL,
 reminder_days TINYINT UNSIGNED NOT NULL DEFAULT 1,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 created_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY idx_agenda_start(starts_at,status),
 KEY idx_agenda_end(ends_at),
 KEY idx_agenda_client(client_id,portal_visible,starts_at),
 KEY idx_agenda_owner(assigned_to,starts_at),
 CONSTRAINT fk_agenda_owner FOREIGN KEY(assigned_to) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_agenda_creator FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_agenda_client FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS agenda_history (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 event_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NULL,
 actor_name VARCHAR(160) NOT NULL,
 description VARCHAR(500) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_agenda_history(event_id,id),
 CONSTRAINT fk_agenda_history_event FOREIGN KEY(event_id) REFERENCES agenda_events(id) ON DELETE RESTRICT,
 CONSTRAINT fk_agenda_history_actor FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_migrations (version)
SELECT '20' FROM DUAL
WHERE (SELECT COUNT(*) FROM schema_migrations
       WHERE version IN ('09','10','11','12','13','14','15','16','17','17.1','18','19'))=12
ON DUPLICATE KEY UPDATE version=VALUES(version);
