<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Filter;

use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Filter\FilterInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FilterDataDto;
use EasyCorp\Bundle\EasyAdminBundle\Filter\FilterTrait;
use EasyCorp\Bundle\EasyAdminBundle\Form\Filter\Type\TextFilterType;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use Override;
use Psl\Str;
use Psl\Type;
use Symfony\Contracts\Translation\TranslatableInterface;

/**
 * A text filter that only matches the whole value, like EasyAdmin's `TextFilter` with "exactly" as its only comparison.
 * Unlike the comparisons that look for the value inside the text, it can use an index of the column.
 * An empty value doesn't filter.
 */
final class ExactTextFilter implements FilterInterface
{
    use FilterTrait;

    public static function new(string $propertyName, TranslatableInterface|string|false|null $label = null): self
    {
        return (new self())
            ->setFilterFqcn(self::class)
            ->setProperty($propertyName)
            ->setLabel($label)
            ->setFormType(TextFilterType::class)
            ->setFormTypeOption('translation_domain', 'EasyAdminBundle')
            ->setFormTypeOption('comparison_type_options', ['choices' => ['filter.label.exactly' => ComparisonType::EQ]]);
    }

    #[Override]
    public function apply(QueryBuilder $queryBuilder, FilterDataDto $filterDataDto, FieldDto|null $fieldDto, EntityDto $entityDto): void
    {
        // EasyAdmin only applies a filter whose form is valid, so the value is the one of its text field.
        $value = Type\nullable(Type\string())->assert($filterDataDto->getValue());
        if ($value === null || $value === '') {
            return;
        }

        $parameterName = $filterDataDto->getParameterName();

        $queryBuilder
            ->andWhere(Str\format('%s.%s = :%s', $filterDataDto->getEntityAlias(), $filterDataDto->getProperty(), $parameterName))
            ->setParameter($parameterName, $value);
    }
}
