<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Praxis-IT: Bereich je API-Token (sync/backup) und verschlüsselte Sicherungen von praxis-security';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE practice_api_token ADD scope VARCHAR(20) DEFAULT \'sync\' NOT NULL');
        $this->addSql('CREATE TABLE practice_backup (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, size_bytes INT NOT NULL, sha256 CHAR(64) NOT NULL, INDEX IDX_PRACTICE_BACKUP_CREATED (created_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE practice_backup_data (data LONGBLOB NOT NULL, backup_id INT NOT NULL, PRIMARY KEY (backup_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE practice_backup_data ADD CONSTRAINT FK_2B6B798A93BD6749 FOREIGN KEY (backup_id) REFERENCES practice_backup (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE practice_backup_data DROP FOREIGN KEY FK_2B6B798A93BD6749');
        $this->addSql('DROP TABLE practice_backup_data');
        $this->addSql('DROP TABLE practice_backup');
        $this->addSql('ALTER TABLE practice_api_token DROP scope');
    }
}
