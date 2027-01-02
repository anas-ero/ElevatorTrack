<?php
declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270102000000 extends AbstractMigration
{
    public function getDescription(): string { return 'Create buildings, elevators, inspections and breakdowns tables'; }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE immeuble (id INT AUTO_INCREMENT NOT NULL, adresse VARCHAR(180) NOT NULL, nombre_etages INT NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
        $this->addSql("CREATE TABLE ascenseur (id INT AUTO_INCREMENT NOT NULL, immeuble_id INT NOT NULL, numero_serie VARCHAR(100) NOT NULL, marque VARCHAR(120) NOT NULL, charge_maximale INT NOT NULL, date_mise_en_service DATE NOT NULL COMMENT '(DC2Type:date_immutable)', UNIQUE INDEX UNIQ_ASCENSEUR_NUMERO_SERIE (numero_serie), INDEX IDX_ASCENSEUR_IMMEUBLE (immeuble_id), PRIMARY KEY(id), CONSTRAINT FK_ASCENSEUR_IMMEUBLE FOREIGN KEY (immeuble_id) REFERENCES immeuble (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
        $this->addSql("CREATE TABLE inspection (id INT AUTO_INCREMENT NOT NULL, ascenseur_id INT NOT NULL, date_inspection DATE NOT NULL COMMENT '(DC2Type:date_immutable)', resultat VARCHAR(30) NOT NULL, observations LONGTEXT DEFAULT NULL, INDEX IDX_INSPECTION_ASCENSEUR (ascenseur_id), INDEX IDX_INSPECTION_DATE (date_inspection), PRIMARY KEY(id), CONSTRAINT FK_INSPECTION_ASCENSEUR FOREIGN KEY (ascenseur_id) REFERENCES ascenseur (id) ON DELETE CASCADE) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
        $this->addSql("CREATE TABLE panne (id INT AUTO_INCREMENT NOT NULL, ascenseur_id INT NOT NULL, description LONGTEXT NOT NULL, date_signalement DATETIME NOT NULL COMMENT '(DC2Type:datetime_immutable)', statut VARCHAR(30) NOT NULL, date_resolution DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)', INDEX IDX_PANNE_ASCENSEUR (ascenseur_id), INDEX IDX_PANNE_STATUT (statut), PRIMARY KEY(id), CONSTRAINT FK_PANNE_ASCENSEUR FOREIGN KEY (ascenseur_id) REFERENCES ascenseur (id) ON DELETE CASCADE) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE panne');
        $this->addSql('DROP TABLE inspection');
        $this->addSql('DROP TABLE ascenseur');
        $this->addSql('DROP TABLE immeuble');
    }
}
