-- Bloco 22 - Catálogo comercial. Executar no banco íntegro do Bloco 21.
-- Não altera registros nem colunas das propostas anteriores.
CREATE TABLE IF NOT EXISTS commercial_categories (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL UNIQUE,
 active TINYINT(1) NOT NULL DEFAULT 1,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS commercial_catalog (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 request_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
 category_id BIGINT UNSIGNED NULL,
 kind ENUM('service','package','addon') NOT NULL DEFAULT 'service',
 title VARCHAR(120) NOT NULL,
 description VARCHAR(500) NOT NULL DEFAULT '',
 billing_unit ENUM('project','unit','hour','month','quarter','semester','year') NOT NULL DEFAULT 'project',
 price_cents BIGINT UNSIGNED NOT NULL,
 cost_cents BIGINT UNSIGNED NOT NULL,
 internal_notes TEXT NOT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 created_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY idx_cc_active(active,kind,category_id),
 CONSTRAINT fk_cc_category FOREIGN KEY(category_id) REFERENCES commercial_categories(id) ON DELETE RESTRICT,
 CONSTRAINT fk_cc_actor FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS commercial_catalog_history (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 catalog_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NULL,
 actor_name VARCHAR(120) NOT NULL,
 description VARCHAR(1000) NOT NULL,
 prior_price_cents BIGINT UNSIGNED NULL,
 price_cents BIGINT UNSIGNED NOT NULL,
 prior_cost_cents BIGINT UNSIGNED NULL,
 cost_cents BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_cch_catalog(catalog_id,id),
 CONSTRAINT fk_cch_catalog FOREIGN KEY(catalog_id) REFERENCES commercial_catalog(id) ON DELETE RESTRICT,
 CONSTRAINT fk_cch_actor FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS proposal_catalog_links (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 proposal_item_id BIGINT UNSIGNED NOT NULL UNIQUE,
 catalog_id BIGINT UNSIGNED NOT NULL,
 catalog_revision INT UNSIGNED NOT NULL,
 catalog_title VARCHAR(120) NOT NULL,
 catalog_kind ENUM('service','package','addon') NOT NULL,
 billing_unit ENUM('project','unit','hour','month','quarter','semester','year') NOT NULL,
 reference_price_cents BIGINT UNSIGNED NOT NULL,
 reference_cost_cents BIGINT UNSIGNED NOT NULL,
 KEY idx_pcl_catalog(catalog_id),
 CONSTRAINT fk_pcl_proposal_item FOREIGN KEY(proposal_item_id) REFERENCES proposal_items(id) ON DELETE CASCADE,
 CONSTRAINT fk_pcl_catalog FOREIGN KEY(catalog_id) REFERENCES commercial_catalog(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_migrations (version)
SELECT '22' FROM DUAL
WHERE (SELECT COUNT(*) FROM schema_migrations
       WHERE version IN ('09','10','11','12','13','14','15','16','17','17.1','18','19','20','21'))=14
ON DUPLICATE KEY UPDATE version=VALUES(version);
