-- Bloco 14: gestão operacional, separada do portfólio público.
CREATE TABLE IF NOT EXISTS work_projects (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 contract_id BIGINT UNSIGNED NOT NULL UNIQUE,
 title VARCHAR(160) NOT NULL,
 description TEXT NOT NULL,
 owner_id BIGINT UNSIGNED NULL,
 start_date DATE NOT NULL,
 due_date DATE NULL,
 status ENUM('planned','in_progress','paused','completed','cancelled') NOT NULL DEFAULT 'planned',
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 created_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 closed_at DATETIME NULL,
 KEY idx_wp_status(status,due_date),
 CONSTRAINT fk_wp_contract FOREIGN KEY(contract_id) REFERENCES contracts(id) ON DELETE RESTRICT,
 CONSTRAINT fk_wp_owner FOREIGN KEY(owner_id) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_wp_creator FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS work_stages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 project_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(120) NOT NULL,
 sort_order INT UNSIGNED NOT NULL DEFAULT 0,
 due_date DATE NULL,
 KEY idx_ws(project_id,sort_order,id),
 CONSTRAINT fk_ws_wp FOREIGN KEY(project_id) REFERENCES work_projects(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS work_tasks (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 stage_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(160) NOT NULL,
 description TEXT NOT NULL,
 owner_id BIGINT UNSIGNED NULL,
 due_date DATE NULL,
 status ENUM('pending','in_progress','done','cancelled') NOT NULL DEFAULT 'pending',
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_wt(stage_id,status),
 CONSTRAINT fk_wt_ws FOREIGN KEY(stage_id) REFERENCES work_stages(id) ON DELETE RESTRICT,
 CONSTRAINT fk_wt_owner FOREIGN KEY(owner_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS work_deliveries (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 project_id BIGINT UNSIGNED NOT NULL,
 stage_id BIGINT UNSIGNED NULL,
 title VARCHAR(160) NOT NULL,
 description TEXT NOT NULL,
 due_date DATE NULL,
 status ENUM('pending','review','changes','approved','cancelled') NOT NULL DEFAULT 'pending',
 KEY idx_wd(project_id,status),
 CONSTRAINT fk_wd_wp FOREIGN KEY(project_id) REFERENCES work_projects(id) ON DELETE RESTRICT,
 CONSTRAINT fk_wd_ws FOREIGN KEY(stage_id) REFERENCES work_stages(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS work_delivery_versions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 delivery_id BIGINT UNSIGNED NOT NULL,
 version_no INT UNSIGNED NOT NULL,
 original_name VARCHAR(180) NOT NULL,
 storage_name CHAR(68) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 mime VARCHAR(100) NOT NULL,
 size_bytes INT UNSIGNED NOT NULL,
 sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 note TEXT NOT NULL,
 actor_id BIGINT UNSIGNED NULL,
 actor_name VARCHAR(120) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_wdv(delivery_id,version_no),
 CONSTRAINT fk_wdv_wd FOREIGN KEY(delivery_id) REFERENCES work_deliveries(id) ON DELETE RESTRICT,
 CONSTRAINT fk_wdv_actor FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS work_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 project_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NULL,
 actor_name VARCHAR(120) NOT NULL,
 description TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_wh(project_id,id),
 CONSTRAINT fk_wh_wp FOREIGN KEY(project_id) REFERENCES work_projects(id) ON DELETE RESTRICT,
 CONSTRAINT fk_wh_actor FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
