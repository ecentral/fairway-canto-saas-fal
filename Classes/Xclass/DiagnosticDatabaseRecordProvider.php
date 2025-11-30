<?php

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Xclass;

use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class DiagnosticDatabaseRecordProvider extends \TYPO3\CMS\Backend\Form\FormDataProvider\AbstractDatabaseRecordProvider
{
    protected function getRecordFromDatabase($tableName, $uid)
    {
        // if metadata and uid = 0
        if ($tableName === 'sys_file_metadata' && (int)$uid === 0) {
            // get url parameter
            $params = GeneralUtility::_GP('edit');
            $fileUid = 0;

            // try to get file uid
            if (isset($params['sys_file']) && is_array($params['sys_file'])) {
                $fileUid = (int)key($params['sys_file']);
            }

            if ($fileUid <= 0 && isset($_GET['uid'])) {
                $fileUid = (int)$_GET['uid'];
            }

            // if file uid is available, try to get metadata uid´
            if ($fileUid > 0) {
                $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)
                    ->getQueryBuilderForTable('sys_file_metadata');

                $metadataRecord = $queryBuilder
                    ->select('uid')
                    ->from('sys_file_metadata')
                    ->where(
                        $queryBuilder->expr()->eq('file', $queryBuilder->createNamedParameter($fileUid, \TYPO3\CMS\Core\Database\Connection::PARAM_INT))
                    )
                    ->executeQuery()
                    ->fetchAssociative();

                if ($metadataRecord && isset($metadataRecord['uid']) && $metadataRecord['uid'] > 0) {
                    $uid = (int)$metadataRecord['uid'];
                }
            }
        }

        return parent::getRecordFromDatabase($tableName, $uid);
    }
}
