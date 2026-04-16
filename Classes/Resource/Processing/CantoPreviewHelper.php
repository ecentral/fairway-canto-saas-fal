<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Resource\Processing;

use Fairway\CantoSaasFal\Resource\Repository\CantoRepository;
use TYPO3\CMS\Core\Imaging\GraphicalFunctions;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Processing\LocalPreviewHelper;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\PathUtility;

class CantoPreviewHelper extends LocalPreviewHelper
{
    protected CantoRepository $cantoRepository;

    public function setCantoRepository(CantoRepository $cantoRepository): void
    {
        $this->cantoRepository = $cantoRepository;
    }

    protected function generatePreviewFromFile(File $file, array $configuration, string $targetFilePath): array
    {
        try {
            $tempFile = $this->cantoRepository->getFileForLocalProcessing($file->getIdentifier(), true);
        } catch (\Exception $e) {
            // Create a default image
            $graphicalFunctions = GeneralUtility::makeInstance(GraphicalFunctions::class);
            $graphicalFunctions->getTemporaryImageWithText(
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

    private function normalizePdfPreviewConfiguration(File $file, string $previewFile, array $configuration): array
    {
        if (strtolower(PathUtility::pathinfo($file->getName(), PATHINFO_EXTENSION)) !== 'pdf') {
            return $configuration;
        }

        $imageDimensions = @getimagesize($previewFile);
        if (!is_array($imageDimensions) || empty($imageDimensions[0]) || empty($imageDimensions[1])) {
            return $configuration;
        }

        $sourceWidth = (int)$imageDimensions[0];
        $sourceHeight = (int)$imageDimensions[1];
        $targetWidth = (int)($configuration['width'] ?? 0);
        $targetHeight = (int)($configuration['height'] ?? 0);

        if ($targetWidth > 0 && $targetHeight > 0) {
            $scale = min($targetWidth / $sourceWidth, $targetHeight / $sourceHeight);
            $configuration['width'] = max(1, (int)floor($sourceWidth * $scale));
            $configuration['height'] = max(1, (int)floor($sourceHeight * $scale));
            return $configuration;
        }

        if ($targetWidth > 0) {
            $configuration['height'] = max(1, (int)floor($sourceHeight * ($targetWidth / $sourceWidth)));
            return $configuration;
        }

        if ($targetHeight > 0) {
            $configuration['width'] = max(1, (int)floor($sourceWidth * ($targetHeight / $sourceHeight)));
        }

        return $configuration;
    }
}
