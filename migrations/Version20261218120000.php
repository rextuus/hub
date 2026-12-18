<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Praxis-IT: Passwörter teilen (Ende-zu-Ende verschlüsselt, einmalig abholbar)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE practice_secret (id CHAR(32) NOT NULL, created_by_name VARCHAR(80) NOT NULL, label VARCHAR(80) DEFAULT NULL, ciphertext LONGTEXT DEFAULT NULL, iv VARCHAR(16) DEFAULT NULL, created_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, viewed_at DATETIME DEFAULT NULL, viewed_by_name VARCHAR(80) DEFAULT NULL, withdrawn_at DATETIME DEFAULT NULL, created_by_id INT DEFAULT NULL, INDEX IDX_F036DEEDB03A8386 (created_by_id), INDEX IDX_PRACTICE_SECRET_EXPIRES (expires_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE practice_secret ADD CONSTRAINT FK_F036DEEDB03A8386 FOREIGN KEY (created_by_id) REFERENCES `user` (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE practice_secret DROP FOREIGN KEY FK_F036DEEDB03A8386');
        $this->addSql('DROP TABLE practice_secret');
    }
}
