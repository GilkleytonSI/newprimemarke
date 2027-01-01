-- Bloco 12. Esquema aditivo, preserva todos os leads e registros anteriores.
CREATE TABLE IF NOT EXISTS proposals (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 lead_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(160) NOT NULL,
 valid_until DATE NOT NULL,
 delivery VARCHAR(240) NOT NULL DEFAULT '',
 payment_terms TEXT NOT NULL,
 terms TEXT NOT NULL,
 subtotal_cents BIGINT UNSIGNED NOT NULL,
 discount_type ENUM('none','fixed','percent') NOT NULL DEFAULT 'none',
 discount_value BIGINT UNSIGNED NOT NULL DEFAULT 0,
 discount_cents BIGINT UNSIGNED NOT NULL DEFAULT 0,
 total_cents BIGINT UNSIGNED NOT NULL,
 snapshot JSON NOT NULL,
 status ENUM('draft','sent','accepted','rejected','cancelled') NOT NULL DEFAULT 'draft',
 token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 created_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 sent_at DATETIME NULL,
 responded_at DATETIME NULL,
 response_name VARCHAR(120) NOT NULL DEFAULT '',
 response_note TEXT NOT NULL,
 KEY idx_proposal_lead (lead_id,status),
 KEY idx_proposal_status (status,valid_until),
 CONSTRAINT fk_proposal_lead FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE RESTRICT,
 CONSTRAINT fk_proposal_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS proposal_items (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 proposal_id BIGINT UNSIGNED NOT NULL,
 position INT UNSIGNED NOT NULL,
 title VARCHAR(120) NOT NULL,
 description TEXT NOT NULL,
 quantity INT UNSIGNED NOT NULL,
 unit_cents BIGINT UNSIGNED NOT NULL,
 total_cents BIGINT UNSIGNED NOT NULL,
 KEY idx_proposal_items (proposal_id,position),
 CONSTRAINT fk_proposal_item FOREIGN KEY (proposal_id) REFERENCES proposals(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS proposal_history (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 proposal_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NULL,
 actor_name VARCHAR(120) NOT NULL,
 event_type ENUM('created','edited','sent','link_rotated','accepted','rejected','cancelled') NOT NULL,
 description TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_proposal_history (proposal_id,id),
 CONSTRAINT fk_proposal_history FOREIGN KEY (proposal_id) REFERENCES proposals(id) ON DELETE CASCADE,
 CONSTRAINT fk_proposal_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
