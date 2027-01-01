-- Bloco 17.1 - Contas a pagar, independente do contas a receber.
CREATE TABLE IF NOT EXISTS finance_expense_plans (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 request_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 description VARCHAR(160) NOT NULL,
 supplier VARCHAR(160) NOT NULL,
 category VARCHAR(32) NOT NULL,
 total_cents BIGINT UNSIGNED NOT NULL,
 issued_date DATE NOT NULL,
 first_due DATE NOT NULL,
 installments INT UNSIGNED NOT NULL,
 notes TEXT NOT NULL,
 created_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_fep_category(category,issued_date),
 CONSTRAINT fk_fep_creator FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS finance_payables (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 plan_id BIGINT UNSIGNED NOT NULL,
 sequence_no INT UNSIGNED NOT NULL,
 amount_cents BIGINT UNSIGNED NOT NULL,
 due_date DATE NOT NULL,
 cancelled TINYINT(1) NOT NULL DEFAULT 0,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_fpayable_sequence(plan_id,sequence_no),
 KEY idx_fpayable_due(cancelled,due_date),
 CONSTRAINT fk_fpayable_plan FOREIGN KEY(plan_id) REFERENCES finance_expense_plans(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS finance_expense_payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 payable_id BIGINT UNSIGNED NOT NULL,
 amount_cents BIGINT UNSIGNED NOT NULL,
 paid_date DATE NOT NULL,
 method ENUM('pix','transfer','boleto','card','cash','other') NOT NULL,
 reference VARCHAR(160) NOT NULL DEFAULT '',
 recorded_by BIGINT UNSIGNED NULL,
 recorded_name VARCHAR(120) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 reversed_at DATETIME NULL,
 reversed_by BIGINT UNSIGNED NULL,
 reversal_reason VARCHAR(500) NOT NULL DEFAULT '',
 KEY idx_fex_payment_bill(payable_id,reversed_at),
 KEY idx_fex_payment_date(paid_date,reversed_at),
 CONSTRAINT fk_fex_payment_bill FOREIGN KEY(payable_id) REFERENCES finance_payables(id) ON DELETE RESTRICT,
 CONSTRAINT fk_fex_payment_actor FOREIGN KEY(recorded_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_fex_payment_reverse FOREIGN KEY(reversed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS finance_expense_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 plan_id BIGINT UNSIGNED NOT NULL,
 payable_id BIGINT UNSIGNED NULL,
 actor_id BIGINT UNSIGNED NULL,
 actor_name VARCHAR(120) NOT NULL,
 description TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_fex_history_plan(plan_id,id),
 KEY idx_fex_history_bill(payable_id,id),
 CONSTRAINT fk_fex_history_plan FOREIGN KEY(plan_id) REFERENCES finance_expense_plans(id) ON DELETE RESTRICT,
 CONSTRAINT fk_fex_history_bill FOREIGN KEY(payable_id) REFERENCES finance_payables(id) ON DELETE RESTRICT,
 CONSTRAINT fk_fex_history_actor FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
