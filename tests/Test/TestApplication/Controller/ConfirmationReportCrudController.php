<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\ActionGroup;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use Override;
use Protung\EasyAdminPlusBundle\Action\ConfirmationModal;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Entity\Report;

use function Symfony\Component\Translation\t;

/**
 * Reports whose row actions ask for confirmation in each way an action can, with the actions of each row inlined.
 *
 * @template-extends AbstractCrudController<Report>
 */
final class ConfirmationReportCrudController extends AbstractCrudController
{
    #[Override]
    public static function getEntityFqcn(): string
    {
        return Report::class;
    }

    #[Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud->showEntityActionsInlined();
    }

    /** @return iterable<IdField> */
    #[Override]
    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id');
    }

    /**
     * The delete action of the rows asks for confirmation by default.
     */
    #[Override]
    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->remove(Crud::PAGE_INDEX, Action::NEW)
            ->remove(Crud::PAGE_INDEX, Action::EDIT)
            ->add(Crud::PAGE_INDEX, self::reportAction('preview', 'Preview'))
            ->add(Crud::PAGE_INDEX, self::reportAction('archive', 'Archive')->askConfirmation('Do you want to archive the report?'))
            ->add(
                Crud::PAGE_INDEX,
                self::reportAction('lock', 'Lock')->askConfirmation(new ConfirmationModal(t('Lock the report?'), t('Nobody can edit it until it is unlocked.'))),
            )
            // rendered as a form, whose button holds the name of the action and its confirmation
            ->add(
                Crud::PAGE_INDEX,
                self::reportAction('publish', 'Publish')->renderAsForm()->askConfirmation('Do you want to publish the report?', 'Publish now'),
            )
            ->add(Crud::PAGE_INDEX, self::reportAction('notify', 'Notify')->renderAsButton()->askConfirmation('Do you want to notify the owner?'))
            ->add(
                Crud::PAGE_INDEX,
                ActionGroup::new('more', 'More')
                    ->addAction(self::reportAction('duplicate', 'Duplicate'))
                    ->addAction(self::reportAction('restore', 'Restore')->askConfirmation('Do you want to restore the report?')),
            );
    }

    private static function reportAction(string $name, string $label): Action
    {
        return Action::new($name, $label)
            ->linkToUrl(static fn (Report $report): string => 'https://example.com/reports/' . $report->id . '/' . $name);
    }
}
