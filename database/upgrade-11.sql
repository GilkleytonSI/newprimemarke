-- Bloco 11. Esquema aditivo, sem alteração dos registros anteriores.
CREATE TABLE IF NOT EXISTS leads (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(254) NOT NULL DEFAULT '',
    phone VARCHAR(35) NOT NULL DEFAULT '',
    company VARCHAR(160) NOT NULL DEFAULT '',
    service VARCHAR(100) NOT NULL DEFAULT '',
    message TEXT NOT NULL,
    source ENUM('website','whatsapp','instagram','facebook','phone','referral','other') NOT NULL,
    status ENUM('new','contacting','waiting','quoted','won','lost') NOT NULL DEFAULT 'new',
    priority ENUM('low','normal','high') NOT NULL DEFAULT 'normal',
    assigned_to BIGINT UNSIGNED NULL,
    follow_up DATE NULL,
    notification ENUM('pending','accepted','unconfigured','failed','not_applicable') NOT NULL DEFAULT 'not_applicable',
    submission_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_leads_status_created (status,created_at),
    KEY idx_leads_follow_up (follow_up,status),
    KEY idx_leads_assigned (assigned_to,status),
    KEY idx_leads_hash (submission_hash,created_at),
    CONSTRAINT fk_leads_assigned FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lead_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    lead_id BIGINT UNSIGNED NOT NULL,
    actor_id BIGINT UNSIGNED NULL,
    actor_name VARCHAR(120) NOT NULL,
    event_type ENUM('created','status','assignment','follow_up','priority','details','note','contact','proposal') NOT NULL,
    description TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_lead_history (lead_id,id),
    CONSTRAINT fk_history_lead FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE,
    CONSTRAINT fk_history_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
