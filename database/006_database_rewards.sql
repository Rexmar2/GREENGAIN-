-- Migration 006: rewards and redemptions (members spend points on rewards)

USE IT64;

-- REWARDS: what members can spend their points on
CREATE TABLE IF NOT EXISTS rewards (
    reward_id          INT AUTO_INCREMENT PRIMARY KEY,
    reward_name        VARCHAR(100) NOT NULL,
    reward_description VARCHAR(255) NULL,
    reward_points      INT NOT NULL,
    reward_active      TINYINT(1) NOT NULL DEFAULT 1,
    reward_created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- REDEMPTIONS: a member's request for a reward (pending -> approved / rejected / cancelled)
CREATE TABLE IF NOT EXISTS redemptions (
    redemption_id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id               INT NOT NULL,
    reward_id             INT NOT NULL,
    redemption_points     INT NOT NULL,
    redemption_status     ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
    handled_by            INT NULL,
    redemption_created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    redemption_handled_at DATETIME NULL,
    INDEX idx_redemption_user (user_id),
    INDEX idx_redemption_status (redemption_status),
    CONSTRAINT fk_redemption_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_redemption_reward FOREIGN KEY (reward_id)
        REFERENCES rewards(reward_id),
    CONSTRAINT fk_redemption_handler FOREIGN KEY (handled_by)
        REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Sample rewards (only added when the rewards table is empty)
INSERT INTO rewards (reward_name, reward_description, reward_points)
SELECT * FROM (
    SELECT 'Notebook' AS n, 'A5 notebook' AS d, 100 AS p
    UNION ALL SELECT 'Canteen voucher', 'Good for one meal', 250
    UNION ALL SELECT 'School supply set', 'Pens, pencils and a ruler', 500
) v
WHERE NOT EXISTS (SELECT 1 FROM rewards);