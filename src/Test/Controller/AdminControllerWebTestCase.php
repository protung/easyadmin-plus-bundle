<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Test\Controller;

use DOMElement;
use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Controller\CrudControllerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Controller\DashboardControllerInterface;
use Override;
use Psl\Dict;
use Psl\Iter;
use Psl\Str;
use Psl\Type;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\DomCrawler\Field\FormField;
use Symfony\Component\DomCrawler\Form;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

use function array_merge;
use function is_array;
use function iterator_to_array;

/**
 * @template TCrudController of CrudControllerInterface
 */
abstract class AdminControllerWebTestCase extends AdminWebTestCase
{
    /**
     * @return class-string<TCrudController>
     */
    abstract protected function controllerUnderTest(): string;

    /**
     * @return non-empty-string
     */
    abstract protected function actionName(): string;

    protected static function easyAdminRoutePath(): string
    {
        return '/admin';
    }

    protected function mainContentSelector(): string
    {
        return '#main';
    }

    /**
     * @param array<array-key, mixed> $urlParameters              With pretty URLs, an entry named like a route placeholder fills it.
     * @param positive-int            $expectedResponseStatusCode
     */
    protected function assertRequestGet(
        array $urlParameters = [],
        int $expectedResponseStatusCode = Response::HTTP_OK,
    ): Crawler {
        $crawler = $this->getClient()->request(Request::METHOD_GET, $this->prepareAdminUrl($urlParameters));

        self::assertResponseStatusCode($this->getClient()->getResponse(), $expectedResponseStatusCode);

        return $crawler;
    }

    /**
     * With pretty URLs, the {@see EA::CRUD_CONTROLLER_FQCN} and {@see EA::CRUD_ACTION} entries select the route,
     * an entry named like a placeholder of that route (in its path or in its host) fills it,
     * taking precedence over the same placeholder from {@see prepareAdminUrlRouteParameters()},
     * and all the other entries are added to the query string.
     * With legacy URLs, all the entries are added to the query string.
     *
     * @param array<array-key, mixed> $urlParameters
     */
    protected function prepareAdminUrl(array $urlParameters, string|null $fragment = null): string
    {
        if (! static::usePrettyUrls()) {
            return $this->prepareLegacyAdminUrl($urlParameters, $fragment);
        }

        // when using pretty URLs every action has its own route, so an explicitly requested CRUD controller or action
        // selects the route to generate instead of being passed along as a query parameter.
        $crudControllerFqcn = $this->controllerUnderTest();
        if (Iter\contains_key($urlParameters, EA::CRUD_CONTROLLER_FQCN)) {
            $crudControllerFqcn = Type\class_string(CrudControllerInterface::class)->assert($urlParameters[EA::CRUD_CONTROLLER_FQCN]);
            unset($urlParameters[EA::CRUD_CONTROLLER_FQCN]);
        }

        $actionName = $this->actionName();
        if (Iter\contains_key($urlParameters, EA::CRUD_ACTION)) {
            $actionName = Type\non_empty_string()->assert($urlParameters[EA::CRUD_ACTION]);
            unset($urlParameters[EA::CRUD_ACTION]);
        }

        return $this->generateAdminPrettyUrl(
            dashboardFqcn: $this->dashboardControllerFqcn(),
            crudControllerFqcn: $crudControllerFqcn,
            actionName: $actionName,
            routeParameters: $this->prepareAdminUrlRouteParameters(),
            urlParameters: $urlParameters,
            fragment: $fragment,
        );
    }

    /**
     * @param array<array-key, mixed> $urlParameters
     */
    protected function prepareLegacyAdminUrl(array $urlParameters, string|null $fragment = null): string
    {
        return static::easyAdminRoutePath() . '?' . $this->prepareAdminUrlQueryParameters($urlParameters) . ($fragment ?? '');
    }

    /**
     * The route parameters of the pretty URLs, for the placeholders the URL parameters given to a helper leave out.
     *
     * @return array<array-key, mixed>
     */
    protected function prepareAdminUrlRouteParameters(): array
    {
        return [];
    }

    /** @return class-string<DashboardControllerInterface>|null */
    protected function dashboardControllerFqcn(): string|null
    {
        return null;
    }

    /**
     * @param array<array-key, mixed> $queryParameters
     */
    #[Override]
    protected function prepareAdminUrlQueryParameters(array $queryParameters): string
    {
        if (! static::usePrettyUrls()) {
            $queryParameters[EA::CRUD_CONTROLLER_FQCN] ??= $this->controllerUnderTest();
            $queryParameters[EA::CRUD_ACTION]          ??= $this->actionName();
        }

        return parent::prepareAdminUrlQueryParameters($queryParameters);
    }

