<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration: Création de la table users
 * PostgreSQL - Projet SkillHub
 */
final class Version20260203000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création de la table users pour la gestion des utilisateurs SkillHub';
    }

    public function up(Schema $schema): void
    {
        // Création de la table users
        $this->addSql('CREATE TABLE users (
            id SERIAL PRIMARY KEY,
            email VARCHAR(255) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NOT NULL,
            roles JSON NOT NULL DEFAULT \'[]\',
            created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP
        )');

        // Index pour optimiser les recherches par email
        $this->addSql('CREATE INDEX idx_users_email ON users (email)');

        // Commentaires sur la table
        $this->addSql('COMMENT ON TABLE users IS \'Table des utilisateurs de la plateforme SkillHub\'');
        $this->addSql('COMMENT ON COLUMN users.id IS \'Identifiant unique auto-incrémenté\'');
        $this->addSql('COMMENT ON COLUMN users.email IS \'Adresse email unique de l utilisateur\'');
        $this->addSql('COMMENT ON COLUMN users.password IS \'Mot de passe hashé (bcrypt)\'');
        $this->addSql('COMMENT ON COLUMN users.roles IS \'Rôles de l utilisateur au format JSON\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS users CASCADE');
    }
}
