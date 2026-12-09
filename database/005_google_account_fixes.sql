-- Migration 005: fixes for Gmail / Google accounts

USE IT64;

UPDATE users SET user_password = NULL, user_fullname = user_username WHERE user_google_id IS NOT NULL;
UPDATE user_sessions SET session_end = NOW() WHERE session_end IS NULL;
