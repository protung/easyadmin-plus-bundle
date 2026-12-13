<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Field\Field;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\FileUploadType;
use Override;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Dto\NoteDto;
use Psl\Type;
use Symfony\Component\Filesystem\Path;

/**
 * Notes with an attached file, uploaded through the DTO.
 */
final class AttachmentNoteCrudController extends NoteCrudController
{
    /**
     * Inside the cache directory of the test kernel.
     */
    public const string ATTACHMENT_DIRECTORY = 'attachments';

    /** @return iterable<FieldInterface> */
    #[Override]
    public function configureFields(string $pageName): iterable
    {
        yield from parent::configureFields($pageName);

        yield Field::new('attachment')
            ->setFormType(FileUploadType::class)
            ->setFormTypeOption(
                'upload_dir',
                // relative, as EasyAdmin 4.29 puts a directory that doesn't start with the project directory inside it
                Path::makeRelative(
                    Type\string()->coerce($this->getParameter('kernel.cache_dir')) . '/' . self::ATTACHMENT_DIRECTORY,
                    Type\string()->coerce($this->getParameter('kernel.project_dir')),
                ),
            );
    }

    #[Override]
    public function createDtoFromEntity(object $entity): NoteDto
    {
        $dto             = parent::createDtoFromEntity($entity);
        $dto->attachment = $entity->attachment;

        return $dto;
    }

    #[Override]
    public function updateEntityFromDto(object $entity, object $dto): void
    {
        parent::updateEntityFromDto($entity, $dto);

        $entity->attachment = $dto->attachment;
    }
}
