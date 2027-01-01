-- PrimeMarke CMS: MySQL 5.7+/8.x or MariaDB 10.4+
-- Select/create the database before importing. The CLI migration also installs this schema.
-- After legacy migration, run scripts/upgrade-09.php, scripts/upgrade-10.php and scripts/upgrade-11.php.
CREATE TABLE IF NOT EXISTS app_state (
    id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    legacy_migrated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO app_state (id) VALUES (1);

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(254) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('superadmin','admin','editor') NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    session_version INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role_active (role, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS articles (
    id VARCHAR(60) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    slug VARCHAR(120) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    title VARCHAR(180) NOT NULL,
    summary VARCHAR(600) NOT NULL,
    content MEDIUMTEXT NOT NULL,
    category VARCHAR(40) NOT NULL,
    author VARCHAR(100) NOT NULL,
    date DATE NOT NULL,
    image VARCHAR(2048) NOT NULL DEFAULT '',
    published TINYINT(1) NOT NULL DEFAULT 0,
    featured TINYINT(1) NOT NULL DEFAULT 0,
    minutes INT UNSIGNED NOT NULL DEFAULT 1,
    created_at VARCHAR(35) NOT NULL,
    updated_at VARCHAR(35) NOT NULL,
    UNIQUE KEY uq_articles_slug (slug),
    KEY idx_articles_public (published, date),
    KEY idx_articles_category (category, date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS projects (
    id VARCHAR(60) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    title VARCHAR(120) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(40) NOT NULL,
    type VARCHAR(100) NOT NULL,
    image VARCHAR(2048) NOT NULL DEFAULT '',
    technologies JSON NOT NULL,
    link VARCHAR(2048) NOT NULL DEFAULT '',
    published TINYINT(1) NOT NULL DEFAULT 0,
    sort_order INT UNSIGNED NOT NULL DEFAULT 999,
    KEY idx_projects_public (published, sort_order),
    KEY idx_projects_category (category, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
