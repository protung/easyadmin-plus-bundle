<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Tests\Test\Controller;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Protung\EasyAdminPlusBundle\Test\Controller\AdminControllerWebTestCase;
use Protung\EasyAdminPlusBundle\Test\Controller\CustomActionTestCase;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Controller\ReportCrudController;
use Protung\EasyAdminPlusBundle\Tests\Test\TestApplication\Entity\Report;
use Symfony\Component\DomCrawler\Crawler;

/**
 * @template-extends CustomActionTestCase<Report, ReportCrudController>
 */
#[CoversClass(AdminControllerWebTestCase::class)]
final class FormErrorsMappingTest extends CustomActionTestCase
{
    #[Override]
    protected function controllerUnderTest(): string
    {
        return ReportCrudController::class;
    }

    #[Override]
    protected function actionName(): string
    {
        return 'download';
    }

    #[Override]
    protected function entityIdUnderTest(): int
    {
        return 1;
    }

    public function testMapsTheErrorsOfEachFieldAndOfTheForm(): void
    {
        $crawler = new Crawler(
            <<<'HTML'
                <form name="Report" method="post">
                    <div class="invalid-feedback">The report is locked.</div>
                    <div class="form-widget">
                        <input name="Report[name]">
                        <div class="invalid-feedback">The name is too short.</div>
                        <div class="invalid-feedback">The name is taken.</div>
                    </div>
                    <div class="form-widget"><input name="Report[status]"></div>
                    <div class="form-widget">
                        <input name="Report[period][from]">
                        <div class="invalid-feedback">The period is over.</div>
                    </div>
                    <div class="form-widget"><input name="Report[period][to]"></div>
                    <div class="form-widget">
                        <input name="Report[lines][0][amount]">
                        <div class="invalid-feedback">The amount is too high.</div>
                    </div>
                    <input type="hidden" name="Report[_token]">
                </form>
                HTML,
            'http://localhost/',
        );

        self::assertSame(
            [
                0 => 'The report is locked.',
                'name' => ['The name is too short.', 'The name is taken.'],
                'status' => [],
                'period' => ['from' => ['The period is over.'], 'to' => []],
                'lines' => [['amount' => ['The amount is too high.']]],
                '_token' => [],
            ],
            $this->mapErrors($crawler, $crawler->filter('form')->form()),
        );
    }
}
