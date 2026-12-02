<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Override;
use Protung\EasyAdminPlusBundle\Filter\ExactTextFilter;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Entity\Note;

/**
 * Notes filtered by their exact title.
 *
 * @template-extends AbstractCrudController<Note>
 */
final class TitleFilterNoteCrudController extends AbstractCrudController
{
    #[Override]
    public static function getEntityFqcn(): string
    {
        return Note::class;
    }

    #[Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setDefaultSort(['id' => 'ASC']);
    }

    /** @return iterable<IdField|TextField> */
    #[Override]
    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id');
        yield TextField::new('title');
    }

    #[Override]
    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add(ExactTextFilter::new('title'));
    }
}
