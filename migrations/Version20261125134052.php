<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Jeu de données initial du planning, conforme au planning réel du centre équestre
 * (cf. planning-consignes.txt).
 */
final class Version20261125134052 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Peuplement initial de la table planning avec le planning réel du centre équestre.';
    }

    public function up(Schema $schema): void
    {
        $cours = [
            // Lundi
            ['lundi', '13:30:00', '14:30:00', 'Equi-Handi', 'equi_handi', null],
            ['lundi', '14:30:00', '17:00:00', 'Cours particuliers', 'cours_particulier', null],
            ['lundi', '17:45:00', '18:45:00', 'Poneys confirmés', 'poney_club', null],
            // Mardi
            ['mardi', '10:00:00', '11:00:00', 'Equi-Handi', 'equi_handi', null],
            ['mardi', '11:00:00', '12:00:00', 'Cours particuliers', 'cours_particulier', null],
            ['mardi', '14:30:00', '15:30:00', 'Equi-Handi', 'equi_handi', null],
            ['mardi', '15:30:00', '16:30:00', 'Cours particuliers', 'cours_particulier', null],
            ['mardi', '16:30:00', '17:30:00', 'Cours particuliers', 'cours_particulier', null],
            ['mardi', '18:00:00', '19:00:00', 'Galop 2-3', 'cours_cheval', null],
            ['mardi', '19:30:00', '20:30:00', 'Galop 6-7 Dressage', 'cours_cheval', 'Groupe Adultes'],
            // Mercredi
            ['mercredi', '09:00:00', '10:00:00', 'Baby poney', 'poney_club', null],
            ['mercredi', '10:00:00', '11:00:00', 'Poneys confirmés', 'poney_club', null],
            ['mercredi', '11:00:00', '12:00:00', 'Baby poney', 'poney_club', null],
            ['mercredi', '13:00:00', '14:00:00', 'Baby poney', 'poney_club', null],
            ['mercredi', '14:00:00', '15:00:00', 'Débutant + Galop 1', 'poney_club', null],
            ['mercredi', '15:00:00', '16:00:00', 'Poneys confirmés', 'poney_club', null],
            ['mercredi', '16:00:00', '17:00:00', 'Galop 3-4', 'cours_cheval', null],
            ['mercredi', '17:00:00', '18:00:00', 'Galop 5 et +', 'cours_cheval', null],
            // Jeudi
            ['jeudi', '09:30:00', '10:30:00', 'Equi-Handi', 'equi_handi', null],
            ['jeudi', '10:30:00', '11:30:00', 'Equi-Handi', 'equi_handi', null],
            ['jeudi', '14:00:00', '15:00:00', 'Equi-Handi', 'equi_handi', '1 semaine sur 2'],
            ['jeudi', '15:00:00', '16:00:00', 'Cours particuliers', 'cours_particulier', null],
            ['jeudi', '16:00:00', '17:00:00', 'Cours particuliers', 'cours_particulier', null],
            ['jeudi', '17:00:00', '18:00:00', 'Cours particuliers', 'cours_particulier', null],
            ['jeudi', '18:00:00', '19:00:00', 'Galop 2-3', 'cours_cheval', null],
            ['jeudi', '19:00:00', '20:00:00', 'Groupe Adulte', 'cours_cheval', null],
            // Vendredi
            ['vendredi', '09:00:00', '10:00:00', 'Equi-Handi', 'equi_handi', '1 semaine sur 2'],
            ['vendredi', '10:00:00', '11:00:00', 'Equi-Handi', 'equi_handi', null],
            ['vendredi', '14:00:00', '15:00:00', 'Equi-Handi', 'equi_handi', null],
            ['vendredi', '15:00:00', '16:00:00', 'Cours particuliers', 'cours_particulier', null],
            ['vendredi', '16:00:00', '17:00:00', 'Cours particuliers', 'cours_particulier', null],
            ['vendredi', '17:00:00', '18:00:00', 'Cours particuliers', 'cours_particulier', null],
            ['vendredi', '18:00:00', '19:00:00', 'Galop 3-4', 'cours_cheval', 'Compétition'],
            ['vendredi', '19:00:00', '20:00:00', 'Galop 5-6', 'cours_cheval', null],
            ['vendredi', '20:00:00', '21:00:00', 'Galop 6-7', 'cours_cheval', 'Compétition'],
            // Samedi
            ['samedi', '09:00:00', '10:00:00', 'Galop 3-4', 'cours_cheval', null],
            ['samedi', '10:00:00', '11:00:00', 'Poneys confirmés', 'poney_club', null],
            ['samedi', '11:00:00', '12:00:00', 'Galop 5', 'cours_cheval', null],
            ['samedi', '13:30:00', '14:30:00', 'Galop 3-4', 'cours_cheval', null],
            ['samedi', '14:30:00', '15:30:00', 'Poneys confirmés', 'poney_club', null],
            ['samedi', '15:30:00', '16:30:00', 'Galop 1-2', 'cours_cheval', null],
            ['samedi', '16:30:00', '17:30:00', 'Baby poney', 'poney_club', null],
            ['samedi', '17:30:00', '18:30:00', 'Galop 4', 'cours_cheval', null],
            ['samedi', '18:30:00', '19:30:00', 'Galop 5 et +', 'cours_cheval', null],
            // Dimanche
            ['dimanche', '10:45:00', '11:45:00', 'Groupe Adultes', 'cours_cheval', null],
            ['dimanche', '13:30:00', '18:00:00', 'Stage Clientèle', 'cours_particulier', null],
        ];

        foreach ($cours as [$jour, $heureDebut, $heureFin, $titre, $categorie, $description]) {
            $this->addSql(
                'INSERT INTO planning (jour, heure_debut, heure_fin, titre, categorie, description, masque) VALUES (?, ?, ?, ?, ?, ?, 0)',
                [$jour, $heureDebut, $heureFin, $titre, $categorie, $description]
            );
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DELETE FROM planning');
    }
}
