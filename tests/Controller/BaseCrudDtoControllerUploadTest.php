<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Tests\Controller;

use Doctrine\ORM\Tools\SchemaTool;
use EasyCorp\Bundle\EasyAdminBundle\EasyAdminBundle;
use EasyCorp\Bundle\EasyAdminBundle\Event\BeforeEntityUpdatedEvent;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Protung\EasyAdminPlusBundle\Controller\BaseCrudDtoController;
use Protung\EasyAdminPlusBundle\Test\Controller\EditActionCrudDtoTestCase;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Controller\AttachmentNoteCrudController;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Dto\NoteDto;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Entity\Note;
use Psl\File;
use Psl\Filesystem;
use Psl\Type;
use RuntimeException;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

use function version_compare;

/**
 * Replacing the attached file of a note through its DTO.
 *
 * @template-extends EditActionCrudDtoTestCase<Note, NoteDto, AttachmentNoteCrudController>
 */
#[CoversClass(BaseCrudDtoController::class)]
final class BaseCrudDtoControllerUploadTest extends EditActionCrudDtoTestCase
{
    protected static string|int $expectedEntityIdUnderTest = 1;

    private string $attachmentDirectory;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $entityManager = $this->getEntityManager();
        $metadata      = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool    = new SchemaTool($entityManager);
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        $this->attachmentDirectory = Type\string()->coerce(static::getContainer()->getParameter('kernel.cache_dir'))
            . '/' . AttachmentNoteCrudController::ATTACHMENT_DIRECTORY;
        if (Filesystem\is_directory($this->attachmentDirectory)) {
            Filesystem\delete_directory($this->attachmentDirectory, true);
        }

        Filesystem\create_directory($this->attachmentDirectory);
        File\write($this->attachmentDirectory . '/old.txt', 'old');

        $note             = new Note();
        $note->title      = 'Original';
        $note->attachment = 'old.txt';
        $entityManager->persist($note);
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
        return AttachmentNoteCrudController::class;
    }

    public function testReplacedFileIsDeletedAfterSaving(): void
    {
        $this->assertSavingEntityAndRedirectingToIndexAction(
            ['title' => 'Original'],
            ['attachment' => ['file' => $this->upload('new.txt')]],
        );

        self::assertFileDoesNotExist($this->attachmentDirectory . '/old.txt');
        self::assertFileExists($this->attachmentDirectory . '/new.txt');
        $this->clearObjectManager();
        self::assertSame('new.txt', $this->getEntityUnderTest()->attachment);
    }

    public function testReplacedFileIsKeptWhenSavingFails(): void
    {
        if (version_compare(EasyAdminBundle::VERSION, '5.11.1', '<')) {
            self::markTestSkipped('EasyAdmin only deletes the replaced files after saving since 5.11.1.');
        }

        $this->getContainerService(EventDispatcherInterface::class, 'event_dispatcher')->addListener(
            BeforeEntityUpdatedEvent::class,
            static function (): void {
                throw new RuntimeException('The note cannot be saved.');
            },
        );

        $this->getClient()->catchExceptions(false);
        $exception = null;
        try {
            $this->submitFormRequest(['title' => 'Original'], ['attachment' => ['file' => $this->upload('new.txt')]]);
        } catch (RuntimeException $caught) {
            $exception = $caught;
        }

        self::assertSame('The note cannot be saved.', $exception?->getMessage());

        self::assertFileExists($this->attachmentDirectory . '/old.txt');
        $this->clearObjectManager();
        self::assertSame('old.txt', $this->getEntityUnderTest()->attachment);
    }

    private function upload(string $clientName): UploadedFile
    {
        $path = Filesystem\create_temporary_file();
        File\write($path, 'new');

        return new UploadedFile($path, $clientName, 'text/plain', null, true);
    }
}
