<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202162818 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Benutzer: Anzeigename (eindeutig) und Registrierungsdatum für die Selbst-Registrierung';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE user ADD display_name VARCHAR(40) DEFAULT NULL, ADD created_at DATETIME DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_USER_DISPLAY_NAME ON user (display_name)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_USER_DISPLAY_NAME ON user');
        $this->addSql('ALTER TABLE user DROP display_name, DROP created_at');
    }
}
