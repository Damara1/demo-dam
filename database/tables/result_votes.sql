CREATE TABLE result_votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    result_id INT NOT NULL,
    candidate_id INT NOT NULL,
    votes INT NOT NULL DEFAULT 0,
    UNIQUE KEY uniq_result_candidate (result_id, candidate_id),
    FOREIGN KEY (result_id) REFERENCES results(id) ON DELETE CASCADE,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE
);
