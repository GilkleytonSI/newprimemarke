-- Bloco 16: Central de solicitações. Sem alteração de registros anteriores.
CREATE TABLE IF NOT EXISTS support_tickets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 client_id BIGINT UNSIGNED NOT NULL,
 project_id BIGINT UNSIGNED NULL,
 subject VARCHAR(160) NOT NULL,
 category ENUM('support','materials','adjustment','question','other') NOT NULL,
 priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
 status ENUM('open','in_progress','waiting_client','waiting_team','resolved','closed') NOT NULL DEFAULT 'open',
 assigned_to BIGINT UNSIGNED NULL,
 due_date DATE NULL,
 opened_side ENUM('client','staff') NOT NULL,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 client_read_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
 staff_read_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_st_client_status(client_id,status,updated_at),
 KEY idx_st_project(project_id),
 KEY idx_st_status_due(status,due_date),
 CONSTRAINT fk_st_client FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE RESTRICT,
 CONSTRAINT fk_st_project FOREIGN KEY(project_id) REFERENCES work_projects(id) ON DELETE RESTRICT,
 CONSTRAINT fk_st_assigned FOREIGN KEY(assigned_to) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS support_messages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 ticket_id BIGINT UNSIGNED NOT NULL,
 side ENUM('client','staff') NOT NULL,
 kind ENUM('message','event','internal') NOT NULL DEFAULT 'message',
 author_user_id BIGINT UNSIGNED NULL,
 author_name VARCHAR(120) NOT NULL,
 body TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_sm_ticket(ticket_id,id),
 KEY idx_sm_unread(ticket_id,side,id),
 CONSTRAINT fk_sm_ticket FOREIGN KEY(ticket_id) REFERENCES support_tickets(id) ON DELETE RESTRICT,
 CONSTRAINT fk_sm_author FOREIGN KEY(author_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS support_attachments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 message_id BIGINT UNSIGNED NOT NULL UNIQUE,
 original_name VARCHAR(180) NOT NULL,
 storage_name CHAR(68) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 mime VARCHAR(100) NOT NULL,
 size_bytes INT UNSIGNED NOT NULL,
 sha256 CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_sa_message FOREIGN KEY(message_id) REFERENCES support_messages(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
