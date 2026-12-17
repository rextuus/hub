<?php

declare(strict_types=1);

namespace App\Tool\Practice\Controller\Admin;

use App\Tool\Practice\Entity\PracticeApiToken;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Praxis-IT: API-Tokens des Sync-Skripts – nur ansehen (wann zuletzt benutzt?) und löschen. Anlegen und sperren
 * per bin/console app:practice:token (der Token selbst steht nirgends in der Datenbank).
 *
 * @extends AbstractCrudController<PracticeApiToken>
 */
class PracticeApiTokenCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return PracticeApiToken::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('API-Token')
            ->setEntityLabelInPlural('API-Tokens')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setHelp('index', 'Neuer Token (sperrt die alten desselben Bereichs): bin/console app:practice:token [--scope=backup]. Alle sperren: --revoke-all.');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::EDIT, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name', 'Name');
        yield TextField::new('scope', 'Bereich');
        yield DateTimeField::new('createdAt', 'Angelegt');
        yield DateTimeField::new('lastUsedAt', 'Zuletzt benutzt');
        yield DateTimeField::new('revokedAt', 'Gesperrt');
    }
}
