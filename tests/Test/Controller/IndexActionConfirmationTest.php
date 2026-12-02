<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Tests\Test\Controller;

use Doctrine\ORM\Tools\SchemaTool;
use EasyCorp\Bundle\EasyAdminBundle\EasyAdminBundle;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Protung\EasyAdminPlusBundle\Test\Controller\AdminControllerWebTestCase;
use Protung\EasyAdminPlusBundle\Test\Controller\IndexActionTestCase;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Controller\ConfirmationReportCrudController;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Entity\Report;
use Psl\Type;
use Psl\Vec;

use function version_compare;

/**
 * The confirmations of the actions of a row, in each way an action can ask for one.
 *
 * @template-extends IndexActionTestCase<ConfirmationReportCrudController>
 */
#[CoversClass(AdminControllerWebTestCase::class)]
final class IndexActionConfirmationTest extends IndexActionTestCase
{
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
        return ConfirmationReportCrudController::class;
    }

    public function testActionWithoutConfirmationKeepsItsShape(): void
    {
        self::assertSame(
            ['title' => 'Preview', 'url' => 'https://example.com/reports/1/preview'],
            $this->rowActions()['preview'] ?? null,
        );
    }

    public function testActionAskingForConfirmationWithAMessage(): void
    {
        self::assertSame(
            [
                'title' => 'Archive',
                'url' => 'https://example.com/reports/1/archive',
                'action_confirmation' => [
                    'title' => null,
                    'message' => 'Do you want to archive the report?',
                    'content' => null,
                    'button_label' => null,
                ],
            ],
            $this->rowActions()['archive'] ?? null,
        );
    }

    public function testActionAskingForConfirmationWithAConfirmationModal(): void
    {
        // before EasyAdmin 5.7, the modal is shown as a single message
        $confirmation = version_compare(EasyAdminBundle::VERSION, '5.7.0', '>=')
            ? ['title' => 'Lock the report?', 'message' => null, 'content' => 'Nobody can edit it until it is unlocked.', 'button_label' => null]
            : ['title' => null, 'message' => 'Lock the report? Nobody can edit it until it is unlocked.', 'content' => null, 'button_label' => null];

        self::assertSame(
            ['title' => 'Lock', 'url' => 'https://example.com/reports/1/lock', 'action_confirmation' => $confirmation],
            $this->rowActions()['lock'] ?? null,
        );
    }

    public function testActionsRenderedAsAFormOrAButtonCarryTheirConfirmationOnTheirButton(): void
    {
        $actions = $this->rowActions();

        self::assertSame(
            [
                'title' => 'Publish',
                'url' => null,
                'action_confirmation' => [
                    'title' => null,
                    'message' => 'Do you want to publish the report?',
                    'content' => null,
                    'button_label' => 'Publish now',
                ],
            ],
            $actions['publish'] ?? null,
        );
        self::assertSame(
            [
                'title' => 'Notify',
                'url' => null,
                'action_confirmation' => [
                    'title' => null,
                    'message' => 'Do you want to notify the owner?',
                    'content' => null,
                    'button_label' => null,
                ],
            ],
            $actions['notify'] ?? null,
        );
    }

    public function testDeleteActionAsksForTheConfirmationOfEasyAdmin(): void
    {
        // EasyAdmin 4 gives the delete confirmation no texts, EasyAdmin 5.6 sends its title as the message
        if (version_compare(EasyAdminBundle::VERSION, '5.0.0', '<')) {
            $confirmation = ['title' => null, 'message' => null, 'content' => null, 'button_label' => null];
        } elseif (version_compare(EasyAdminBundle::VERSION, '5.7.0', '<')) {
            $confirmation = ['title' => null, 'message' => 'Do you really want to delete this item?', 'content' => 'There is no undo for this operation.', 'button_label' => null];
        } else {
            $confirmation = ['title' => 'Do you really want to delete this item?', 'message' => null, 'content' => 'There is no undo for this operation.', 'button_label' => null];
        }

        $delete = Type\mixed_dict()->assert($this->rowActions()['delete'] ?? null);

        self::assertSame(['title', 'url', 'action_confirmation'], Vec\keys($delete));
        self::assertSame('Delete', $delete['title']);
        self::assertSame($confirmation, $delete['action_confirmation']);
    }

    public function testDropdownActionOfAnActionGroupAsksForConfirmation(): void
    {
        self::assertSame(
            [
                'title' => 'More',
                'url' => null,
                'dropdown_actions' => [
                    'duplicate' => ['title' => 'Duplicate', 'url' => 'https://example.com/reports/1/duplicate'],
                    'restore' => [
                        'title' => 'Restore',
                        'url' => 'https://example.com/reports/1/restore',
                        'action_confirmation' => [
                            'title' => null,
                            'message' => 'Do you want to restore the report?',
                            'content' => null,
                            'button_label' => null,
                        ],
                    ],
                ],
            ],
            $this->rowActions()['more'] ?? null,
        );
    }

    /**
     * @return array<mixed>
     */
    private function rowActions(): array
    {
        $entityManager = $this->getEntityManager();
        $report        = new Report();
        $report->id    = 1;
        $entityManager->persist($report);
        $entityManager->flush();
        $entityManager->clear();

        $this->assertRequestGet();

        $actions = $this->extractDataFromCell($this->getClient()->getCrawler()->filter($this->datagridRowSelector() . ' td.actions'));
        self::assertIsArray($actions);

        return $actions;
    }
}
