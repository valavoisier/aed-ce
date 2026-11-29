<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261129225640 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute le titre des publications Facebook (repérage dans l\'administration).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE facebook_post ADD titre VARCHAR(255) NOT NULL');
        $this->addSql('UPDATE facebook_post SET titre = CONCAT(\'Publication n°\', id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE facebook_post DROP titre');
    }
}
