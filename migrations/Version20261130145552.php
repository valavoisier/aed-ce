<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130145552 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Crée la table des témoignages (page Equi-Handi).';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE temoignage (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, prenom VARCHAR(100) NOT NULL, contenu LONGTEXT NOT NULL, photo VARCHAR(255) DEFAULT NULL, etablissement VARCHAR(255) DEFAULT NULL, ordre_affichage INT DEFAULT 0 NOT NULL, actif TINYINT DEFAULT 1 NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE temoignage');
    }
}
