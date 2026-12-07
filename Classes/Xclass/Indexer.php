<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Xclass;

use Fairway\CantoSaasFal\Resource\Repository\CantoFileIndexRepository;
use Fairway\CantoSaasFal\Resource\Repository\CantoFileIndexRepositoryV12AndV13;
use Fairway\CantoSaasFal\Utility\DriverUtility;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Resource\Index\FileIndexRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class Indexer extends \TYPO3\CMS\Core\Resource\Index\Indexer
{
    protected function getFileIndexRepository(): FileIndexRepository
    {
        if ($this->storage->getDriverType() === DriverUtility::getDriver()::DRIVER_NAME) {
            $repositoryClass = (new Typo3Version())->getMajorVersion() < 14
                ? CantoFileIndexRepositoryV12AndV13::class
                : CantoFileIndexRepository::class;

            return GeneralUtility::makeInstance($repositoryClass);
        }
        return parent::getFileIndexRepository();
    }
}
