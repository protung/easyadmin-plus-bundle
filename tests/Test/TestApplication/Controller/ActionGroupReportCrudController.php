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
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Entity\Report;

/**
 * Reports whose actions are grouped in every way a group can show its title.
 *
 * @template-extends AbstractCrudController<Report>
 */
abstract class ActionGroupReportCrudController extends AbstractCrudController
{
    #[Override]
    public static function getEntityFqcn(): string
    {
        return Report::class;
    }

    /** @return iterable<IdField> */
    #[Override]
    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id');
    }

    #[Override]
    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->remove(Crud::PAGE_INDEX, Action::NEW)
            ->remove(Crud::PAGE_INDEX, Action::EDIT)
            ->remove(Crud::PAGE_INDEX, Action::DELETE)
            ->remove(Crud::PAGE_DETAIL, Action::EDIT)
            ->remove(Crud::PAGE_DETAIL, Action::DELETE)
            ->remove(Crud::PAGE_DETAIL, Action::INDEX)
            ->add(Crud::PAGE_INDEX, self::reportAction('preview', 'Preview'))
            // rendered as a form, whose button holds the name of the action
            ->add(Crud::PAGE_INDEX, self::reportAction('publish', 'Publish')->renderAsForm())
            // a split button, titled by the label of its main action
            ->add(Crud::PAGE_INDEX, self::exportActionGroup())
            // a split button, titled by the title attribute of its main action, which only shows an icon
            ->add(
                Crud::PAGE_INDEX,
                ActionGroup::new('share', 'Share')
                    ->addMainAction(self::reportAction('share_link', false, 'fa fa-link')->setHtmlAttributes(['title' => 'Copy link']))
                    ->addAction(self::reportAction('share_email', 'Share by email')),
            )
            // without main action, titled by its own label
            ->add(
                Crud::PAGE_INDEX,
                ActionGroup::new('more', 'More')->addAction(self::reportAction('archive', 'Archive')),
            )
            // without main action, showing only an icon
            ->add(
                Crud::PAGE_INDEX,
                ActionGroup::new('menu', false, 'fa fa-ellipsis')->addAction(self::reportAction('duplicate', 'Duplicate')),
            )
            ->add(Crud::PAGE_INDEX, Action::new('import', 'Import')->createAsGlobalAction()->linkToUrl('https://example.com/reports/import'))
            ->add(
                Crud::PAGE_INDEX,
                ActionGroup::new('create', 'Create')
                    ->createAsGlobalActionGroup()
                    ->addMainAction(Action::new('create_report', 'New report')->createAsGlobalAction()->linkToUrl('https://example.com/reports/new'))
                    ->addAction(Action::new('create_from_template', 'New report from a template')->createAsGlobalAction()->linkToUrl('https://example.com/reports/new-from-template')),
            )
            // rendered as a form, whose button holds the name of the action
            ->add(Crud::PAGE_INDEX, Action::new('archive_all', 'Archive all')->createAsGlobalAction()->linkToUrl('https://example.com/reports/archive-all')->renderAsForm())
            ->add(Crud::PAGE_DETAIL, self::reportAction('preview', 'Preview'))
            ->add(Crud::PAGE_DETAIL, self::exportActionGroup())
            // rendered as a form, whose button holds the name of the action
            ->add(Crud::PAGE_DETAIL, self::reportAction('publish', 'Publish')->renderAsForm());
    }

    private static function exportActionGroup(): ActionGroup
    {
        return ActionGroup::new('export', 'Export')
            ->addMainAction(self::reportAction('export_pdf', 'Export as PDF'))
            ->addAction(self::reportAction('export_csv', 'Export as CSV'))
            ->addDivider()
            ->addHeader('Spreadsheets')
            ->addAction(self::reportAction('export_xlsx', 'Export as XLSX'));
    }

    protected static function reportAction(string $name, string|false $label, string|null $icon = null): Action
    {
        return Action::new($name, $label, $icon)
            ->linkToUrl(static fn (Report $report): string => 'https://example.com/reports/' . $report->id . '/' . $name);
    }
}
