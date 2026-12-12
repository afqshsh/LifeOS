CREATE TABLE events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    task_id BIGINT UNSIGNED NULL,
    title VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    all_day TINYINT(1) NOT NULL DEFAULT 0,
    start_at_utc DATETIME NULL,
    end_at_utc DATETIME NULL,
    start_date DATE NULL,
    end_date DATE NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_events_user_timed_start (user_id, start_at_utc),
    KEY idx_events_user_allday_start (user_id, start_date, end_date),
    KEY idx_events_user_task (user_id, task_id),
    CONSTRAINT fk_events_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE,
    CONSTRAINT fk_events_task_owner
        FOREIGN KEY (task_id) REFERENCES tasks (id)
        ON DELETE SET NULL,
    CONSTRAINT chk_events_date_shape CHECK (
        (all_day = 1 AND start_date IS NOT NULL AND end_date IS NOT NULL
            AND start_at_utc IS NULL AND end_at_utc IS NULL AND end_date >= start_date)
        OR
        (all_day = 0 AND start_date IS NULL AND end_date IS NULL
            AND start_at_utc IS NOT NULL AND end_at_utc IS NOT NULL AND end_at_utc > start_at_utc)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
