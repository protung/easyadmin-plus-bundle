<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Tests\Controller;

use Generator;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Protung\EasyAdminPlusBundle\Controller\BaseController;
use Protung\EasyAdminPlusBundle\Controller\BaseCrudController;
use Protung\EasyAdminPlusBundle\Controller\FileDownloads;
use SplFileInfo;
use stdClass;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Component\Translation\Translator;
use Symfony\Contracts\Translation\TranslatorInterface;

final class FileDownloadsTest extends TestCase
{
    /**
     * @return Generator<string, array{string, string}>
     */
    public static function dataProviderTestNamesTheDownload(): Generator
    {
        yield 'ascii' => ['report.pdf', 'attachment; filename=report.pdf'];

        yield 'spaces' => ['My report.pdf', 'attachment; filename="My report.pdf"'];

        yield 'other-characters' => [
            'Datenlöschbericht.pdf',
            "attachment; filename=Datenloschbericht.pdf; filename*=utf-8''Datenl%C3%B6schbericht.pdf",
        ];

        // the "ö" as an "o" and a combining diaeresis, like in the file names of macOS
        yield 'decomposed-characters' => [
            "Datenlo\u{308}schbericht.pdf",
            "attachment; filename=Datenloschbericht.pdf; filename*=utf-8''Datenl%C3%B6schbericht.pdf",
        ];

        yield 'slashes' => ['AN/2024\1.pdf', 'attachment; filename=AN-2024-1.pdf'];

        yield 'percent-sign' => ['50%.pdf', "attachment; filename=50-.pdf; filename*=utf-8''50%25.pdf"];

        yield 'control-characters' => ["re\tport\r\n\x7f.pdf", 'attachment; filename=re-port---.pdf'];

        // full-width slash, backslash and percent sign
        yield 'characters-transliterated-to-refused-ones' => [
            '1／2＼3％.pdf',
            "attachment; filename=1-2-3-.pdf; filename*=utf-8''1%EF%BC%8F2%EF%BC%BC3%EF%BC%85.pdf",
        ];

        // a private-use character
        yield 'characters-without-transliteration' => ["\u{E000}.pdf", "attachment; filename=\"?.pdf\"; filename*=utf-8''%EE%80%80.pdf"];
    }

    #[DataProvider('dataProviderTestNamesTheDownload')]
    public function testNamesTheDownload(string $fileName, string $expectedContentDisposition): void
    {
        self::assertSame($expectedContentDisposition, $this->download(__FILE__, $fileName)->headers->get('Content-Disposition'));
    }

    public function testSendsThePrivateFileAtAPath(): void
    {
        $response = $this->download(__FILE__, 'report.pdf');

        self::assertSame(__FILE__, $response->getFile()->getPathname());
        self::assertSame('application/pdf', $response->headers->get('Content-Type'));
        self::assertTrue($response->headers->hasCacheControlDirective('private'));
        self::assertFalse($response->headers->hasCacheControlDirective('public'));
    }

    public function testSendsAFileObject(): void
    {
        self::assertSame(__FILE__, $this->download(new SplFileInfo(__FILE__), 'report.pdf')->getFile()->getPathname());
    }

    public function testTranslatesTheName(): void
    {
        $translator = new Translator('en');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['report.file_name' => 'Report %number%.pdf'], 'en');
        $container = new Container();
        $container->set(TranslatorInterface::class, $translator);

        $controller = new /** @extends BaseCrudController<stdClass> */ class extends BaseCrudController {
            use FileDownloads;

            #[Override]
            public static function getEntityFqcn(): string
            {
                return stdClass::class;
            }

            public function downloadReport(): BinaryFileResponse
            {
                return $this->sendToDownload(
                    file: __FILE__,
                    fileName: new TranslatableMessage('report.file_name', ['%number%' => '2026/12']),
                    contentType: 'application/pdf',
                );
            }
        };
        $controller->setContainer($container);

        self::assertSame(
            'attachment; filename="Report 2026-12.pdf"',
            $controller->downloadReport()->headers->get('Content-Disposition'),
        );
    }

    private function download(string|SplFileInfo $file, string $fileName): BinaryFileResponse
    {
        $controller = new class extends BaseController {
            use FileDownloads;

            public function download(string|SplFileInfo $file, string $fileName): BinaryFileResponse
            {
                return $this->sendToDownload($file, $fileName, 'application/pdf');
            }
        };

        return $controller->download($file, $fileName);
    }
}
