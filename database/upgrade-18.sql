-- Bloco 18: avaliacoes de clientes autenticados e depoimentos moderados.
CREATE TABLE IF NOT EXISTS client_testimonials (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 client_id BIGINT UNSIGNED NOT NULL UNIQUE,
 public_name VARCHAR(120) NOT NULL,
 public_company VARCHAR(160) NOT NULL DEFAULT '',
 rating TINYINT UNSIGNED NULL,
 testimonial VARCHAR(800) NOT NULL,
 status ENUM('pending','published','hidden','withdrawn') NOT NULL DEFAULT 'pending',
 sort_order INT UNSIGNED NOT NULL DEFAULT 100,
 consented_at DATETIME NULL,
 moderated_by BIGINT UNSIGNED NULL,
 moderated_at DATETIME NULL,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_ct_public(status,sort_order,moderated_at),
 CONSTRAINT fk_ct_client FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE RESTRICT,
 CONSTRAINT fk_ct_moderator FOREIGN KEY(moderated_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT chk_ct_rating CHECK (rating IS NULL OR rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
