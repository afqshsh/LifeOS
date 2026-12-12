ALTER TABLE user_preferences
    ADD COLUMN currency_code CHAR(3) NOT NULL DEFAULT 'MYR' AFTER locale;

CREATE TABLE finance_transactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    transaction_type ENUM('income', 'expense') NOT NULL,
    category VARCHAR(50) NOT NULL,
    title VARCHAR(180) NOT NULL,
    amount DECIMAL(13, 2) UNSIGNED NOT NULL,
    transaction_date DATE NOT NULL,
    notes TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_finance_transactions_user_date (user_id, transaction_date),
    KEY idx_finance_transactions_user_type_date (user_id, transaction_type, transaction_date),
    CONSTRAINT fk_finance_transactions_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
