<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Tests\Filter;

use Doctrine\ORM\Tools\SchemaTool;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Form\Type\ComparisonType;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Protung\EasyAdminPlusBundle\Filter\ExactTextFilter;
use Protung\EasyAdminPlusBundle\Test\Controller\AdminControllerWebTestCase;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Controller\TitleFilterNoteCrudController;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Entity\Note;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Response;

/**
 * The filter as rendered and applied by EasyAdmin, which builds its form.
 *
 * @template-extends AdminControllerWebTestCase<TitleFilterNoteCrudController>
 */
#[CoversClass(ExactTextFilter::class)]
final class ExactTextFilterTest extends AdminControllerWebTestCase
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

        foreach (['Alpha', 'Alphabet', 'Beta'] as $title) {
            $note        = new Note();
            $note->title = $title;
            $entityManager->persist($note);
        }

        $entityManager->flush();
        $entityManager->clear();

        // a failure in building the form is reported as it is instead of as a response with status 500.
        $this->getClient()->catchExceptions(false);
    }

    #[Override]
    protected static function usePrettyUrls(): bool
    {
        return true;
    }

    #[Override]
    protected function controllerUnderTest(): string
    {
        return TitleFilterNoteCrudController::class;
    }

    #[Override]
    protected function actionName(): string
    {
        return 'renderFilters';
    }

    public function testFilterFormOffersOnlyTheExactComparison(): void
    {
        $options = $this->assertRequestGet()->filter('select[name="filters[title][comparison]"] option');

        self::assertSame(
            [[ComparisonType::EQ, 'exactly']],
            $options->each(static fn (Crawler $option): array => [$option->attr('value'), $option->text(normalizeWhitespace: true)]),
        );
    }

    /**
     * @param list<string> $expectedIds
     */
    #[DataProvider('provideSubmittedValues')]
    public function testSubmittingTheFilterFormFiltersTheList(string $value, array $expectedIds): void
    {
        $form = $this->assertRequestGet()->filter('form[name="filters"]')->form();

        $crawler = $this->getClient()->submit(
            $form,
            [EA::FILTERS => ['title' => ['comparison' => ComparisonType::EQ, 'value' => $value]]],
        );

        self::assertResponseStatusCode($this->getClient()->getResponse(), Response::HTTP_OK);
        self::assertSame($expectedIds, $crawler->filter('#main table>tbody tr[data-id]')->extract(['data-id']));
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function provideSubmittedValues(): iterable
    {
        yield 'a whole title' => ['Alpha', ['1']];
        yield 'another whole title' => ['Alphabet', ['2']];
        yield 'the start of a title' => ['Alph', []];
        yield 'an empty value' => ['', ['1', '2', '3']];
    }
}
