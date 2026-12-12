UPDATE task_categories
SET name = 'Student'
WHERE name = 'University';

UPDATE task_categories
SET name = 'Work'
WHERE name = 'Programming';

INSERT INTO task_categories (user_id, name)
SELECT users.id, 'Business'
FROM users
WHERE NOT EXISTS (
    SELECT 1
    FROM task_categories
    WHERE task_categories.user_id = users.id
      AND task_categories.name = 'Business'
);
