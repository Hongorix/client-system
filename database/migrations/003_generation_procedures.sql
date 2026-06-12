DROP PROCEDURE IF EXISTS generate_customers;

CREATE PROCEDURE generate_customers(IN p_target BIGINT UNSIGNED, IN p_batch INT UNSIGNED)
BEGIN
    DECLARE v_current BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_start BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_rows INT UNSIGNED DEFAULT 0;
    DECLARE v_first_count INT UNSIGNED DEFAULT 0;
    DECLARE v_last_count INT UNSIGNED DEFAULT 0;
    DECLARE v_nick_count INT UNSIGNED DEFAULT 0;

    /* cap batch size to protect local db memory */
    SET p_batch = LEAST(GREATEST(p_batch, 1), 1000000);
    /* max id lets generation resume after stop */
    SELECT COALESCE(MAX(id), 0) INTO v_current FROM customers;
    SELECT COUNT(*) INTO v_first_count FROM seed_first_names;
    SELECT COUNT(*) INTO v_last_count FROM seed_last_names;
    SELECT COUNT(*) INTO v_nick_count FROM seed_nickname_parts;

    IF v_current < p_target THEN
        SET v_start = v_current + 1;
        SET v_rows = LEAST(p_batch, p_target - v_current);

        INSERT INTO customers (id, first_name, last_name, nickname, email, is_active, created_at)
        SELECT ids.generated_id,
               fn.name,
               ln.name,
               LOWER(CONCAT(np.part, ids.generated_id)),
               LOWER(CONCAT(fn.name, '.', ln.name, '.', ids.generated_id, '@example.test')),
               IF(ids.generated_id MOD 7 = 0, 0, 1),
               DATE_ADD('2026-01-01 00:00:00', INTERVAL (ids.generated_id MOD 13996800) SECOND)
        FROM (
            /* digit joins create ids without php loops */
            SELECT v_start + d0.n + d1.n * 10 + d2.n * 100 + d3.n * 1000 + d4.n * 10000 + d5.n * 100000 AS generated_id
            FROM seed_digits d0
            CROSS JOIN seed_digits d1
            CROSS JOIN seed_digits d2
            CROSS JOIN seed_digits d3
            CROSS JOIN seed_digits d4
            CROSS JOIN seed_digits d5
        ) ids
        INNER JOIN seed_first_names fn ON fn.id = ((ids.generated_id - 1) MOD v_first_count) + 1
        INNER JOIN seed_last_names ln ON ln.id = ((ids.generated_id - 1) MOD v_last_count) + 1
        INNER JOIN seed_nickname_parts np ON np.id = ((ids.generated_id - 1) MOD v_nick_count) + 1
        WHERE ids.generated_id < v_start + v_rows
        ORDER BY ids.generated_id;
    END IF;
END;

DROP PROCEDURE IF EXISTS generate_activities;

CREATE PROCEDURE generate_activities(IN p_activities_per_customer INT UNSIGNED, IN p_batch INT UNSIGNED)
proc: BEGIN
    DECLARE v_last BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_end BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_max BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_type_count INT UNSIGNED DEFAULT 0;

    IF p_activities_per_customer < 1 THEN
        LEAVE proc;
    END IF;

    /* cap density to avoid runaway generated rows */
    SET p_activities_per_customer = LEAST(p_activities_per_customer, 1000);
    SET p_batch = LEAST(GREATEST(p_batch, 1), 1000000);
    /* high water mark keeps activity generation resumable */
    SELECT CAST(state_value AS UNSIGNED) INTO v_last FROM generation_state WHERE state_key = 'activities_customer_high_water';
    SELECT COALESCE(MAX(id), 0) INTO v_max FROM customers;
    SELECT COUNT(*) INTO v_type_count FROM activity_types;

    IF v_last < v_max THEN
        SET v_end = LEAST(v_last + p_batch, v_max);

        INSERT INTO customer_activities (customer_id, activity_type_id, generated_ordinal, details, created_at)
        SELECT c.id,
               t.id,
               ord.n,
               CONCAT('generated ', t.code, ' activity ', ord.n + 1, ' for customer ', c.id),
               DATE_ADD('2026-01-01 00:00:00', INTERVAL ((c.id * p_activities_per_customer + ord.n) MOD 13996800) SECOND)
        FROM customers c
        INNER JOIN (
            /* ordinal rows expand activity density in db */
            SELECT d0.n + d1.n * 10 + d2.n * 100 AS n
            FROM seed_digits d0
            CROSS JOIN seed_digits d1
            CROSS JOIN seed_digits d2
        ) ord ON ord.n < p_activities_per_customer
        INNER JOIN activity_types t ON t.id = ((c.id + ord.n) MOD v_type_count) + 1
        WHERE c.id > v_last AND c.id <= v_end
        ORDER BY c.id, ord.n
        /* duplicate update keeps retry safe */
        ON DUPLICATE KEY UPDATE customer_activities.generated_ordinal = customer_activities.generated_ordinal;

        UPDATE generation_state SET state_value = CAST(v_end AS CHAR) WHERE state_key = 'activities_customer_high_water';
    END IF;
END;

DROP PROCEDURE IF EXISTS generate_comments;

CREATE PROCEDURE generate_comments(IN p_comments_per_activity INT UNSIGNED, IN p_batch INT UNSIGNED)
proc: BEGIN
    DECLARE v_last BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_end BIGINT UNSIGNED DEFAULT 0;
    DECLARE v_max BIGINT UNSIGNED DEFAULT 0;

    IF p_comments_per_activity < 1 THEN
        LEAVE proc;
    END IF;

    /* cap density to avoid runaway generated rows */
    SET p_comments_per_activity = LEAST(p_comments_per_activity, 1000);
    SET p_batch = LEAST(GREATEST(p_batch, 1), 1000000);
    /* high water mark keeps comment generation resumable */
    SELECT CAST(state_value AS UNSIGNED) INTO v_last FROM generation_state WHERE state_key = 'comments_activity_high_water';
    SELECT COALESCE(MAX(id), 0) INTO v_max FROM customer_activities;

    IF v_last < v_max THEN
        SET v_end = LEAST(v_last + p_batch, v_max);

        INSERT INTO activity_comments (activity_id, operator_name, body, generated_ordinal, created_at)
        SELECT a.id,
               'Demo Operator',
               CONCAT('generated operator note ', ord.n + 1, ' for activity ', a.id),
               ord.n,
               DATE_ADD('2026-01-01 00:00:00', INTERVAL ((a.id * p_comments_per_activity + ord.n) MOD 13996800) SECOND)
        FROM customer_activities a
        INNER JOIN (
            /* ordinal rows expand comment density in db */
            SELECT d0.n + d1.n * 10 + d2.n * 100 AS n
            FROM seed_digits d0
            CROSS JOIN seed_digits d1
            CROSS JOIN seed_digits d2
        ) ord ON ord.n < p_comments_per_activity
        WHERE a.id > v_last AND a.id <= v_end
        ORDER BY a.id, ord.n
        /* duplicate update keeps retry safe */
        ON DUPLICATE KEY UPDATE activity_comments.generated_ordinal = activity_comments.generated_ordinal;

        UPDATE generation_state SET state_value = CAST(v_end AS CHAR) WHERE state_key = 'comments_activity_high_water';
    END IF;
END;
