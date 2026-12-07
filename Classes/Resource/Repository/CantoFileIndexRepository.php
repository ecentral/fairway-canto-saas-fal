<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Resource\Repository;

use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Resource\Index\FileIndexRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

readonly class CantoFileIndexRepository extends FileIndexRepository
{
    protected const TABLE_NAME = 'sys_file';
    protected array $fieldsWithTableNamePrefix;

    public function __construct(
        private EventDispatcherInterface $eventDispatcher,
        private ConnectionPool $connectionPool,
    ) {
        parent::__construct($eventDispatcher, $connectionPool);
        $this->fieldsWithTableNamePrefix = array_map(
            fn ($fieldName) => sprintf('%s.%s', self::TABLE_NAME, $fieldName),
            self::FIELDS
        );
    }

    public function findByFolder(Folder $folder): array
    {
        /** @var QueryBuilder $queryBuilder */
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)
            ->getQueryBuilderForTable(self::TABLE_NAME);

        $result = $queryBuilder
            ->select(...$this->fieldsWithTableNamePrefix)
            ->from(self::TABLE_NAME)
            ->leftJoin(
                self::TABLE_NAME,
                'sys_file_canto_album',
                'sys_file_canto_album',
                $queryBuilder->expr()->eq(
                    self::TABLE_NAME . '.uid',
                    $queryBuilder->quoteIdentifier('sys_file_canto_album.file')
                )
            )
            ->where(
                $queryBuilder->expr()->eq(
                    'sys_file_canto_album.album',
                    $queryBuilder->createNamedParameter($folder->getIdentifier())
                ),
                $queryBuilder->expr()->eq(
                    self::TABLE_NAME . '.storage',
                    $queryBuilder->createNamedParameter($folder->getStorage()->getUid(), Connection::PARAM_INT)
                )
            )
            ->groupBy(self::TABLE_NAME . '.uid')
            ->executeQuery();

        $resultRows = [];
        if (method_exists($result, 'fetchAssociative')) {
            while ($row = $result->fetchAssociative()) {
                $resultRows[$row['identifier']] = $row;
            }
        }

        return $resultRows;
    }

    /**
     * @param Folder[] $folders
     * @param bool $includeMissing
     * @param string $fileName
     */
    public function findByFolders(array $folders, bool $includeMissing = true, $fileName = null): array
    {
        $storageUids = [];
        $folderIdentifiers = [];

        foreach ($folders as $folder) {
            if (!$folder instanceof Folder) {
                continue;
            }

            $storageUids[] = (int)$folder->getStorage()->getUid();
            $folderIdentifiers[] = $folder->getIdentifier();
        }

        $storageUids = array_unique($storageUids);
        $folderIdentifiers = array_unique($folderIdentifiers);

        /** @var QueryBuilder $queryBuilder */
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)
            ->getQueryBuilderForTable(self::TABLE_NAME);

        $queryBuilder
            ->select(...$this->fieldsWithTableNamePrefix)
            ->from(self::TABLE_NAME)
            ->leftJoin(
                self::TABLE_NAME,
                'sys_file_canto_album',
                'sys_file_canto_album',
                $queryBuilder->expr()->eq(
                    self::TABLE_NAME . '.uid',
                    $queryBuilder->quoteIdentifier('sys_file_canto_album.file')
                )
            )
            ->where(
                $queryBuilder->expr()->in(
                    'sys_file_canto_album.album',
                    $queryBuilder->createNamedParameter($folderIdentifiers, Connection::PARAM_STR_ARRAY)
                ),
                $queryBuilder->expr()->in(
                    'storage',
                    $queryBuilder->createNamedParameter($storageUids, Connection::PARAM_INT_ARRAY)
                )
            )
            ->groupBy(self::TABLE_NAME . '.uid');

        if (isset($fileName)) {
            $nameParts = str_getcsv($fileName, ' ', escape: '\\');
            foreach ($nameParts as $part) {
                $part = trim($part);
                if ($part !== '') {
                    $queryBuilder->andWhere(
                        $queryBuilder->expr()->like(
                            'name',
                            $queryBuilder->createNamedParameter(
                                '%' . $queryBuilder->escapeLikeWildcards($part) . '%',
                                Connection::PARAM_STR
                            )
                        )
                    );
                }
            }
        }

        if (!$includeMissing) {
            $queryBuilder->andWhere(
                $queryBuilder->expr()->eq(
                    'missing',
                    $queryBuilder->createNamedParameter(0, Connection::PARAM_INT)
                )
            );
        }

        $result = $queryBuilder->executeQuery();

        $fileRecords = [];
        if (method_exists($result, 'fetchAssociative')) {
            while ($fileRecord = $result->fetchAssociative()) {
                $fileRecords[$fileRecord['identifier']] = $fileRecord;
            }
        }

        return $fileRecords;
    }
}
