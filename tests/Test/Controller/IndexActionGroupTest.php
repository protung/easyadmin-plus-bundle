<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Tests\Test\Controller;

use Doctrine\ORM\Tools\SchemaTool;
use EasyCorp\Bundle\EasyAdminBundle\EasyAdminBundle;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Protung\EasyAdminPlusBundle\Test\Controller\AdminControllerWebTestCase;
use Protung\EasyAdminPlusBundle\Test\Controller\IndexActionTestCase;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Controller\ActionGroupReportCrudController;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Controller\DropdownActionGroupReportCrudController;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Controller\HiddenDropdownActionsReportCrudController;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Controller\InlinedActionGroupReportCrudController;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Entity\Report;

use function version_compare;

/**
 * The action groups of a list, in its rows and in its global actions, with the actions of each row inlined or shown as a dropdown.
 *
 * @template-extends IndexActionTestCase<ActionGroupReportCrudController>
 */
#[CoversClass(IndexActionTestCase::class)]
#[CoversClass(AdminControllerWebTestCase::class)]
final class IndexActionGroupTest extends IndexActionTestCase
{
    /** @var class-string<ActionGroupReportCrudController> */
    private string $controllerUnderTest = InlinedActionGroupReportCrudController::class;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $entityManager = $this->getEntityManager();
        $metadata      = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool    = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    #[Override]
    protected static function usePrettyUrls(): bool
    {
        return true;
    }

    #[Override]
    protected function controllerUnderTest(): string
    {
        return $this->controllerUnderTest;
    }

    public function testInlinedRowActionsMapEachGroupAsOneEntry(): void
    {
        $this->createReport();

        $this->assertPage();
    }

    public function testRowActionsShownAsADropdownComeOutOneByOne(): void
    {
        $this->controllerUnderTest = DropdownActionGroupReportCrudController::class;
        $this->createReport();

        $this->assertPage();

        // the same as when every action was matched at any depth, before the groups were mapped
        $actionsCell = $this->getClient()->getCrawler()->filter($this->datagridRowSelector() . ' td.actions');
        self::assertCount(1, $actionsCell);
        self::assertSame(
            $this->mapActions($actionsCell->filter('[data-action-name]')),
            $this->extractDataFromCell($actionsCell),
        );
    }

    public function testSplitButtonWithAllDropdownActionsHiddenHasNoDropdownActions(): void
    {
        if (version_compare(EasyAdminBundle::VERSION, '5.10.1', '<')) {
            self::markTestSkipped('EasyAdmin only shows an action group whose dropdown actions are all hidden since 5.10.1.');
        }

        $this->controllerUnderTest = HiddenDropdownActionsReportCrudController::class;
        $this->createReport();

        $this->assertRequestGet();

        $actions = $this->extractDataFromCell($this->getClient()->getCrawler()->filter($this->datagridRowSelector() . ' td.actions'));
        self::assertIsArray($actions);
        self::assertSame(
            [
                'title' => 'Notify owner',
                'url' => 'https://example.com/reports/1/notify_owner',
                'dropdown_actions' => [],
            ],
            $actions['notify'] ?? null,
        );
    }

    /**
     * Not in setUp(), so that the inherited test of the empty list keeps it empty.
     */
    private function createReport(): void
    {
        $entityManager = $this->getEntityManager();
        $report        = new Report();
        $report->id    = 1;
        $entityManager->persist($report);
        $entityManager->flush();
        $entityManager->clear();
    }
}
