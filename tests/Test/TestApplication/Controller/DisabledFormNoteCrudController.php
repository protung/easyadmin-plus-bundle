<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use Override;

/**
 * Notes whose forms are disabled, so they can't be saved.
 */
final class DisabledFormNoteCrudController extends NoteCrudController
{
    #[Override]
    public function configureCrud(Crud $crud): Crud
    {
        return parent::configureCrud($crud)->setFormOptions(['disabled' => true]);
    }
}
