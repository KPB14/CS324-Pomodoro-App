CREATE TABLE RememberTokens (
    token_hash CHAR(64) PRIMARY KEY,
    users_id INT NOT NULL,
    expires_at DATETIME NOT NULL,
    FOREIGN KEY (users_id) REFERENCES Users(users_id) ON DELETE CASCADE,
    INDEX (expires_at)
);