    /**
     * @return array<array-key, mixed>
     */
    protected function mapErrors(Crawler $crawler, Form $form): array
    {
        $formName = $form->getFormNode()->getAttribute('name');

        $fields = $form->get($formName);

        $fieldErrors = $this->mapFieldsErrors($crawler, $fields);

        $flatFieldErrors = $this->flattenFieldErrors($fieldErrors);

        $genericErrors = $crawler->filter('.invalid-feedback')->reduce(
            static fn (Crawler $crawler): bool => ! Iter\contains($flatFieldErrors, $crawler->getNode(0)),
        );

        return array_merge(
            $genericErrors->extract(['_text']),
            $this->extractFieldErrorsTexts($fieldErrors),
        );
    }

    /**
     * @param array<DOMElement>|array<array<DOMElement>> $fieldErrors
     *
     * @return array<DOMElement>
     */
    private function flattenFieldErrors(array $fieldErrors): array
    {
        $flattenErrors = [];
        foreach ($fieldErrors as $element) {
            if (is_array($element)) {
                $flattenErrors = array_merge($flattenErrors, $this->flattenFieldErrors($element));
            } else {
                $flattenErrors[] = $element;
            }
        }

        return $flattenErrors;
    }

    /**
     * @param array<DOMElement>|array<array<DOMElement>> $fieldErrors
     *
     * @return array<array-key, mixed>
     */
    private function extractFieldErrorsTexts(array $fieldErrors): array
    {
        return Dict\map(
            $fieldErrors,
            /**
             * @param array<DOMElement>|DOMElement $element
             */
            function (DOMElement|array $element) {
                if (is_array($element)) {
                    return $this->extractFieldErrorsTexts($element);
                }

                return $element->textContent;
            },
        );
    }

    /**
     * @param FormField|array<array-key, FormField>|array<array-key, array<array-key, FormField>> $fields
     *
     * @return array<array-key, mixed>
     */
    protected function mapFieldsErrors(Crawler $crawler, FormField|array $fields): array
    {
        if ($fields instanceof FormField) {
            $currentFormWidget = $crawler
                ->filter(Str\format('input[name="%1$s"],select[name="%1$s"],select[name="%1$s[]"],textarea[name="%1$s"]', $fields->getName()))
                ->closest('.form-widget');

            if ($currentFormWidget === null) {
                return [];
            }

            return iterator_to_array($currentFormWidget->filter('.invalid-feedback'));
        }

        return Dict\map(
            $fields,
            /**
             * @param FormField|array<array-key, FormField> $fields
             */
            fn (FormField|array $fields): array => $this->mapFieldsErrors($crawler, $fields),
        );
    }

    /**
     * Extracts the name and the flag of the first country in the value of a country field.
     *
     * @return array{name: string, flag: string}
     */
    protected function extractCountry(Crawler $countryValue): array
    {
        // Since EasyAdmin 5.10, the name next to the flag has an element of its own.
        $name = $countryValue->filter('.country-flag-name');
        if ($name->count() === 0) {
            $name = $countryValue->filter('span');
        }

        return [
            'name' => $name->innerText(),
            'flag' => $countryValue->filter('span svg.country-flag title')->innerText(),
        ];
    }

    /**
     * The actions and the action groups inside the given elements, at any depth, but not the actions of a group, which
     * {@see mapActionGroup()} maps. An action rendered as a form has its name on the button inside the form, and the
     * actions of a row of a list shown as a dropdown are nested in its menu, which doesn't show the names of the groups,
     * so their actions come out one by one.
     */
    protected function filterActions(Crawler $container): Crawler
    {
        return $container->filterXPath('descendant::*[(@data-action-group-name or @data-action-name) and not(ancestor::*[@data-action-group-name])]');
    }

    /**
     * Maps each action by its name, see {@see mapAction()}, and each action group by its name, see {@see mapActionGroup()}.
     *
     * @return array<string, array<mixed>>
     */
    protected function mapActions(Crawler $actionsCrawler): array
    {
        return Dict\from_entries(
            Type\vec(Type\shape([0 => Type\non_empty_string(), 1 => Type\mixed_dict()]))->coerce(
                $actionsCrawler->each(
                    fn (Crawler $crawler): array => $crawler->attr('data-action-group-name') !== null
                        ? [
                            Type\non_empty_string()->assert($crawler->attr('data-action-group-name')),
                            $this->mapActionGroup($crawler),
                        ]
                        : [
                            Type\non_empty_string()->assert($crawler->attr('data-action-name')),
                            $this->mapAction($crawler),
                        ],
                ),
            ),
        );
    }

    /**
     * Maps an action to its title and URL, and to its confirmation when it asks for one.
     *
     * The title is its label, else its title attribute. An action holding several labels, such as one rendering a small
     * form of checkboxes, is titled by the list of them, which its text would run together. The confirmation holds the
     * texts of the modal EasyAdmin shows, each null when the modal doesn't have it.
     *
     * @return array{
     *     title: string|non-empty-list<string>,
     *     url: string|null,
     *     action_confirmation?: array{title: string|null, message: string|null, content: string|null, button_label: string|null},
     * }
     */
    protected function mapAction(Crawler $action): array
    {
        $mappedAction = [
            'title' => $this->extractActionTitle($action),
            'url' => $action->attr('href'),
        ];

        if ($action->attr('data-action-confirmation') !== null) {
            $mappedAction['action_confirmation'] = [
                'title' => $action->attr('data-action-confirmation-title'),
                'message' => $action->attr('data-action-confirmation-message'),
                'content' => $action->attr('data-action-confirmation-content'),
                'button_label' => $action->attr('data-action-confirmation-button'),
            ];
        }

        return $mappedAction;
    }

