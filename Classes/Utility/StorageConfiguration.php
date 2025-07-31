<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Utility;

use Fairway\CantoSaasFal\Resource\Driver\CantoDriver;

class StorageConfiguration
{
    protected $configuration;
    public function __constructor($storageConfiguration)
    {
        $this->configuration = $storageConfiguration;
    }

    public function getRootFolderScheme()
    {
        return $this->configuration['rootFolderScheme'] ?? CantoUtility::SCHEME_FOLDER;

    }

    public function getRootFolder()
    {
        return $this->configuration['rootFolder'] ?? CantoDriver::ROOT_FOLDER;
    }

    public function getScope()
    {
        return $this->configuration['scope'] ?? 'admin';

    }

    public function getMasterImageSize()
    {
        return $this->configuration['masterImageSize'] ?? 2048;
    }

    public function getMdcDomainName()
    {
        return $this->configuration['mdcDomainName'] ?? '';

    }

    public function getMdcAwsAccountId()
    {
        return $this->configuration['mdcAwsAccountId'] ?? '';
    }

    public function getMetadataMapping()
    {
        return $this->configuration['metadataMapping'] ?? '{}';
    }

    public function getCategoryMapping()
    {
        return $this->configuration['categoryMapping'] ?? '{}';
    }

    public function getMetadataExportMapping()
    {
        return $this->configuration['metadataExportMapping'] ?? '{}';
    }
}
