<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Resource\Processing;

use TYPO3\CMS\Core\Resource\ProcessedFile;
use TYPO3\CMS\Core\Resource\ProcessedFileRepository;
use TYPO3\CMS\Core\Resource\Processing\TaskTypeRegistry;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final readonly class ProcessedFilePersister implements ProcessedFilePersisterInterface
{
    public function __construct(private ProcessedFileRepository $processedFileRepository)
    {
    }

    public function persist(ProcessedFile $processedFile, string $taskType, array $configuration): void
    {
        $task = GeneralUtility::makeInstance(TaskTypeRegistry::class)->getTaskForType(
            $taskType,
            $processedFile,
            $configuration
        );
        $this->processedFileRepository->add($processedFile, $task);
    }
}