    /** @return string|non-empty-list<string> */
    private function extractActionTitle(Crawler $action): string|array
    {
        $labels = $action->filter('label');
        if ($labels->count() > 1) {
            return Type\non_empty_vec(Type\string())->coerce(
                $labels->each(
                    static fn (Crawler $label): string => $label->text(normalizeWhitespace: true),
                ),
            );
        }

        $text = $action->text(normalizeWhitespace: true);

        return $text !== '' ? $text : $action->attr('title') ?? '';
    }

    /**
     * Maps an action group like an action, with the actions of its dropdown inside it.
     *
     * The URL is the one of its main action, so null without one. The title is the label of its main action,
     * else the title attribute of its main action, else the label of the group, which only a group without main action
     * shows, else null.
     *
     * @return array{title: string|null, url: string|null, dropdown_actions: array<string, array<mixed>>}
     */
    protected function mapActionGroup(Crawler $actionGroup): array
    {
        $mainAction = $actionGroup->filter('[data-action-group-name-main-action]');

        return [
            'title' => $this->extractActionGroupTitle($actionGroup, $mainAction),
            'url' => $mainAction->count() > 0 ? $mainAction->attr('href') : null,
            'dropdown_actions' => $this->mapActions($actionGroup->filter('.dropdown-menu .dropdown-item[data-action-name]')),
        ];
    }

    private function extractActionGroupTitle(Crawler $actionGroup, Crawler $mainAction): string|null
    {
        if ($mainAction->count() > 0) {
            $label = $mainAction->text(normalizeWhitespace: true);
            if ($label !== '') {
                return $label;
            }

            $title = $mainAction->attr('title');
            if ($title !== null && $title !== '') {
                return $title;
            }
        }

        // the toggle of a split button only holds the visually hidden "Toggle dropdown", the one of a group without
        // main action holds the label of the group.
        $toggle = $actionGroup->children('.dropdown-toggle:not(.dropdown-toggle-split)');
        if ($toggle->count() > 0) {
            $label = $toggle->text(normalizeWhitespace: true);
            if ($label !== '') {
                return $label;
            }
        }

        return null;
    }

    protected function assertPageTitle(string $expectedPageTitle): void
    {
        $title = $this->getClient()->getCrawler()->filter('h1.title');

        self::assertCount(1, $title);
        self::assertSame($expectedPageTitle, $title->text(normalizeWhitespace: true));
    }

    /**
     * @param class-string<CrudControllerInterface> $crudControllerFqcn
     * @param non-empty-string                      $actionName
     * @param array<array-key, mixed>               $redirectUrlParameters With pretty URLs, an entry named like a route placeholder fills it.
     */
    protected function assertResponseRedirectsToCrudController(
        string $crudControllerFqcn,
        string $actionName,
        string|int|null $entityId = null,
        array $redirectUrlParameters = [],
        string|null $fragment = null,
    ): void {
        $redirectUrlParameters[EA::CRUD_CONTROLLER_FQCN] ??= $crudControllerFqcn;
        $redirectUrlParameters[EA::CRUD_ACTION]          ??= $actionName;

        if ($entityId !== null) {
            $redirectUrlParameters[EA::ENTITY_ID] = $entityId;
        }

        $this->assertResponseIsRedirect($redirectUrlParameters, $fragment);
    }

    /**
     * @param array<array-key, mixed> $redirectUrlParameters With pretty URLs, an entry named like a route placeholder fills it.
     */
    protected function assertResponseIsRedirect(array $redirectUrlParameters, string|null $fragment = null): void
    {
        $expectedRedirectUrl = $this->prepareAdminUrl($redirectUrlParameters, $fragment);

        // the URL of a route on another host than the current one is generated with that host, without the scheme.
        $expectedRedirectUrl = Str\starts_with($expectedRedirectUrl, '//')
            ? 'http:' . $expectedRedirectUrl
            : 'http://' . static::serverHost() . $expectedRedirectUrl;

        self::assertResponseRedirectsToUrl($this->getClient()->getResponse(), $expectedRedirectUrl);
    }

    protected function getAdminContextFromLastRequest(): AdminContext
    {
        $context = $this->getClient()->getRequest()->attributes->get(EA::CONTEXT_REQUEST_ATTRIBUTE);
        if (! $context instanceof AdminContext) {
            throw new RuntimeException('Admin context was not stored in the request.');
        }

        return $context;
    }
}
