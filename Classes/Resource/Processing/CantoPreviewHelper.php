<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Resource\Processing;

use Exception;
use Fairway\CantoSaasFal\Resource\Repository\CantoRepository;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Processing\LocalPreviewHelper;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\Imaging\GifBuilder;

class CantoPreviewHelper extends LocalPreviewHelper
{
    use PdfPreviewConfigurationTrait;

    protected CantoRepository $cantoRepository;

    public function setCantoRepository(CantoRepository $cantoRepository): void
    {
        $this->cantoRepository = $cantoRepository;
    }

    protected function generatePreviewFromFile(File $file, array $configuration, string $targetFilePath): array
    {
        try {
            $tempFile = $this->cantoRepository->getFileForLocalProcessing($file->getIdentifier(), true);
        } catch (Exception) {
            // Create a default image
            $gifBuilder = GeneralUtility::makeInstance(GifBuilder::class);
            $gifBuilder->getTemporaryImageWithText(
                $targetFilePath,
                'Not imagefile!',
                'No ext!',
                $file->getName()
            );
            return [
                'filePath' => $targetFilePath,
            ];
        }

        $configuration = $this->normalizePdfPreviewConfiguration($file, $tempFile, $configuration);
        $processedImagePath = $this->generatePreviewFromLocalFile($tempFile, $configuration, $targetFilePath);
        GeneralUtility::unlink_tempfile($tempFile);
        return $processedImagePath;
    }
}
