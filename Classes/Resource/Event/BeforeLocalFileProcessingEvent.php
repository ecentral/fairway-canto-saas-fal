<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Resource\Event;

use TYPO3\CMS\Core\Utility\PathUtility;

final class BeforeLocalFileProcessingEvent
{
    private const PREVIEW_IMAGE_FILE_EXTENSION = 'jpg';
    private const DEFAULT_IMAGE_FILE_EXTENSION = 'png';
    private ?string $sourcePath = null;
    private ?string $fileExtension = null;

    public function __construct(private array $fileData, private readonly string $scheme, private readonly bool $preview)
    {
    }

    public function getFileData(): array
    {
        return $this->fileData;
    }

    public function isForPreview(): bool
    {
        return $this->preview;
    }

    public function setSourcePath(string $sourcePath): void
    {
        $this->sourcePath = $sourcePath;
    }

    public function setFileExtension(string $fileExtension): void
    {
        $this->fileExtension = $fileExtension;
    }

    public function getSourcePath(): ?string
    {
        if ($this->sourcePath !== null) {
            return $this->sourcePath;
        }
        if ($this->isForPreview()) {
            return $this->fileData['url']['directUrlPreview'] ?? null;
        }
        if ($this->scheme === 'image' && !in_array($this->getFileExtension(), $GLOBALS['CANTO_SAAS_FAL']['IMAGE_TYPES'], true)) {
            $this->setFileExtension(self::DEFAULT_IMAGE_FILE_EXTENSION);
            return $this->fileData['url']['detail'] ?? null;
        }
        return $this->fileData['url']['directUrlOriginal'] ?? null;
    }

    public function getFileExtension(): string
    {
        if ($this->fileExtension !== null) {
            return $this->fileExtension;
        }
        if ($this->isForPreview()) {
            return self::PREVIEW_IMAGE_FILE_EXTENSION;
        }
        return PathUtility::pathinfo($this->fileData['name'], PATHINFO_EXTENSION);
    }
}
