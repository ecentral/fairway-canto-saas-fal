<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Command;

use Fairway\CantoSaasFal\Resource\Metadata\Extractor;
use Fairway\CantoSaasFal\Traits\ClearsCantoFileCacheTrait;
use Fairway\CantoSaasFal\Utility\CantoUtility;
use Fairway\CantoSaasFal\Utility\DriverUtility;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\ProcessedFileRepository;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\PathUtility;

final class UpdateImageAssetsUsedInFrontendCommand extends Command
{
    use ClearsCantoFileCacheTrait;

    private const BATCH_SIZE = 200;
    private const API_PAUSE_AFTER = 1000;
    private const API_PAUSE_SECONDS = 60;
    private const PROGRESS_EVERY = 100;

    private Extractor $metadataExtractor;
    private StorageRepository $storageRepository;

    public function __construct(
        Extractor $metadataExtractor,
        StorageRepository $storageRepository,
        FrontendInterface $cantoFileCache
    ) {
        $this->metadataExtractor = $metadataExtractor;
        $this->storageRepository = $storageRepository;
        $this->cantoFileCache = $cantoFileCache;
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setDescription('Update Referenced Metadata Files for all used canto assets.');
        $this->setHelp(
            <<<'EOF'
This command will pull down all metadata and override it analog to the definition in the backend.
It will also delete all processed files to these files
EOF
        );
    }

    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $cacheManager = GeneralUtility::makeInstance(CacheManager::class);
        $cantoFileRepository = GeneralUtility::makeInstance(\Fairway\CantoSaasFal\Domain\Repository\FileRepository::class);

        $processedFileRepository = GeneralUtility::makeInstance(ProcessedFileRepository::class);
        assert($processedFileRepository instanceof ProcessedFileRepository);

        $storageUids = array_map(
            static fn ($storage): int => $storage->getUid(),
            $this->storageRepository->findByStorageType(DriverUtility::getDriver()::DRIVER_NAME)
        );

        if ($storageUids === []) {
            $output->writeln('No Canto storages found.');
            return self::SUCCESS;
        }

        $processedCount = 0;
        $apiCounter = 0;
        $lastUid = 0;

        do {
            $fileRows = $this->fetchNextReferencedFileRows($storageUids, $lastUid, self::BATCH_SIZE);
            if ($fileRows === []) {
                break;
            }

            $resourceFactory = GeneralUtility::makeInstance(ResourceFactory::class);
            assert($resourceFactory instanceof ResourceFactory);

            foreach ($fileRows as $fileRow) {
                $lastUid = (int)$fileRow['uid'];

                try {
                    $file = $resourceFactory->getFileObject($lastUid, $fileRow);
                    assert($file instanceof File);

                    $fetchedDataForFile = $this->metadataExtractor->fetchDataForFile($file, false);
                    if (!isset($fetchedDataForFile['default'])) {
                        continue;
                    }

                    $modificationTime = $file->getModificationTime();
                    $newmtime = CantoUtility::buildTimestampFromCantoDate($fetchedDataForFile['default']['Date modified']);
                    if (!$this->shouldRefreshFile($file, $newmtime, $modificationTime)) {
                        continue;
                    }

                    $this->clearCantoCacheForFile($file);
                    $metaData = $this->metadataExtractor->extractMetaData($file);

                    if (isset($metaData['name']) && $metaData['name'] !== $file->getName()) {
                        $file->getStorage()->renameFile($file, $metaData['name']);
                    }

                    $cantoFileRepository->updateModificationDate($file->getUid(), $newmtime);
                    $file->getMetaData()->add($metaData)->save();

                    foreach ($processedFileRepository->findAllByOriginalFile($file) as $processedFile) {
                        $processedFile->delete(true);
                    }

                    ++$processedCount;
                    ++$apiCounter;

                    if ($processedCount % self::PROGRESS_EVERY === 0) {
                        $output->writeln(sprintf('Processed %d referenced Canto files...', $processedCount));
                    }

                    if ($apiCounter >= self::API_PAUSE_AFTER) {
                        $output->writeln(sprintf(
                            'Processed %d API requests, pausing for %d seconds...',
                            $apiCounter,
                            self::API_PAUSE_SECONDS
                        ));
                        sleep(self::API_PAUSE_SECONDS);
                        $apiCounter = 0;
                    }
                } catch (\Throwable $e) {
                    $output->writeln(sprintf(
                        'File UID %d failed: %s',
                        $lastUid,
                        $e->getMessage()
                    ));
                }

                unset($file, $metaData, $fetchedDataForFile);
            }

            unset($resourceFactory, $fileRows);
        } while (true);

        $cache = $cacheManager->getCache('pages');
        if ($cache !== null) {
            $cache->flush();
        }

        $output->writeln(sprintf('Finished. Processed %d referenced Canto files.', $processedCount));

        return self::SUCCESS;
    }

    /**
     * @param int[] $storageUids
     * @return array<int, array<string, mixed>>
     */
    private function fetchNextReferencedFileRows(array $storageUids, int $lastUid, int $limit): array
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)
            ->getQueryBuilderForTable('sys_file');

        $result = $queryBuilder
            ->select('sys_file.*')
            ->from('sys_file')
            ->innerJoin(
                'sys_file',
                'sys_file_reference',
                'sys_file_reference',
                $queryBuilder->expr()->eq('sys_file_reference.uid_local', 'sys_file.uid')
            )
            ->where(
                $queryBuilder->expr()->in(
                    'sys_file.storage',
                    $queryBuilder->createNamedParameter($storageUids, Connection::PARAM_INT_ARRAY)
                ),
                $queryBuilder->expr()->gt(
                    'sys_file.uid',
                    $queryBuilder->createNamedParameter($lastUid, Connection::PARAM_INT)
                ),
                $queryBuilder->expr()->eq(
                    'sys_file_reference.deleted',
                    $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)
                ),
                $queryBuilder->expr()->eq(
                    'sys_file_reference.hidden',
                    $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)
                )
            )
            ->groupBy('sys_file.uid')
            ->orderBy('sys_file.uid', 'ASC')
            ->setMaxResults($limit)
            ->executeQuery();

        return $result->fetchAllAssociative();
    }

    private function shouldRefreshFile(File $file, int $newModificationTime, int $currentModificationTime): bool
    {
        if ($newModificationTime > $currentModificationTime) {
            return true;
        }

        // PDFs often do not expose reliable width/height in the API response.
        // Rebuilding referenced PDFs ensures stale processed previews are removed
        // after local sizing fixes without requiring an upstream modified date change.
        return strtolower(PathUtility::pathinfo($file->getName(), PATHINFO_EXTENSION)) === 'pdf';
    }
}
