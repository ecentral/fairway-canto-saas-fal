<?php

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Xclass\Core\Resource;

use Fairway\CantoSaasFal\Utility\StorageConfiguration;
use Psr\EventDispatcher\EventDispatcherInterface;
use Throwable;
use TYPO3\CMS\Core\Resource\Driver\DriverInterface;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\FileInterface;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Resource\InaccessibleFolder;
use TYPO3\CMS\Core\Resource\ResourceStorage as CoreResourceStorage;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Service\FlexFormService;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class ResourceStorageV12AndV13 extends CoreResourceStorage
{
    protected $storageConfiguration;
    public function __construct(DriverInterface $driver, array $storageRecord, ?EventDispatcherInterface $eventDispatcher = null)
    {
        //Manipulate resourceStorage configuration

        //Append default value for storage and metadata
        if (is_array($storageRecord['configuration'] ?? null)) {
            $this->configuration = $storageRecord['configuration'];
        } elseif (!empty($storageRecord['configuration'] ?? '')) {
            $this->configuration = GeneralUtility::makeInstance(FlexFormService::class)->convertFlexFormContentToArray($storageRecord['configuration']);
        } else {
            $this->configuration = [];
        }
        $this->storageConfiguration = GeneralUtility::makeInstance(StorageConfiguration::class, $this->configuration);

        $this->setDefaultConfiguration();
        parent::__construct($driver, $storageRecord, $eventDispatcher);
    }

    public function isOnline(): bool
    {
        if (!empty($this->storageRecord['deleted'])) {
            return false;
        }

        return parent::isOnline();
    }

    public function getProcessingFolder(?File $file = null): Folder
    {
        if ($file !== null && $file->getStorage()->getUid() !== $this->getUid()) {
            return parent::getProcessingFolder($file);
        }

        if ($this->getDriverType() !== 'Canto') {
            return parent::getProcessingFolder($file);
        }

        $configuredProcessingFolder = (string)($this->storageRecord['processingfolder'] ?? '');
        if (str_contains($configuredProcessingFolder, ':')) {
            return parent::getProcessingFolder($file);
        }

        $defaultStorage = GeneralUtility::makeInstance(StorageRepository::class)->getDefaultStorage();
        if (
            $defaultStorage !== null
            && $defaultStorage->getUid() !== $this->getUid()
            && $defaultStorage->getDriverType() !== 'Canto'
            && empty($defaultStorage->getStorageRecord()['deleted'])
        ) {
            return $defaultStorage->getProcessingFolder();
        }

        $identifier = trim($configuredProcessingFolder, '/');
        if ($identifier === '') {
            $identifier = self::DEFAULT_ProcessingFolder;
        }

        return GeneralUtility::makeInstance(
            InaccessibleFolder::class,
            $this,
            '/' . $identifier . '/',
            $identifier
        );
    }

    private function setDefaultConfiguration()
    {
        $this->configuration['rootFolderScheme'] = $this->storageConfiguration->getRootFolderScheme();
        $this->configuration['rootFolder'] = $this->storageConfiguration->getRootFolder();
        $this->configuration['scope'] = $this->storageConfiguration->getScope();
        $this->configuration['masterImageSize'] = $this->storageConfiguration->getMasterImageSize();

        $this->configuration['mdcDomainName'] = $this->storageConfiguration->getMdcDomainName();
        $this->configuration['mdcAwsAccountId'] = $this->storageConfiguration->getMdcAwsAccountId();

        $this->configuration['metadataMapping'] = $this->storageConfiguration->getMetadataMapping();
        $this->configuration['categoryMapping'] = $this->storageConfiguration->getCategoryMapping();
        $this->configuration['metadataExportMapping'] = $this->storageConfiguration->getMetadataExportMapping();
    }

    public function checkFileActionPermission($action, $file): bool
    {
        $driverType = $file?->getStorage()->getDriverType();
        if ($file->getStorage()->getDriverType() != 'Canto') {
            return parent::checkFileActionPermission($action, $file);
        }
        return $this->checkCantoFileActionPermission($action, $file);
    }

    public function checkFolderActionPermission($action, ?Folder $folder = null)
    {
        $driverType = $folder?->getStorage()->getDriverType();
        if ($driverType != 'Canto') {
            return parent::checkFolderActionPermission($action, $folder);
        }
        return $this->checkCantoFolderActionPermission($action, $folder);
    }

    public function isWithinFileMountBoundaries($subject, $checkWriteAccess = false)
    {
        if (!$this->evaluatePermissions) {
            return true;
        }

        if (!$subject) {
            $subject = $this->getRootLevelFolder();
        }

        $subjectStorage = method_exists($subject, 'getStorage') ? $subject->getStorage() : null;

        if (!$subjectStorage || $subjectStorage->getDriverType() !== 'Canto') {
            return parent::isWithinFileMountBoundaries($subject, $checkWriteAccess);
        }

        $identifier = $this->normalizeCombinedIdentifier((string)$subject->getIdentifier());
        if ($identifier === '') {
            return false;
        }

        if ($this->isWithinProcessingFolder($identifier)) {
            return true;
        }

        $isWithinFileMount = false;
        $writableFileMountAvailable = false;

        foreach ($this->fileMounts as $fileMount) {
            $mountFolder = $fileMount['folder'] ?? null;
            if (!$mountFolder instanceof Folder) {
                continue;
            }
            if ($mountFolder->getStorage()->getUid() !== $subjectStorage->getUid()) {
                continue;
            }

            $mountIdentifier = $this->normalizeCombinedIdentifier((string)$mountFolder->getIdentifier());
            if ($mountIdentifier === '' || $mountIdentifier === '/') {
                $mountIdentifier = $this->normalizeCombinedIdentifier((string)$this->getRootLevelFolder()->getIdentifier());
            }
            if ($mountIdentifier === '') {
                continue;
            }

            if ($this->isSubjectWithinMount($subject, $mountIdentifier, $identifier)) {
                $isWithinFileMount = true;
                if (!$checkWriteAccess) {
                    break;
                }
                if (empty($fileMount['read_only'])) {
                    $writableFileMountAvailable = true;
                    break;
                }
            }
        }

        return $checkWriteAccess ? $writableFileMountAvailable : $isWithinFileMount;
    }

    protected function isSubjectWithinMount($subject, string $mountIdentifier, string $identifier): bool
    {
        // Fast path via driver.
        if ($this->driver->isWithin($mountIdentifier, $identifier)) {
            return true;
        }

        // Canto mount fallback: some identifiers are not resolved by isWithin()
        // although they are valid descendants in the Canto tree.
        try {
            if ($mountIdentifier === $identifier) {
                return true;
            }
            if (str_starts_with($mountIdentifier, 'folder<>ROOT')) {
                return true;
            }
            if ($subject instanceof Folder && method_exists($this->driver, 'folderExistsInFolder')) {
                return (bool)$this->driver->folderExistsInFolder($identifier, $mountIdentifier);
            }
            if ($subject instanceof FileInterface && method_exists($this->driver, 'fileExistsInFolder')) {
                return (bool)$this->driver->fileExistsInFolder($identifier, $mountIdentifier);
            }
        } catch (Throwable) {
            return false;
        }

        return false;
    }

    public function checkCantoFileActionPermission($action, FileInterface $file)
    {
        // ToDo: Implement custom check for Canto files
        //$isProcessedFile = $file instanceof ProcessedFile;
        // Check 1: Allow editing meta data of a file if it is in mount boundaries of a writable file mount
        /*if ($action === 'editMeta') {
            return $this->isWithinFileMountBoundaries($file, true);
        }*/
        // Check 2: Does the user have permission to perform the action? e.g. "readFile"
        if ($this->checkUserCantoActionPermission($action, 'File') === false) {
            return false;
        }
        // Check 3: No action allowed on files for denied file extensions
        if (!$this->checkValidFileExtension($file)) {
            return false;
        }
        $isReadCheck = false;
        if (in_array($action, ['read', 'copy'], true)) {
            $isReadCheck = true;
        }
        $isWriteCheck = false;
        if (in_array($action, ['add', 'write', 'move', 'rename', 'replace', 'delete', 'editMeta'], true)) {
            $isWriteCheck = true;
        }

        // ToDo: Implement custom check for Canto files
        // Check 4: Does the user have the right to perform the action?
        // (= is he within the file mount borders)
        if (!$this->isWithinFileMountBoundaries($file, $isWriteCheck)) {
            return false;
        }

        $isMissing = false;
        if ($file instanceof File) {
            $isMissing = $file->isMissing();
        }

        if ($this->driver->fileExists($file->getIdentifier()) === false) {
            if ($file instanceof File) {
                $file->setMissing(true);
            }
            $isMissing = true;
        }

        // Check 5: Check the capabilities of the storage (and the driver)
        if ($isWriteCheck && ($isMissing || !$this->isWritable())) {
            return false;
        }

        // Check 6: "File permissions" of the driver (only when file isn't marked as missing)
        if (!$isMissing) {
            $filePermissions = $this->driver->getPermissions($file->getIdentifier());
            if ($isReadCheck && !$filePermissions['r']) {
                return false;
            }
            if ($isWriteCheck && !$filePermissions['w']) {
                return false;
            }
        }
        return true;
    }

    public function checkCantoFolderActionPermission($action, ?Folder $folder = null)
    {
        // Check 1: Does the user have permission to perform the action? e.g. "writeFolder"
        if ($this->checkUserCantoActionPermission($action, 'Folder') === false) {
            return false;
        }

        // If we do not have a folder here, we cannot do further checks
        if ($folder === null) {
            return true;
        }

        $isReadCheck = false;
        if (in_array($action, ['read', 'copy'], true)) {
            $isReadCheck = true;
        }
        $isWriteCheck = false;
        if (in_array($action, ['add', 'move', 'write', 'delete', 'rename'], true)) {
            $isWriteCheck = true;
        }
        // Check 2: Does the user has the right to perform the action?
        // (= is he within the file mount borders)
        //if (!$this->isWithinFileMountBoundaries($folder, $isWriteCheck)) {
        //    return false;
        //}
        // Check 3: Check the capabilities of the storage (and the driver)
        if ($isReadCheck && !$this->isBrowsable()) {
            return false;
        }
        if ($isWriteCheck && !$this->isWritable()) {
            return false;
        }

        // Check 4: "Folder permissions" of the driver
        $folderPermissions = $this->driver->getPermissions($folder->getIdentifier());
        if ($isReadCheck && !$folderPermissions['r']) {
            return false;
        }
        if ($isWriteCheck && !$folderPermissions['w']) {
            return false;
        }
        return true;
    }

    public function checkUserCantoActionPermission($action, $type)
    {
        if (!$this->evaluatePermissions) {
            return true;
        }

        $allow = false;
        if (!empty($this->userPermissions['canto_' . strtolower($type) . '_permission_' . strtolower($action)])) {
            $allow = true;
        }

        return $allow;
    }

    protected function normalizeCombinedIdentifier(string $identifier): string
    {
        $identifier = trim($identifier);
        if (preg_match('/^\d+:(.+)$/', $identifier, $matches)) {
            $identifier = $matches[1];
        }
        if (str_contains($identifier, '<>')) {
            [$scheme, $id] = explode('<>', $identifier, 2);
            $id = rtrim($id, '/');
            return $scheme . '<>' . $id;
        }
        return rtrim($identifier, '/');
    }
}
