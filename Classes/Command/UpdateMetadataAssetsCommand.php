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
use Fairway\CantoSaasFal\Utility\DriverUtility;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\ProcessedFileRepository;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class UpdateMetadataAssetsCommand extends Command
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
        $this->setDescription('Update Metadata for all integrated canto assets.');
        $this->setHelp(
            <<<'EOF'
This command will pull down all metadata and override it analog to the definition in the backend.
It will also delete all processed files to these files
EOF
        );
    }

    public function execute(InputInterface $input, OutputInterface $output): int
    {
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
            $fileRows = $this->fetchNextFileRows($storageUids, $lastUid, self::BATCH_SIZE);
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

                    $this->clearCantoCacheForFile($file);

                    $metaData = $this->metadataExtractor->extractMetaData($file);
                    if ($metaData === []) {
                        continue;
                    }

                    $file->getMetaData()->add($metaData)->save();

                    foreach ($processedFileRepository->findAllByOriginalFile($file) as $processedFile) {
                        $processedFile->delete(true);
                    }

                    ++$processedCount;
                    ++$apiCounter;

                    if ($processedCount % self::PROGRESS_EVERY === 0) {
                        $output->writeln(sprintf('Processed %d Canto files...', $processedCount));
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

                unset($file, $metaData);
            }

            unset($resourceFactory, $fileRows);
        } while (true);

        $output->writeln(sprintf('Finished. Processed %d Canto files.', $processedCount));

        return self::SUCCESS;
    }

    /**
     * @param int[] $storageUids
     * @return array<int, array<string, mixed>>
     */
    private function fetchNextFileRows(array $storageUids, int $lastUid, int $limit): array
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)
            ->getQueryBuilderForTable('sys_file');

        $result = $queryBuilder
            ->select('*')
            ->from('sys_file')
            ->where(
                $queryBuilder->expr()->in(
                    'storage',
                    $queryBuilder->createNamedParameter($storageUids, Connection::PARAM_INT_ARRAY)
                ),
                $queryBuilder->expr()->gt(
                    'uid',
                    $queryBuilder->createNamedParameter($lastUid, Connection::PARAM_INT)
                )
            )
            ->orderBy('uid', 'ASC')
            ->setMaxResults($limit)
            ->executeQuery();

        return $result->fetchAllAssociative();
    }
}
