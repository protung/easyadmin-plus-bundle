<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Test\Controller;

use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Controller\CrudControllerInterface;
use Override;
use Psl\Dict;
use Psl\Type;
use Psl\Vec;
use Symfony\Component\DomCrawler\Crawler;

/**
 * @template TCrudController of CrudControllerInterface
 * @template-extends AdminControllerWebTestCase<TCrudController>
 */
abstract class IndexActionTestCase extends AdminControllerWebTestCase
{
    #[Override]
    protected function actionName(): string
    {
        return Action::INDEX;
    }

    protected function datagridRowSelector(): string
    {
        return $this->mainContentSelector() . ' table>tbody tr';
    }

    /**
     * @param array<array-key, mixed> $urlParameters With pretty URLs, an entry named like a route placeholder fills it.
     */
    public function testPageLoadsWithEmptyList(array $urlParameters = []): void
    {
        $crawler = $this->assertRequestGet($urlParameters);

        self::assertSame(
            Vec\concat(Vec\fill(3, 'empty-row'), ['no-results'], Vec\fill(11, 'empty-row')),
            $crawler->filter($this->datagridRowSelector())->extract(['class']),
        );
    }

    /**
     * @param array<array-key, mixed> $urlParameters With pretty URLs, an entry named like a route placeholder fills it.
     */
    protected function assertPage(array $urlParameters = []): void
    {
        $this->assertRequestGet($urlParameters);

        $actual = [
            'page_title' => $this->extractPageTitle(),
            'datagrid_headers' => $this->extractDatagridHeaders(),
            'datagrid_rows' => $this->extractDatagridRows(),
            'global_actions' => $this->extractGlobalActions(),
        ];

        $this->assertArrayMatchesExpectedJson($actual);
    }

    /**
     * @param array<array-key, mixed> $urlParameters With pretty URLs, an entry named like a route placeholder fills it.
     */
    protected function assertSearch(string $searchQuery, array $urlParameters = []): void
    {
        $urlParameters[EA::QUERY] = $searchQuery;
        $this->assertListOfIds($urlParameters);

        self::assertCount(
            1,
            $this->getClient()->getCrawler()->filter('form.form-action-search'),
            'Search form field was not present on page.',
        );
    }

    /**
     * @param array<array-key, mixed> $filters
     * @param array<array-key, mixed> $urlParameters With pretty URLs, an entry named like a route placeholder fills it.
     */
    protected function assertFilters(array $filters, array $urlParameters = []): void
    {
        $urlParameters[EA::FILTERS] = $filters;
        $this->assertListOfIds($urlParameters);
    }

    /**
     * @param array<array-key, mixed> $sorting
     * @param array<array-key, mixed> $urlParameters With pretty URLs, an entry named like a route placeholder fills it.
     */
    protected function assertSorting(array $sorting, array $urlParameters = []): void
    {
        $urlParameters[EA::SORT] = $sorting;
        $this->assertListOfIds($urlParameters);
    }

    protected function extractPageTitle(): string|null
    {
        $title = $this->getClient()->getCrawler()->filter('h1.title');

        if ($title->count() > 0) {
            return $title->text(normalizeWhitespace: true);
        }

        return null;
    }

    /**
     * @return list<array<mixed>>
     */
    protected function extractDatagridRows(): array
    {
        $headers = $this->extractDatagridHeaders();

        $rows = $this->getClient()->getCrawler()->filter($this->datagridRowSelector())->each(
            fn (Crawler $tr): array => $tr->filter('td')->each(
                $this->extractDataFromCell(...),
            ),
        );

        return Vec\map(
            $rows,
            static fn (array $row): array => Dict\associate($headers, $row),
        );
    }

    /**
     * @return array<mixed>|string|bool
     */
    protected function extractDataFromCell(Crawler $cell): array|string|bool
    {
        if ($cell->matches('.field-color')) {
            return $cell->filter('.color-sample')->attr('title') ?? '';
        }

        if ($cell->matches('.actions')) {
            // the actions and action groups at any depth, but not the actions inside a group, which the group maps:
            // the actions shown as a dropdown are nested in its menu, which doesn't show the names of the groups,
            // so their actions come out one by one, and an action rendered as a form has its name on its button.
            return $this->mapActions(
                $cell->filterXPath('descendant::*[(@data-action-group-name or @data-action-name) and not(ancestor::*[@data-action-group-name])]'),
            );
        }

        if ($cell->matches('.has-switch')) {
            return $cell->filter('input.form-check-input:checked, input.ea-switch-input:checked')->count() > 0;
        }

        if ($cell->matches('.field-country')) {
            return $this->extractCountry($cell);
        }

        return $this->extractDataFromElement($cell);
    }

    /**
     * @return non-empty-list<string>
     */
    protected function extractDatagridHeaders(): array
    {
        $datagridHeaders = $this->getClient()->getCrawler()->filter($this->mainContentSelector() . ' table>thead>tr>th');

        return Type\non_empty_vec(Type\string())->coerce(
            $datagridHeaders->each(
                static fn (Crawler $th): string => $th->text(normalizeWhitespace: true),
            ),
        );
    }

    /**
     * @return array<string, array<mixed>>
     */
    protected function extractGlobalActions(): array
    {
        $globalActions = $this->getClient()->getCrawler()->filter('.global-actions');
        if ($globalActions->count() === 0) {
            return [];
        }

        return $this->mapActions(
            $globalActions->children('[data-action-group-name], [data-action-name]'),
        );
    }

    /**
     * @param array<array-key, mixed> $urlParameters
     */
    private function assertListOfIds(array $urlParameters): void
    {
        $this->assertRequestGet($urlParameters);

        $rows = $this->getClient()->getCrawler()->filter($this->datagridRowSelector())->each(
            static fn (Crawler $row): string => $row->attr('data-id') ?? '',
        );

        $this->assertArrayMatchesExpectedJson($rows);
    }

    /**
     * @return array<mixed>|string
     */
    protected function extractDataFromElement(Crawler $elementToScrapeCrawler): array|string
    {
        if ($elementToScrapeCrawler->nodeName() === 'table') {
            return $elementToScrapeCrawler->filter('tr')->each(
                static function (Crawler $crawler): array {
                    return $crawler->filter('td')->each(
                        static function (Crawler $tdCrawler): string {
                            return $tdCrawler->text(normalizeWhitespace: true);
                        },
                    );
                },
            );
        }

        if ($elementToScrapeCrawler->nodeName() === 'ul') {
            return $elementToScrapeCrawler->filter('li')->each(
                static function (Crawler $crawler): string {
                    return $crawler->text(normalizeWhitespace: true);
                },
            );
        }

        if ($elementToScrapeCrawler->nodeName() === 'img') {
            return $elementToScrapeCrawler->extract(['src', 'alt']);
        }

        // we fall back on getting all text inside element
        return $elementToScrapeCrawler->text(normalizeWhitespace: true);
    }
}
