<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261031222126 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE activite (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(255) NOT NULL, slug VARCHAR(255) NOT NULL, image_entete VARCHAR(255) NOT NULL, capo VARCHAR(255) NOT NULL, titre_principal VARCHAR(255) NOT NULL, image_principale VARCHAR(255) NOT NULL, sous_titre VARCHAR(255) NOT NULL, description LONGTEXT NOT NULL, titre_encart VARCHAR(255) NOT NULL, image_encart VARCHAR(255) NOT NULL, description_encart LONGTEXT NOT NULL, galerie_images JSON DEFAULT NULL, galerie_videos JSON DEFAULT NULL, video_fond VARCHAR(255) NOT NULL, position INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE activite');
    }
}
