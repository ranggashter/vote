-- Run once to support multiple photos per candidate and migrate existing photos.
CREATE TABLE candidate_photos (
    id INT NOT NULL AUTO_INCREMENT,
    candidate_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_candidate_photos_candidate_id (candidate_id),
    CONSTRAINT fk_candidate_photos_candidate
        FOREIGN KEY (candidate_id) REFERENCES candidates (id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO candidate_photos (candidate_id, file_name)
SELECT id, foto
FROM candidates
WHERE foto IS NOT NULL AND foto <> '';

UPDATE candidates SET foto = NULL WHERE foto IS NOT NULL AND foto <> '';
