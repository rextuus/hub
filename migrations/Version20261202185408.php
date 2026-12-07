<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202185408 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Shellcraft: Profile, Antworten, Leitner-Karten und Lektionsstand';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE shellcraft_attempt (id INT AUTO_INCREMENT NOT NULL, exercise_id VARCHAR(190) NOT NULL, lesson_id VARCHAR(120) NOT NULL, answer LONGTEXT NOT NULL, correct TINYINT NOT NULL, used_hint TINYINT NOT NULL, revealed TINYINT NOT NULL, xp SMALLINT NOT NULL, created_at DATETIME NOT NULL, user_id INT NOT NULL, INDEX idx_shellcraft_attempt_user_time (user_id, created_at), INDEX idx_shellcraft_attempt_user_exercise (user_id, exercise_id), INDEX IDX_A1D906FAA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE shellcraft_card (id INT AUTO_INCREMENT NOT NULL, exercise_id VARCHAR(190) NOT NULL, box SMALLINT NOT NULL, due_at DATE NOT NULL, times_correct INT NOT NULL, times_wrong INT NOT NULL, last_answered_at DATETIME NOT NULL, user_id INT NOT NULL, INDEX idx_shellcraft_card_due (user_id, due_at), UNIQUE INDEX uniq_shellcraft_card (user_id, exercise_id), INDEX IDX_163EB3CEA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE shellcraft_lesson_progress (id INT AUTO_INCREMENT NOT NULL, lesson_id VARCHAR(120) NOT NULL, current_step SMALLINT NOT NULL, completed_at DATETIME DEFAULT NULL, best_score SMALLINT NOT NULL, perfect TINYINT NOT NULL, started_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, user_id INT NOT NULL, UNIQUE INDEX uniq_shellcraft_lesson_progress (user_id, lesson_id), INDEX IDX_AF46C189A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE shellcraft_profile (id INT AUTO_INCREMENT NOT NULL, xp INT NOT NULL, streak INT NOT NULL, longest_streak INT NOT NULL, last_active_date DATE DEFAULT NULL, freeze_used_week VARCHAR(8) DEFAULT NULL, explain_level SMALLINT DEFAULT 1 NOT NULL, show_on_leaderboard TINYINT DEFAULT 1 NOT NULL, daily_goal SMALLINT DEFAULT 10 NOT NULL, created_at DATETIME NOT NULL, user_id INT NOT NULL, UNIQUE INDEX UNIQ_3862AE93A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE shellcraft_attempt ADD CONSTRAINT FK_A1D906FAA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE shellcraft_card ADD CONSTRAINT FK_163EB3CEA76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE shellcraft_lesson_progress ADD CONSTRAINT FK_AF46C189A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE shellcraft_profile ADD CONSTRAINT FK_3862AE93A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE shellcraft_attempt DROP FOREIGN KEY FK_A1D906FAA76ED395');
        $this->addSql('ALTER TABLE shellcraft_card DROP FOREIGN KEY FK_163EB3CEA76ED395');
        $this->addSql('ALTER TABLE shellcraft_lesson_progress DROP FOREIGN KEY FK_AF46C189A76ED395');
        $this->addSql('ALTER TABLE shellcraft_profile DROP FOREIGN KEY FK_3862AE93A76ED395');
        $this->addSql('DROP TABLE shellcraft_attempt');
        $this->addSql('DROP TABLE shellcraft_card');
        $this->addSql('DROP TABLE shellcraft_lesson_progress');
        $this->addSql('DROP TABLE shellcraft_profile');
    }
}
