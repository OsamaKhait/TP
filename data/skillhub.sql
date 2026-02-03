--
-- PostgreSQL database dump
-- Projet: SkillHub
-- Date: 2026-02-03
--

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SET check_function_bodies = false;
SET client_min_messages = warning;

--
-- Structure de la table users
--

DROP TABLE IF EXISTS users CASCADE;

CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    role VARCHAR(50) DEFAULT 'user' CHECK (role IN ('user', 'admin', 'moderator')),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

--
-- Index
--

CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);

--
-- Fonction et Trigger pour updated_at
--

CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ language 'plpgsql';

CREATE TRIGGER update_users_updated_at
    BEFORE UPDATE ON users
    FOR EACH ROW
    EXECUTE FUNCTION update_updated_at_column();

--
-- Données
--

INSERT INTO users (email, password, first_name, last_name, role, created_at, updated_at) VALUES
    ('admin@skillhub.fr', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'SkillHub', 'admin', '2026-01-15 10:00:00+00', '2026-01-15 10:00:00+00'),
    ('jean.dupont@email.fr', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jean', 'Dupont', 'user', '2026-01-20 14:30:00+00', '2026-01-20 14:30:00+00'),
    ('marie.martin@email.fr', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Marie', 'Martin', 'user', '2026-01-22 09:15:00+00', '2026-01-25 11:00:00+00'),
    ('pierre.bernard@email.fr', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Pierre', 'Bernard', 'user', '2026-01-25 16:45:00+00', '2026-01-25 16:45:00+00'),
    ('moderateur@skillhub.fr', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mod', 'SkillHub', 'moderator', '2026-01-15 10:05:00+00', '2026-01-15 10:05:00+00');

--
-- Séquence pour les IDs
--

SELECT setval('users_id_seq', (SELECT MAX(id) FROM users));

--
-- Fin du dump
--
