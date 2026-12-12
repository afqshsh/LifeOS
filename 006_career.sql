CREATE TABLE career_opportunities (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    company VARCHAR(120) NOT NULL,
    role_title VARCHAR(180) NOT NULL,
    opportunity_type ENUM('internship', 'full_time', 'part_time', 'contract', 'freelance', 'other')
        NOT NULL DEFAULT 'internship',
    location VARCHAR(120) NOT NULL DEFAULT '',
    status ENUM('saved', 'applied', 'interview', 'offer', 'rejected', 'withdrawn')
        NOT NULL DEFAULT 'saved',
    date_applied DATE NULL,
    follow_up_date DATE NULL,
    url VARCHAR(2048) NULL,
    notes TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_career_opportunities_user_status_followup (user_id, status, follow_up_date),
    KEY idx_career_opportunities_user_company (user_id, company),
    CONSTRAINT fk_career_opportunities_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
