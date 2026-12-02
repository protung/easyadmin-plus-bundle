<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Tests\Test\Controller;

use Doctrine\ORM\Tools\SchemaTool;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Protung\EasyAdminPlusBundle\Test\Controller\AdminControllerWebTestCase;
use Protung\EasyAdminPlusBundle\Test\Controller\DetailActionTestCase;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Controller\InlinedActionGroupReportCrudController;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Entity\Report;

/**
 * An action group among the actions of a detail page.
 *
 * @template-extends DetailActionTestCase<InlinedActionGroupReportCrudController>
 */
#[CoversClass(AdminControllerWebTestCase::class)]
final class DetailActionGroupTest extends DetailActionTestCase
{
    protected static string|int $expectedEntityIdUnderTest = 1;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $entityManager = $this->getEntityManager();
        $metadata      = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool    = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $report     = new Report();
        $report->id = 1;
        $entityManager->persist($report);
        $entityManager->flush();
        $entityManager->clear();
    }

    #[Override]
    protected static function usePrettyUrls(): bool
    {
        return true;
    }

    #[Override]
    protected function controllerUnderTest(): string
    {
        return InlinedActionGroupReportCrudController::class;
    }

    public function testPageMapsAnActionGroup(): void
    {
        $this->assertPage();
    }
}
