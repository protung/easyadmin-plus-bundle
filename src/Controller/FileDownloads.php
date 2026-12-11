<?php

declare(strict_types=1);

namespace Protung\EasyAdminPlusBundle\Controller;

use SplFileInfo;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\String\UnicodeString;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Downloads of files, for a controller extending one of the base controllers.
 */
trait FileDownloads
{
    abstract protected function translator(): TranslatorInterface;

    /**
     * Makes the browser download the file under the given name.
     * Characters that aren't allowed in the name, such as slashes, are replaced by dashes.
     */
    protected function sendToDownload(
        string|SplFileInfo $file,
        string|TranslatableInterface $fileName,
        string $contentType,
    ): BinaryFileResponse {
        $translatedName = $fileName instanceof TranslatableInterface ? $fileName->trans($this->translator()) : $fileName;

        // Replaces slashes, backslashes and control characters, such as line breaks and tabs.
        $name = new UnicodeString($translatedName)->replaceMatches('#[/\\\\\x00-\x1f\x7f]#', '-');

        // The name for browsers that only support ASCII.
        // It can't contain percent signs either, and converting a character to ASCII can add a slash again: "½" becomes "1/2".
        $asciiName = $name->ascii()->replaceMatches('#[/\\\\%]#', '-');

        return new BinaryFileResponse(
            $file,
            headers: [
                'Content-Type' => $contentType,
                'Content-Disposition' => HeaderUtils::makeDisposition(
                    HeaderUtils::DISPOSITION_ATTACHMENT,
                    $name->toString(),
                    $asciiName->toString(),
                ),
            ],
            public: false,
        );
    }
}
