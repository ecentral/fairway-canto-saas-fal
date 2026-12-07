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
use Fairway\CantoSaasFal\Utility\CantoUtility;
use Fairway\CantoSaasFal\Utility\DriverUtility;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Processing\LocalImageProcessor;
use TYPO3\CMS\Core\Resource\Processing\TaskInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\Imaging\GifBuilder;

/**
 * The TYPO3 v14 image processor no longer delegates preview generation to
 * a dedicated helper, so the Canto preview handling is implemented here.
 */
class CantoPreviewProcessorV14 extends LocalImageProcessor
{
    use PdfPreviewConfigurationTrait;

    public function __construct(private readonly CantoRepository $cantoRepository)
    {
    }

    public function canProcessTask(TaskInterface $task): bool
    {
        return $task->getName() === 'Preview'
            && $task->getSourceFile()->getStorage()->getDriverType() === DriverUtility::getDriver()::DRIVER_NAME
            && !CantoUtility::isMdcActivated($task->getSourceFile()->getStorage()->getConfiguration());
    }

    public function processTask(TaskInterface $task): void
    {
        $this->cantoRepository->initialize(
            $task->getSourceFile()->getStorage()->getUid(),
            $task->getSourceFile()->getStorage()->getConfiguration()
        );
        parent::processTask($task);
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
