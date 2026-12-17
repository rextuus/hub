<?php

declare(strict_types=1);

namespace App\Tool\Practice\Controller\Admin;

use App\Tool\Practice\Entity\ItemState;
use App\Tool\Practice\Entity\ItemType;
use App\Tool\Practice\Entity\PracticeItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Praxis-IT: Übersicht aller Punkte. Inhalte kommen nur per Import (YAML), Antworten nur über /practice –
 * hier also nur ansehen und ggf. löschen (löscht den Verlauf mit; normal ist archivieren).
 *
 * @extends AbstractCrudController<PracticeItem>
 */
class PracticeItemCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return PracticeItem::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Praxis-Punkt')
            ->setEntityLabelInPlural('Praxis-Punkte')
            ->setDefaultSort(['lastActivityAt' => 'DESC'])
            ->setSearchFields(['key', 'title', 'text', 'internalNote'])
            ->setHelp('index', 'Punkte kommen per Import (bin/console app:practice:import bzw. Sync-Skript), Antworten über /practice. Archivieren und Rückfragen dort.');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::EDIT)->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('key', 'Schlüssel');
        yield AssociationField::new('area', 'Bereich');
        yield ChoiceField::new('type', 'Typ')->setChoices(array_combine(array_map(static fn (ItemType $t): string => $t->label(), ItemType::cases()), ItemType::cases()));
        yield TextField::new('title', 'Titel');
        yield ChoiceField::new('state', 'Stand')->setChoices(array_combine(array_map(static fn (ItemState $s): string => $s->label(), ItemState::cases()), ItemState::cases()));
        yield BooleanField::new('needsReview', 'Bitte prüfen')->renderAsSwitch(false);
        yield DateField::new('dueDate', 'Frist');
        yield DateTimeField::new('lastActivityAt', 'Zuletzt');
        yield DateTimeField::new('archivedAt', 'Archiviert');
        yield TextareaField::new('text', 'Text')->onlyOnDetail();
        yield TextareaField::new('internalNote', 'Intern')->onlyOnDetail();
        yield IntegerField::new('position', 'Reihenfolge')->onlyOnDetail();
        yield DateTimeField::new('createdAt', 'Angelegt')->onlyOnDetail();
    }
}
