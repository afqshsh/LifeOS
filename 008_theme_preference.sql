ALTER TABLE user_preferences
    ADD COLUMN theme ENUM('light', 'dark') NOT NULL DEFAULT 'light' AFTER currency_code;
