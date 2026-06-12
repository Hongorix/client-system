CREATE TABLE IF NOT EXISTS activity_types (
    id TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(40) NOT NULL,
    label VARCHAR(80) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_activity_types_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(80) NOT NULL,
    last_name VARCHAR(80) NOT NULL,
    nickname VARCHAR(120) NOT NULL,
    email VARCHAR(255) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    /* stored normalized values keep search indexes simple */
    first_name_norm VARCHAR(80) GENERATED ALWAYS AS (LOWER(first_name)) STORED,
    last_name_norm VARCHAR(80) GENERATED ALWAYS AS (LOWER(last_name)) STORED,
    nickname_norm VARCHAR(120) GENERATED ALWAYS AS (LOWER(nickname)) STORED,
    PRIMARY KEY (id),
    /* id completes date order when timestamps match */
    KEY idx_customers_created_id (created_at, id),
    /* each search mode gets one matching index */
    KEY idx_customers_name_status_created_id (last_name_norm, first_name_norm, is_active, created_at, id),
    KEY idx_customers_email_status_created_id (email, is_active, created_at, id),
    KEY idx_customers_nickname_status_created_id (nickname_norm, is_active, created_at, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_activities (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id BIGINT UNSIGNED NOT NULL,
    activity_type_id TINYINT UNSIGNED NOT NULL,
    generated_ordinal INT UNSIGNED NULL,
    details TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    /* ordinal makes generated activity batches idempotent */
    UNIQUE KEY uq_customer_activity_generated (customer_id, generated_ordinal),
    KEY idx_customer_activities_customer_created_id (customer_id, created_at, id),
    KEY idx_customer_activities_type_created_id (activity_type_id, created_at, id),
    CONSTRAINT fk_customer_activities_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE CASCADE,
    CONSTRAINT fk_customer_activities_type FOREIGN KEY (activity_type_id) REFERENCES activity_types (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_comments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    activity_id BIGINT UNSIGNED NOT NULL,
    operator_name VARCHAR(120) NOT NULL,
    body TEXT NOT NULL,
    generated_ordinal INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    /* ordinal makes generated comment batches idempotent */
    UNIQUE KEY uq_activity_comment_generated (activity_id, generated_ordinal),
    KEY idx_activity_comments_activity_created_id (activity_id, created_at, id),
    CONSTRAINT fk_activity_comments_activity FOREIGN KEY (activity_id) REFERENCES customer_activities (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* digits expand into large id ranges inside db */
CREATE TABLE IF NOT EXISTS seed_digits (
    n TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (n)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* seed names keep demo data deterministic */
CREATE TABLE IF NOT EXISTS seed_first_names (
    id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_seed_first_names_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS seed_last_names (
    id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_seed_last_names_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS seed_nickname_parts (
    id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    part VARCHAR(80) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_seed_nickname_parts_part (part)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* high water marks let generation resume safely */
CREATE TABLE IF NOT EXISTS generation_state (
    state_key VARCHAR(80) NOT NULL,
    state_value VARCHAR(255) NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (state_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
