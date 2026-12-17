<?php

declare(strict_types=1);

namespace App\Tool\Practice\Controller\Admin;

use App\Tool\Practice\Entity\PracticeBackup;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Praxis-IT: verschlüsselte Sicherungen von praxis-security – nur ansehen (wann zuletzt?). Kein Löschen, auch hier
 * nicht: aufgeräumt wird nur nach BackupRetention. Wiederherstellen mit scripts/backup.sh restore.
 *
 * @extends AbstractCrudController<PracticeBackup>
 */
class PracticeBackupCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return PracticeBackup::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Sicherung')
            ->setEntityLabelInPlural('Sicherungen')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setHelp('index', 'age-verschlüsselt, der Hub kennt den Inhalt nicht. Behalten: 3 neueste, je Tag die neueste (14 Tage), je Monat die neueste (12 Monate).');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::EDIT, Action::DELETE, Action::BATCH_DELETE, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id', '#');
        yield DateTimeField::new('createdAt', 'Zeitpunkt');
        yield IntegerField::new('sizeBytes', 'Bytes');
        yield TextField::new('sha256', 'SHA-256');
    }
}
