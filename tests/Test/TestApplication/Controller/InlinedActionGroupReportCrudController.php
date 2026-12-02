<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use Override;

/**
 * The reports with grouped actions, with the actions of each row inlined.
 */
final class InlinedActionGroupReportCrudController extends ActionGroupReportCrudController
{
    #[Override]
    public function configureCrud(Crud $crud): Crud
    {
        return $crud->showEntityActionsInlined();
    }
}
