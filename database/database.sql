CREATE DATABASE IF NOT EXISTS gradia_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gradia_db;

-- --------------------------------------------------------
-- Table: utilisateurs (users with roles)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom_complet VARCHAR(150) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('admin','enseignant','etudiant') NOT NULL DEFAULT 'etudiant',
    telephone VARCHAR(20) DEFAULT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    est_actif TINYINT(1) DEFAULT 1,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: enseignants (teacher details)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS enseignants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL UNIQUE,
    specialite VARCHAR(150) DEFAULT NULL,
    departement VARCHAR(150) DEFAULT NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: etudiants (student details)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS etudiants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL UNIQUE,
    matricule VARCHAR(20) NOT NULL UNIQUE,
    niveau VARCHAR(50) DEFAULT NULL,
    filiere VARCHAR(150) DEFAULT NULL,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: projets (projects)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS projets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(200) NOT NULL,
    description TEXT,
    statut ENUM('en_attente','en_cours','soumis','evalue','termine') DEFAULT 'en_attente',
    lien_github VARCHAR(500) DEFAULT NULL,
    date_limite DATE DEFAULT NULL,
    date_soumission DATETIME DEFAULT NULL,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS fichiers_projet (
    id INT AUTO_INCREMENT PRIMARY KEY,
    projet_id INT NOT NULL,
    nom_fichier VARCHAR(255) NOT NULL,
    chemin_fichier VARCHAR(500) NOT NULL,
    type_fichier VARCHAR(50) DEFAULT NULL,
    date_upload DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projet_id) REFERENCES projets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: groupes (student groups)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS groupes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    projet_id INT DEFAULT NULL,
    description TEXT,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projet_id) REFERENCES projets(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: membres_groupes (group members - many-to-many)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS membres_groupes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    groupe_id INT NOT NULL,
    etudiant_id INT NOT NULL,
    role_dans_groupe VARCHAR(50) DEFAULT 'membre',
    date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_membre (groupe_id, etudiant_id),
    FOREIGN KEY (groupe_id) REFERENCES groupes(id) ON DELETE CASCADE,
    FOREIGN KEY (etudiant_id) REFERENCES etudiants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: criteres_evaluation (evaluation criteria)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS criteres_evaluation (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    description TEXT,
    note_maximale DECIMAL(5,2) NOT NULL DEFAULT 20.00,
    est_actif TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: evaluations (evaluations by teachers)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS evaluations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    projet_id INT NOT NULL,
    enseignant_id INT NOT NULL,
    note_generale DECIMAL(5,2) DEFAULT NULL,
    commentaire_general TEXT,
    soumis_le DATETIME DEFAULT NULL,
    est_final TINYINT(1) DEFAULT 0,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    date_modification DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (projet_id) REFERENCES projets(id) ON DELETE CASCADE,
    FOREIGN KEY (enseignant_id) REFERENCES enseignants(id) ON DELETE CASCADE,
    UNIQUE KEY unique_evaluation (projet_id, enseignant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: notes (individual criterion scores within an evaluation)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evaluation_id INT NOT NULL,
    critere_id INT NOT NULL,
    note DECIMAL(5,2) NOT NULL,
    commentaire TEXT,
    FOREIGN KEY (evaluation_id) REFERENCES evaluations(id) ON DELETE CASCADE,
    FOREIGN KEY (critere_id) REFERENCES criteres_evaluation(id) ON DELETE CASCADE,
    UNIQUE KEY unique_note (evaluation_id, critere_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: commentaires (additional comments/reviews)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS commentaires (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evaluation_id INT DEFAULT NULL,
    projet_id INT DEFAULT NULL,
    utilisateur_id INT NOT NULL,
    commentaire TEXT NOT NULL,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (evaluation_id) REFERENCES evaluations(id) ON DELETE CASCADE,
    FOREIGN KEY (projet_id) REFERENCES projets(id) ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: notifications
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    titre VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    lien VARCHAR(255) DEFAULT NULL,
    est_lu TINYINT(1) DEFAULT 0,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table: assignments_projets (project assignment to evaluators)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS assignments_projets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    projet_id INT NOT NULL,
    enseignant_id INT NOT NULL,
    date_assignment DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_assignment (projet_id, enseignant_id),
    FOREIGN KEY (projet_id) REFERENCES projets(id) ON DELETE CASCADE,
    FOREIGN KEY (enseignant_id) REFERENCES enseignants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Insert default data
-- --------------------------------------------------------

-- Admin password: admin123 (hashed with PHP password_hash)
INSERT INTO utilisateurs (nom_complet, email, mot_de_passe, role, telephone) VALUES
('Administrateur', 'admin@gradia.mr', '$2y$12$rxjXmI3fljg7qS7zHIaWcOUFuKRRqS9nGROYye03OOETrDEdWxvrG', 'admin', '00000000'),
('Professeur Alpha', 'alpha@supnum.mr', '$2y$12$rxjXmI3fljg7qS7zHIaWcOUFuKRRqS9nGROYye03OOETrDEdWxvrG', 'enseignant', '11111111'),
('Étudiant Test', '25074@supnum.mr', '$2y$12$rxjXmI3fljg7qS7zHIaWcOUFuKRRqS9nGROYye03OOETrDEdWxvrG', 'etudiant', '12345678');

INSERT INTO enseignants (utilisateur_id, specialite, departement) VALUES
(2, 'Informatique', 'Département des Sciences et Technologies');

INSERT INTO etudiants (utilisateur_id, matricule, niveau, filiere) VALUES
(3, '25074', 'Licence 3', 'Informatique');

INSERT INTO criteres_evaluation (nom, description, note_maximale) VALUES
('Qualité du code', 'Qualité, structure et organisation du code source', 6.00),
('Présentation et soutenance', 'Qualité de la présentation et défense du projet', 4.00),
('Fonctionnalités implémentées', 'Complétude et bon fonctionnement des fonctionnalités', 5.00),
('Rapport et documentation', 'Qualité du rapport écrit et de la documentation', 3.00),
('Gestion de projet et travail d\'équipe', 'Organisation, collaboration et respect des délais', 2.00);
