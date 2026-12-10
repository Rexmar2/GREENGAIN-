-- Migration disposals (who + what + when + status)

USE IT64;

CREATE TABLE IF NOT EXISTS disposals (
    disposal_id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id             INT NOT NULL,
    category_id         INT NOT NULL,
    disposal_weight     DECIMAL(8,2) NOT NULL,
    disposal_points     INT NOT NULL,
    recorded_by         INT DEFAULT NULL,
    disposal_status     ENUM('valid','voided') NOT NULL DEFAULT 'valid',
    disposal_created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_disposal_user (user_id),
    INDEX idx_disposal_status (disposal_status),
    CONSTRAINT fk_disposal_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_disposal_category FOREIGN KEY (category_id)
        REFERENCES waste_categories(category_id),
    CONSTRAINT fk_disposal_recorder FOREIGN KEY (recorded_by)
        REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Demo disposals (only inserted if the demo user has none yet)
INSERT INTO disposals (user_id, category_id, disposal_weight, disposal_points, recorded_by)
SELECT u.user_id,
       (SELECT category_id FROM waste_categories WHERE category_name = 'Plastic'),
       v.kg, v.pts,
       (SELECT user_id FROM users WHERE user_username = 'manager')
FROM (
    SELECT 'user' AS uname, 2.50 AS kg, 25 AS pts
    UNION ALL SELECT 'user', 1.20, 12
) v
INNER JOIN users u ON u.user_username = v.uname
WHERE NOT EXISTS (SELECT 1 FROM disposals d WHERE d.user_id = u.user_id);
