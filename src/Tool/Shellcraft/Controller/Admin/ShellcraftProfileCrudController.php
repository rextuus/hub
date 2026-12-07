<?php

declare(strict_types=1);

namespace App\Tool\Shellcraft\Controller\Admin;

use App\Tool\Shellcraft\Entity\ShellcraftProfile;
use App\Tool\Shellcraft\Service\Leveling;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Shellcraft: wer wie weit ist – nur lesen. Inhalte werden nicht hier gepflegt, sie liegen in content/shellcraft/.
 * Löschen setzt XP, Streak und Einstellungen zurück (Antworten und Karten bleiben).
 *
 * @extends AbstractCrudController<ShellcraftProfile>
 */
class ShellcraftProfileCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ShellcraftProfile::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Shellcraft-Profil')
            ->setEntityLabelInPlural('Shellcraft-Profile')
            ->setDefaultSort(['xp' => 'DESC'])
            ->setHelp('index', 'Wer wie weit ist. Die Lerninhalte liegen als YAML in content/shellcraft/ (Prüfung: bin/console app:shellcraft:validate).');
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::EDIT)->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('user', 'Benutzer');
        yield IntegerField::new('xp', 'XP');
        yield TextField::new('levelLabel', 'Level')->setVirtual(true)
            ->formatValue(static fn (mixed $v, ShellcraftProfile $p): string => \sprintf('%d · %s', Leveling::forXp($p->getXp())['level'], Leveling::forXp($p->getXp())['title']));
        yield IntegerField::new('streak', 'Streak');
        yield IntegerField::new('longestStreak', 'Rekord');
        yield DateField::new('lastActiveDate', 'Zuletzt aktiv');
        yield IntegerField::new('dailyGoal', 'Tagesziel')->hideOnIndex();
        yield IntegerField::new('explainLevel', 'Erklär-Stufe')->hideOnIndex();
        yield BooleanField::new('showOnLeaderboard', 'In Rangliste')->renderAsSwitch(false);
        yield DateTimeField::new('createdAt', 'Seit')->hideOnIndex();
    }
}
