<?php

declare(strict_types=1);

namespace App\Tool\Practice\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Inhalt (age-verschlüsselt) einer PracticeBackup. Wird mit ihr gelöscht. */
#[ORM\Entity]
#[ORM\Table(name: 'practice_backup_data')]
class PracticeBackupData
{
    #[ORM\Id]
    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private PracticeBackup $backup;

    /** @var string|resource */
    #[ORM\Column(type: Types::BLOB)]
    private mixed $data;

    public function __construct(PracticeBackup $backup, string $data)
    {
        $this->backup = $backup;
        $this->data = $data;
    }

    public function getBackup(): PracticeBackup
    {
        return $this->backup;
    }

    public function getData(): string
    {
        if (\is_resource($this->data)) {
            $this->data = (string) stream_get_contents($this->data, -1, 0);
        }

        return $this->data;
    }
}
