# EasyAdmin Plus Bundle

Extensions for [EasyAdmin](https://github.com/EasyCorp/EasyAdminBundle): DTO-backed CRUD controllers, entity and JSON fields, an enum filter, menu item matchers, and PHPUnit test cases for dashboards and CRUD actions.

[![Build](https://github.com/protung/easyadmin-plus-bundle/actions/workflows/build.yml/badge.svg?branch=1.x)](https://github.com/protung/easyadmin-plus-bundle/actions/workflows/build.yml?query=branch%3A1.x)

[![Latest Stable Version](https://poser.pugx.org/protung/easyadmin-plus-bundle/v/stable)](https://packagist.org/packages/protung/easyadmin-plus-bundle)
[![Total Downloads](https://poser.pugx.org/protung/easyadmin-plus-bundle/downloads)](https://packagist.org/packages/protung/easyadmin-plus-bundle)

## Installation

Require using composer:

```shell
$ composer require protung/easyadmin-plus-bundle
```

Symfony Flex registers the bundle. Without Flex, add it to `config/bundles.php`:

```php
return [
    // ...
    Protung\EasyAdminPlusBundle\ProtungEasyAdminPlusBundle::class => ['all' => true],
    // ...
];
```

## Confirmation modal with a title and a body

Since EasyAdmin 5.7, a custom message passed to `askConfirmation()` is shown as body text and the modal's title is hidden, while the delete confirmation keeps a title and a description. To give another action's confirmation a title and a body like the delete one's, pass a `ConfirmationModal`:

```php
use Protung\EasyAdminPlusBundle\Action\ConfirmationModal;

use function Symfony\Component\Translation\t;

Action::new('close')
    ->linkToCrudAction('close')
    ->askConfirmation(new ConfirmationModal(t('close.confirmation_modal.title'), t('close.confirmation_modal.content')));
```

A label for the confirmation button can still be passed as `askConfirmation()`'s second argument. Before EasyAdmin 5.7, and for the delete action, the title and the body are shown joined as a single message. Batch actions keep EasyAdmin's batch confirmation.

Since EasyAdmin 5.10, `askConfirmation()` also takes a closure, which EasyAdmin calls for each entity. It can return a `ConfirmationModal` too, which is shown the same way:

```php
Action::new('close')
    ->linkToCrudAction('close')
    ->askConfirmation(static fn (Order $order): ConfirmationModal|false => $order->isOpen()
        ? new ConfirmationModal(t('close.confirmation_modal.title'), t('close.confirmation_modal.content'))
        : false);
```

## Applying a callback to all actions

`ActionsWalker::applyToAllActions($actions, $apply)` calls `$apply` with every action of every page, and passes an action group as a whole, without opening it. Outside a controller, an `ActionsExtensionInterface` for example can use it. In a controller extending `BaseCrudController`, it is `$this->applyToAllActions()`.

## Downloading a file

The trait `FileDownloads` gives a controller that extends one of the base controllers a `sendToDownload()` method. The name of the download can be a translatable message and can contain any character; the ones that aren't allowed in it, such as slashes, are replaced:

```php
use Protung\EasyAdminPlusBundle\Controller\FileDownloads;

final class InvoiceCrudController extends BaseCrudController
{
    use FileDownloads;

    /** @param AdminContext<Invoice> $context */
    public function download(AdminContext $context): Response
    {
        $invoice = $context->getEntity()->getInstance();

        return $this->sendToDownload(
            file: $this->invoicePdfs->pathOf($invoice), // or an SplFileInfo
            fileName: t('invoice.file_name', ['%number%' => $invoice->number()]),
            contentType: 'application/pdf',
        );
    }
}
```

## PHPStan stubs for EasyAdmin

`phpstan/extension.neon` holds stubs that refine EasyAdmin's types where they are missing or too narrow for code that uses it. Include it in your PHPStan configuration, together with the extension of [phpstan/phpstan-symfony](https://github.com/phpstan/phpstan-symfony), whose stubs declare `FormBuilderInterface` and `AbstractController`:

```neon
includes:
    - vendor/phpstan/phpstan-symfony/extension.neon
    - vendor/protung/easyadmin-plus-bundle/phpstan/extension.neon
```

They give:

- the context of an `ActionsExtensionInterface` as `AdminContext<*>`, and the entity of `FilterInterface::apply()` as `EntityDto<*>` instead of `EntityDto<object>`, which refuses the DTO of a specific entity;
- the controller of `CrudDto` as `class-string<CrudControllerInterface<*>>`, which since EasyAdmin 5.13 is `CrudControllerInterface<object>` and refuses a specific controller;
- the dashboard of `AdminContextInterface::getDashboardControllerFqcn()` as a class-string;
- before EasyAdmin 5.13, the types of the items of `FieldCollection` and `FilterCollection` and the type of the form builders of `CrudControllerInterface`, and on EasyAdmin 4 the type of the context of `AbstractCrudController::getRedirectResponseAfterSave()`;
- the default of the template of `AdminContext`, `AdminContextInterface` and `EntityDto` that EasyAdmin 5.13 added, also on the versions before;
- the setters of EasyAdmin's `FieldTrait` on `FieldInterface`: `setPermission()`, the ones that show or hide the field on a page (`hideOnDetail()`, `hideOnForm()`, `hideOnIndex()`, `hideWhenCreating()`, `hideWhenUpdating()`, `onlyOnDetail()`, `onlyOnForms()`, `onlyOnIndex()`, `onlyWhenCreating()`, `onlyWhenUpdating()`), the form ones (`setRequired()`, `setDisabled()`, `setEmptyData()`, `setHelp()`, `setFormType()`, `setFormTypeOption()`, `setFormTypeOptions()`, `setFormTypeOptionIfNotSet()`, `setCustomOption()`, `setCustomOptions()`) and `setColumns()`. Every field of EasyAdmin uses the trait, but a field of your own that implements the interface without it doesn't have them.

PHPStan only resolves the classes a stub names if some stub declares them, so the extension also has empty stubs of the other EasyAdmin classes these refer to and of Symfony's `Expression` and `TranslatableInterface`. Remove your own stubs of any class the extension stubs: PHPStan refuses a class declared twice.

## License

This package is licensed using the MIT License.

Please have a look at [`LICENSE.md`](LICENSE.md).
