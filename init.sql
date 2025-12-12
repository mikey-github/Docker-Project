-- Créer la table des tâches
CREATE TABLE IF NOT EXISTS tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    status ENUM('pending', 'completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insérer des données de test
INSERT INTO tasks (title, description, status) VALUES
('Apprendre Docker', 'Comprendre les bases de Docker et compose', 'pending'),
('Créer une API REST', 'Développer une API REST en PHP', 'pending'),
('Déployer l\'application', 'Mettre en production avec Docker', 'completed');
