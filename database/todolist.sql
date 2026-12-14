-- =============================================================
--  ToDo_List - Script de création de la base de données
--  Création de la base + table + données de test
-- =============================================================

CREATE DATABASE IF NOT EXISTS todolist
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE todolist;

DROP TABLE IF EXISTS tasks;

CREATE TABLE tasks (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    title      VARCHAR(255) NOT NULL,
    done       TINYINT(1)   NOT NULL DEFAULT 0,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Données de test
INSERT INTO tasks (title, done) VALUES
    ('Lire le cours sur le patron MVC', 1),
    ('Créer la base de données todolist', 1),
    ('Écrire le modèle Task avec PDO', 0),
    ('Implémenter le TaskController', 0),
    ('Styliser l''interface en CSS3 responsive', 0);
