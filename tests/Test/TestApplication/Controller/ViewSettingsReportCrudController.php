<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use Override;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Entity\Report;

/**
 * Reports whose list labels a column by an icon alone and shows its view settings, a small form of checkboxes, in a
 * group of their own, outside the global actions.
 *
 * @template-extends AbstractCrudController<Report>
 */
final class ViewSettingsReportCrudController extends AbstractCrudController
{
    #[Override]
    public static function getEntityFqcn(): string
    {
        return Report::class;
    }

    #[Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud->overrideTemplate('crud/index', '@TestApplication/crud/index_with_view_settings.html.twig');
    }

    /** @return iterable<IdField> */
    #[Override]
    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id', '<i class="fa fa-hashtag" title="Number"></i>');
    }

    #[Override]
    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->remove(Crud::PAGE_INDEX, Action::EDIT)
            ->remove(Crud::PAGE_INDEX, Action::DELETE)
            ->add(
                Crud::PAGE_INDEX,
                Action::new('view_settings')
                    ->linkToUrl('#')
                    ->setTemplatePath('@TestApplication/action/view_settings.html.twig')
                    ->createAsGlobalAction(),
            );
    }
}
