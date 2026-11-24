<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Resource\Metadata;

use Doctrine\DBAL\Exception;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\RootLevelRestriction;
use TYPO3\CMS\Core\Resource\Event\EnrichFileMetaDataEvent;
use TYPO3\CMS\Core\Resource\Index\MetaDataRepository as Typo3MetaDataRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class MetadataRepositoryV12AndV13 extends Typo3MetaDataRepository implements MetadataRepositoryInterface
{
    public function findByFileUidAndLanguageUid(int $uid, int $languageUid): array
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable($this->tableName);
        $queryBuilder
            ->getRestrictions()
            ->add(GeneralUtility::makeInstance(RootLevelRestriction::class))
        ;

        $record = $queryBuilder
            ->select('*')
            ->from($this->tableName)
            ->where(
                $queryBuilder->expr()->eq(
                    'file',
                    $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)
                ),
                $queryBuilder->expr()->eq(
                    'sys_language_uid',
                    $queryBuilder->createNamedParameter($languageUid, Connection::PARAM_INT)
                )
            )
            ->executeQuery()
            ->fetchAssociative();

        if (empty($record)) {
            return [];
        }

        return $this->eventDispatcher->dispatch(new EnrichFileMetaDataEvent($uid, (int)$record['uid'], $record))->getRecord();
    }

    /**
     * @throws Exception
     */
    public function findAllByFileUid(int $uid): array
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable($this->tableName);
        $queryBuilder
            ->getRestrictions()
            ->add(GeneralUtility::makeInstance(RootLevelRestriction::class));

        $statement = $queryBuilder
            ->select('*')
            ->from($this->tableName)
            ->where(
                $queryBuilder->expr()->eq(
                    'file',
                    $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)
                ),
            )
            ->orderBy('sys_language_uid')
            ->executeQuery();

        $records = [];

        while ($row = $statement->fetchAssociative()) {
            $records[(int)$row['uid']] = $this->eventDispatcher->dispatch(new EnrichFileMetaDataEvent($uid, (int)$row['uid'], $row))->getRecord();
        }

        return $records;
    }
}
