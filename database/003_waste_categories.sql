- Migration 003: waste types (Plastic only, points per kilogram)

USE IT64;

CREATE TABLE IF NOT EXISTS waste_categories (
    category_id            INT AUTO_INCREMENT PRIMARY KEY,
    category_name          VARCHAR(30) NOT NULL UNIQUE,
    category_points_per_kg INT NOT NULL DEFAULT 10,
    category_created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO waste_categories (category_name, category_points_per_kg) VALUES
    ('Plastic', 10);
