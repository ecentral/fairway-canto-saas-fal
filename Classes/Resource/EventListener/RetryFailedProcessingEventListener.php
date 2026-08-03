<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Resource\EventListener;

use Fairway\CantoSaasFal\Resource\Repository\CantoRepository;
use Fairway\CantoSaasFal\Utility\CantoUtility;
use Fairway\CantoSaasFal\Utility\DriverUtility;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Resource\Event\BeforeFileProcessingEvent;
use TYPO3\CMS\Core\Resource\ProcessedFile;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Retries image processing that previously failed and got pinned.
 *
 * When Canto is temporarily unreachable, processing of e.g. a PDF preview
 * falls back to "use the original file". TYPO3 persists that decision as a
 * processed file record with an empty identifier and never processes the
 * file again - it stays broken even after Canto has recovered, and flushing
 * caches does not help because sys_file_processedfile is not a cache.
 *
 * For non-image files of a Canto storage such a record is never a valid
 * result (the original of a PDF cannot serve as an <img> source), so it is
 * discarded here and processing is retried within the same request.
 */
final class RetryFailedProcessingEventListener
{
    public function __invoke(BeforeFileProcessingEvent $event): void
    {
        $processedFile = $event->getProcessedFile();
        $originalFile = $processedFile->getOriginalFile();

        if ($originalFile->getStorage()->getDriverType() !== DriverUtility::getDriver()::DRIVER_NAME) {
            return;
        }
        if (!in_array($event->getTaskType(), [ProcessedFile::CONTEXT_IMAGEPREVIEW, ProcessedFile::CONTEXT_IMAGECROPSCALEMASK], true)) {
            return;
        }
        // Images may legitimately be delivered as their original file.
        if (in_array($originalFile->getMimeType(), CantoRepository::IMAGE_MIME_TYPE, true)) {
            return;
        }
        // With MDC enabled processing is delegated to an external URL - do not interfere.
        if (CantoUtility::isMdcActivated($originalFile->getStorage()->getConfiguration())) {
            return;
        }
        // Only act on persisted "uses original file" results of earlier, failed runs.
        if ($processedFile->getUid() <= 0 || !$processedFile->usesOriginalFile()) {
            return;
        }

        // ProcessedFile::delete() never removes the database row of a
        // "uses original file" record, so it has to be removed directly.
        GeneralUtility::makeInstance(ConnectionPool::class)
            ->getConnectionForTable('sys_file_processedfile')
            ->delete('sys_file_processedfile', ['uid' => $processedFile->getUid()]);

        $event->setProcessedFile(
            GeneralUtility::makeInstance(
                ProcessedFile::class,
                $originalFile,
                $event->getTaskType(),
                $event->getConfiguration()
            )
        );
    }
}
