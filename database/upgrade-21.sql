-- Bloco 21 - Servicos recorrentes e renovacoes. Use o banco do Bloco 20.
-- Preserva os tipos fixed/monthly e acrescenta service para cobranças avulsas de renovação.
ALTER TABLE finance_plans MODIFY kind ENUM('fixed','monthly','service') NOT NULL;

CREATE TABLE IF NOT EXISTS recurring_services (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 request_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 client_id BIGINT UNSIGNED NOT NULL,
 contract_id BIGINT UNSIGNED NULL,
 owner_id BIGINT UNSIGNED NULL,
 title VARCHAR(160) NOT NULL,
 kind ENUM('hosting','domain','maintenance','support','license','links','other') NOT NULL,
 resource_label VARCHAR(200) NOT NULL DEFAULT '',
 supplier VARCHAR(160) NOT NULL DEFAULT '',
 cycle_months TINYINT UNSIGNED NOT NULL,
 anchor_day TINYINT UNSIGNED NOT NULL,
 start_date DATE NOT NULL,
 next_due DATE NOT NULL,
 charge_cents BIGINT UNSIGNED NOT NULL,
 cost_cents BIGINT UNSIGNED NOT NULL DEFAULT 0,
 status ENUM('active','paused','cancelled') NOT NULL DEFAULT 'active',
 portal_visible TINYINT(1) NOT NULL DEFAULT 0,
 public_note TEXT NOT NULL,
 internal_notes TEXT NOT NULL,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 created_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY idx_rs_due(status,next_due),
 KEY idx_rs_client(client_id,portal_visible,status),
 KEY idx_rs_contract(contract_id),
 CONSTRAINT fk_rs_client FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE RESTRICT,
 CONSTRAINT fk_rs_contract FOREIGN KEY(contract_id) REFERENCES contracts(id) ON DELETE RESTRICT,
 CONSTRAINT fk_rs_owner FOREIGN KEY(owner_id) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_rs_creator FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_renewals (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 service_id BIGINT UNSIGNED NOT NULL,
 cycle_due DATE NOT NULL,
 renewed_on DATE NOT NULL,
 next_due DATE NOT NULL,
 cycle_months TINYINT UNSIGNED NOT NULL,
 charge_cents BIGINT UNSIGNED NOT NULL,
 cost_cents BIGINT UNSIGNED NOT NULL,
 charge_mode ENUM('none','generate','link') NOT NULL,
 expense_mode ENUM('none','generate','link') NOT NULL,
 receivable_id BIGINT UNSIGNED NULL UNIQUE,
 payable_id BIGINT UNSIGNED NULL UNIQUE,
 actor_id BIGINT UNSIGNED NULL,
 actor_name VARCHAR(120) NOT NULL,
 note VARCHAR(500) NOT NULL DEFAULT '',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_sr_cycle(service_id,cycle_due),
 CONSTRAINT fk_sr_service FOREIGN KEY(service_id) REFERENCES recurring_services(id) ON DELETE RESTRICT,
 CONSTRAINT fk_sr_receivable FOREIGN KEY(receivable_id) REFERENCES finance_receivables(id) ON DELETE RESTRICT,
 CONSTRAINT fk_sr_payable FOREIGN KEY(payable_id) REFERENCES finance_payables(id) ON DELETE RESTRICT,
 CONSTRAINT fk_sr_actor FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_history (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 service_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NULL,
 actor_name VARCHAR(120) NOT NULL,
 description VARCHAR(1000) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_sh_service(service_id,id),
 CONSTRAINT fk_sh_service FOREIGN KEY(service_id) REFERENCES recurring_services(id) ON DELETE RESTRICT,
 CONSTRAINT fk_sh_actor FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_migrations (version)
SELECT '21' FROM DUAL
WHERE (SELECT COUNT(*) FROM schema_migrations
       WHERE version IN ('09','10','11','12','13','14','15','16','17','17.1','18','19','20'))=13
ON DUPLICATE KEY UPDATE version=VALUES(version);
