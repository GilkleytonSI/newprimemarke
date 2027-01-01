-- Bloco 15: portal privado. Não publica automaticamente projetos ou arquivos anteriores.
CREATE TABLE IF NOT EXISTS portal_accounts (
 client_id BIGINT UNSIGNED PRIMARY KEY,
 email VARCHAR(254) NULL UNIQUE,
 password_hash VARCHAR(255) NULL,
 enabled TINYINT(1) NOT NULL DEFAULT 0,
 session_version INT UNSIGNED NOT NULL DEFAULT 1,
 invite_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
 invite_expires_at DATETIME NULL,
 last_login_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_pa_client FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS portal_projects (
 project_id BIGINT UNSIGNED PRIMARY KEY,
 visible TINYINT(1) NOT NULL DEFAULT 0,
 public_note TEXT NOT NULL,
 updated_by BIGINT UNSIGNED NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_pp_project FOREIGN KEY(project_id) REFERENCES work_projects(id) ON DELETE RESTRICT,
 CONSTRAINT fk_pp_user FOREIGN KEY(updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS portal_shares (
 version_id BIGINT UNSIGNED PRIMARY KEY,
 visible TINYINT(1) NOT NULL DEFAULT 1,
 status ENUM('review','approved','changes','final') NOT NULL,
 public_note TEXT NOT NULL,
 released_by BIGINT UNSIGNED NULL,
 released_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 decision_at DATETIME NULL,
 decision_note TEXT NOT NULL,
 decision_client_id BIGINT UNSIGNED NULL,
 decision_name VARCHAR(120) NULL,
 KEY idx_ps_visible(visible,status),
 CONSTRAINT fk_ps_version FOREIGN KEY(version_id) REFERENCES work_delivery_versions(id) ON DELETE RESTRICT,
 CONSTRAINT fk_ps_user FOREIGN KEY(released_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_ps_client FOREIGN KEY(decision_client_id) REFERENCES clients(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS portal_login_limits (
 scope_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
 expires_at DATETIME NOT NULL,
 KEY idx_pll_expiry(expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
