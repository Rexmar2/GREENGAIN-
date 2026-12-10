
-- Migration 002: demo accounts
-- Password for ALL demo accounts: greengain123
 
USE IT64;
 
INSERT IGNORE INTO users (user_email, user_username, user_fullname, user_password, user_role) VALUES
    ('admin@greengain.test',   'admin',   'System Admin',       '$2y$10$M21b3nfoxJCLOmfIGTgbw.5uYGE5r4rG9jmmEAs9VtTBBlG6jBIly', 'admin'),
    ('manager@greengain.test', 'manager', 'Collection Manager', '$2y$10$M21b3nfoxJCLOmfIGTgbw.5uYGE5r4rG9jmmEAs9VtTBBlG6jBIly', 'manager'),
    ('user@greengain.test',    'user',    'Demo User',          '$2y$10$M21b3nfoxJCLOmfIGTgbw.5uYGE5r4rG9jmmEAs9VtTBBlG6jBIly', 'user');
 