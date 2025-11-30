<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Xclass\Resource\Security;

use TYPO3\CMS\Backend\Form\Event\ModifyEditFormUserAccessEvent;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Resource\Security\FileMetadataPermissionsAspect as CoreFileMetadataPermissionsAspect;

/**
 * Override the core FileMetadataPermissionsAspect to always allow access for the sys_file_metadata table
 */
readonly class FileMetadataPermissionsAspect extends CoreFileMetadataPermissionsAspect
{
    /**
     * Override the core method to always allow access to sys_file_metadata
     */
    public function isAllowedToShowEditForm(ModifyEditFormUserAccessEvent $event): void
    {
        // Only handle sys_file_metadata table
        if ($event->getTableName() !== 'sys_file_metadata' || $event->getCommand() !== 'edit') {
            // Call parent for other tables
            parent::isAllowedToShowEditForm($event);
            return;
        }

        // Always allow access to sys_file_metadata
        $event->allowUserAccess();
    }

    /**
     * Override the check method to always return true for file metadata
     */
    protected function checkFileWriteAccessForFileMetaData(array $fileMetadataRecord): bool
    {
        return true;
    }

    /**
     * Override to always allow access
     */
    public function checkRecordUpdateAccess($table, $id, $fileMetadataRecord, $otherHookGrantedAccess, DataHandler $dataHandler)
    {
        if ($table === 'sys_file_metadata') {
            return 1;
        }

        return parent::checkRecordUpdateAccess($table, $id, $fileMetadataRecord, $otherHookGrantedAccess, $dataHandler);
    }

    /**
     * Override to always allow access
     */
    public function checkModifyAccessList(&$accessAllowed, $table, DataHandler $parent): void
    {
        if ($table === 'sys_file_metadata') {
            $accessAllowed = true;
            return;
        }

        parent::checkModifyAccessList($accessAllowed, $table, $parent);
    }
}
