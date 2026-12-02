<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Config\ActionGroup;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use Override;

/**
 * The reports with grouped actions and a split button whose dropdown actions are all hidden, with the actions of each row inlined.
 * EasyAdmin only shows such a split button since 5.10.1, before it leaves out the whole group.
 */
final class HiddenDropdownActionsReportCrudController extends ActionGroupReportCrudController
{
    #[Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud->showEntityActionsInlined();
    }

    #[Override]
    public function configureActions(Actions $actions): Actions
    {
        return parent::configureActions($actions)
            ->add(
                Crud::PAGE_INDEX,
                ActionGroup::new('notify', 'Notify')
                    ->addMainAction(self::reportAction('notify_owner', 'Notify owner'))
                    ->addAction(self::reportAction('notify_team', 'Notify team')->displayIf(static fn (): bool => false)),
            );
    }
}
