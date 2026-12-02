<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Tests\Test\Controller;

use Doctrine\ORM\Tools\SchemaTool;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Protung\EasyAdminPlusBundle\Test\Controller\AdminControllerWebTestCase;
use Protung\EasyAdminPlusBundle\Test\Controller\IndexActionTestCase;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Controller\ViewSettingsReportCrudController;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Entity\Report;
use Psl\Vec;

/**
 * A list that shows nothing for the test case to read as text: view settings held outside the global actions, a small
 * form of checkboxes, and a column labelled by an icon alone.
 *
 * @template-extends IndexActionTestCase<ViewSettingsReportCrudController>
 */
#[CoversClass(IndexActionTestCase::class)]
#[CoversClass(AdminControllerWebTestCase::class)]
final class IndexActionViewSettingsTest extends IndexActionTestCase
{
    private bool $readViewSettings = true;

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
        return ViewSettingsReportCrudController::class;
    }

    #[Override]
    protected function globalActionsSelector(): string
    {
        return $this->readViewSettings ? '.view-settings, .global-actions' : parent::globalActionsSelector();
    }

    public function testGlobalActionsAreReadFromTheElementsTheSelectorNamesInDocumentOrder(): void
    {
        $this->assertRequestGet();

        self::assertSame(['view_settings', 'new'], Vec\keys($this->extractGlobalActions()));
    }

    public function testDefaultSelectorReadsOnlyTheGlobalActionsElement(): void
    {
        $this->readViewSettings = false;

        $this->assertRequestGet();

        self::assertSame(['new'], Vec\keys($this->extractGlobalActions()));
    }

    public function testActionHoldingSeveralLabelsIsTitledByTheirList(): void
    {
        $this->assertRequestGet();

        self::assertSame(
            ['title' => ['Show only mine', 'Hide archived'], 'url' => null],
            $this->extractGlobalActions()['view_settings'] ?? null,
        );
    }

    public function testColumnLabelledByAnIconIsTitledByThatIcon(): void
    {
        $this->createReport();

        $this->assertRequestGet();

        self::assertSame('Number', $this->extractDatagridHeaders()[0]);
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
