-- Bloco 13: tabelas aditivas, sem recadastrar ou alterar os dados existentes.
CREATE TABLE IF NOT EXISTS clients (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 company VARCHAR(160) NOT NULL DEFAULT '',
 email VARCHAR(254) NULL UNIQUE,
 phone VARCHAR(35) NOT NULL DEFAULT '',
 phone_key VARCHAR(15) NOT NULL DEFAULT '',
 document VARCHAR(20) NOT NULL DEFAULT '',
 notes TEXT NOT NULL,
 status ENUM('active','inactive') NOT NULL DEFAULT 'active',
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 created_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_client_phone(phone_key),
 KEY idx_client_status(status,name),
 CONSTRAINT fk_client_creator FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS client_leads (
 client_id BIGINT UNSIGNED NOT NULL,
 lead_id BIGINT UNSIGNED NOT NULL UNIQUE,
 actor_id BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(client_id,lead_id),
 CONSTRAINT fk_cl_client FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE RESTRICT,
 CONSTRAINT fk_cl_lead FOREIGN KEY(lead_id) REFERENCES leads(id) ON DELETE RESTRICT,
 CONSTRAINT fk_cl_actor FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS client_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 client_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NULL,
 actor_name VARCHAR(120) NOT NULL,
 description TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_ch(client_id,id),
 CONSTRAINT fk_ch_client FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE RESTRICT,
 CONSTRAINT fk_ch_actor FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS contracts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 client_id BIGINT UNSIGNED NOT NULL,
 proposal_id BIGINT UNSIGNED NOT NULL UNIQUE,
 title VARCHAR(160) NOT NULL,
 start_date DATE NOT NULL,
 end_date DATE NULL,
 terms TEXT NOT NULL,
 snapshot JSON NOT NULL,
 total_cents BIGINT UNSIGNED NOT NULL,
 status ENUM('draft','active','completed','cancelled') NOT NULL DEFAULT 'draft',
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 created_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 activated_at DATETIME NULL,
 closed_at DATETIME NULL,
 KEY idx_contract_client(client_id,status),
 KEY idx_contract_status(status,end_date),
 CONSTRAINT fk_contract_client FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE RESTRICT,
 CONSTRAINT fk_contract_proposal FOREIGN KEY(proposal_id) REFERENCES proposals(id) ON DELETE RESTRICT,
 CONSTRAINT fk_contract_creator FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS contract_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 contract_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NULL,
 actor_name VARCHAR(120) NOT NULL,
 description TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_cth(contract_id,id),
 CONSTRAINT fk_cth_contract FOREIGN KEY(contract_id) REFERENCES contracts(id) ON DELETE RESTRICT,
 CONSTRAINT fk_cth_actor FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
