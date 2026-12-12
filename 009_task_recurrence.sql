ALTER TABLE tasks
    ADD COLUMN recurrence ENUM('none', 'daily', 'weekly', 'monthly') NOT NULL DEFAULT 'none'
        AFTER priority,
    ADD COLUMN recurrence_day_of_month TINYINT UNSIGNED NULL AFTER recurrence,
    ADD COLUMN recurrence_next_created_at DATETIME NULL AFTER recurrence_day_of_month;
