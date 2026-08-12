CREATE TABLE candidates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_id INT NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    party_name VARCHAR(100) NOT NULL,
    party_abbrev VARCHAR(20) NOT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    color_hex VARCHAR(7) DEFAULT '#1a5f4a',
    FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE
);
