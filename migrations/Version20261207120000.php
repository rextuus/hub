<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Shellcraft: Popup „Fremdwort des Tages“ (abschaltbar, höchstens einmal am Tag)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE shellcraft_profile ADD word_popup TINYINT DEFAULT 1 NOT NULL, ADD word_popup_on DATE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE shellcraft_profile DROP word_popup, DROP word_popup_on');
    }
}
