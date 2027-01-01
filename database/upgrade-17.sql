-- Bloco 17: financeiro aditivo, valores em centavos e histórico de recebimentos.
CREATE TABLE IF NOT EXISTS finance_plans (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 contract_id BIGINT UNSIGNED NOT NULL,
 kind ENUM('fixed','monthly') NOT NULL,
 description VARCHAR(160) NOT NULL,
 amount_cents BIGINT UNSIGNED NOT NULL,
 first_due DATE NOT NULL,
 generated_count INT UNSIGNED NOT NULL DEFAULT 0,
 paused TINYINT(1) NOT NULL DEFAULT 0,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 created_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_fp_contract_kind(contract_id,kind),
 CONSTRAINT fk_fp_contract FOREIGN KEY(contract_id) REFERENCES contracts(id) ON DELETE RESTRICT,
 CONSTRAINT fk_fp_actor FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS finance_receivables (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 plan_id BIGINT UNSIGNED NOT NULL,
 sequence_no INT UNSIGNED NOT NULL,
 description VARCHAR(160) NOT NULL,
 amount_cents BIGINT UNSIGNED NOT NULL,
 due_date DATE NOT NULL,
 cancelled TINYINT(1) NOT NULL DEFAULT 0,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_fr_sequence(plan_id,sequence_no),
 KEY idx_fr_due(cancelled,due_date),
 CONSTRAINT fk_fr_plan FOREIGN KEY(plan_id) REFERENCES finance_plans(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS finance_payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 receivable_id BIGINT UNSIGNED NOT NULL,
 amount_cents BIGINT UNSIGNED NOT NULL,
 paid_date DATE NOT NULL,
 method ENUM('pix','transfer','boleto','card','cash','other') NOT NULL,
 reference VARCHAR(160) NOT NULL DEFAULT '',
 snapshot JSON NOT NULL,
 recorded_by BIGINT UNSIGNED NULL,
 recorded_name VARCHAR(120) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 reversed_at DATETIME NULL,
 reversed_by BIGINT UNSIGNED NULL,
 reversal_reason VARCHAR(500) NOT NULL DEFAULT '',
 KEY idx_fpay_receivable(receivable_id,reversed_at),
 KEY idx_fpay_date(paid_date,reversed_at),
 CONSTRAINT fk_fpay_receivable FOREIGN KEY(receivable_id) REFERENCES finance_receivables(id) ON DELETE RESTRICT,
 CONSTRAINT fk_fpay_actor FOREIGN KEY(recorded_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_fpay_reverse FOREIGN KEY(reversed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS finance_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 plan_id BIGINT UNSIGNED NOT NULL,
 receivable_id BIGINT UNSIGNED NULL,
 actor_id BIGINT UNSIGNED NULL,
 actor_name VARCHAR(120) NOT NULL,
 description TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_fh_plan(plan_id,id),
 KEY idx_fh_receivable(receivable_id,id),
 CONSTRAINT fk_fh_plan FOREIGN KEY(plan_id) REFERENCES finance_plans(id) ON DELETE RESTRICT,
 CONSTRAINT fk_fh_receivable FOREIGN KEY(receivable_id) REFERENCES finance_receivables(id) ON DELETE RESTRICT,
 CONSTRAINT fk_fh_actor FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
