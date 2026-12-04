CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255),
    slug VARCHAR(255) UNIQUE,
    icon VARCHAR(255),
    color VARCHAR(50),
    category VARCHAR(100),
    description TEXT,
    thumbnail VARCHAR(255),
    estimated_hours INT,
    difficulty VARCHAR(50),
    views INT DEFAULT 0,
    tags TEXT,
    is_featured BOOLEAN DEFAULT 0,
    is_active BOOLEAN DEFAULT 1,
    position INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
