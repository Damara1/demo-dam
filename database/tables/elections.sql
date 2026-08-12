CREATE TABLE elections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    election_date DATE NOT NULL,
    status ENUM('upcoming', 'ongoing', 'closed', 'collated') NOT NULL DEFAULT 'upcoming',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
