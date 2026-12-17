<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261217180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Praxis-IT: Liste für die Praxisinhaber (Bereiche, Punkte, Verlauf, API-Tokens)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE practice_area (id INT AUTO_INCREMENT NOT NULL, area_key VARCHAR(64) NOT NULL, title VARCHAR(120) NOT NULL, position INT NOT NULL, UNIQUE INDEX UNIQ_PRACTICE_AREA_KEY (area_key), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE practice_item (id INT AUTO_INCREMENT NOT NULL, item_key VARCHAR(64) NOT NULL, type VARCHAR(20) NOT NULL, title VARCHAR(200) NOT NULL, text LONGTEXT NOT NULL, due_date DATE DEFAULT NULL, internal_note LONGTEXT DEFAULT NULL, position INT NOT NULL, state VARCHAR(20) NOT NULL, needs_review TINYINT DEFAULT 0 NOT NULL, archived_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, last_activity_at DATETIME NOT NULL, area_id INT NOT NULL, UNIQUE INDEX UNIQ_PRACTICE_ITEM_KEY (item_key), INDEX IDX_D2EB9026BD0F409C (area_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE practice_entry (id INT AUTO_INCREMENT NOT NULL, author_name VARCHAR(80) NOT NULL, kind VARCHAR(20) NOT NULL, body LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, item_id INT NOT NULL, author_id INT DEFAULT NULL, INDEX IDX_3EED55B126F525E (item_id), INDEX IDX_3EED55BF675F31B (author_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE practice_api_token (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(80) NOT NULL, token_hash CHAR(64) NOT NULL, created_at DATETIME NOT NULL, last_used_at DATETIME DEFAULT NULL, revoked_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_PRACTICE_API_TOKEN_HASH (token_hash), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE practice_item ADD CONSTRAINT FK_D2EB9026BD0F409C FOREIGN KEY (area_id) REFERENCES practice_area (id)');
        $this->addSql('ALTER TABLE practice_entry ADD CONSTRAINT FK_3EED55B126F525E FOREIGN KEY (item_id) REFERENCES practice_item (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE practice_entry ADD CONSTRAINT FK_3EED55BF675F31B FOREIGN KEY (author_id) REFERENCES `user` (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE practice_entry DROP FOREIGN KEY FK_3EED55BF675F31B');
        $this->addSql('ALTER TABLE practice_entry DROP FOREIGN KEY FK_3EED55B126F525E');
        $this->addSql('ALTER TABLE practice_item DROP FOREIGN KEY FK_D2EB9026BD0F409C');
        $this->addSql('DROP TABLE practice_api_token');
        $this->addSql('DROP TABLE practice_entry');
        $this->addSql('DROP TABLE practice_item');
        $this->addSql('DROP TABLE practice_area');
    }
}
