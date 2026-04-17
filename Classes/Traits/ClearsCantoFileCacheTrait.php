<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Traits;

use Fairway\CantoSaasFal\Utility\CantoUtility;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Resource\File;

trait ClearsCantoFileCacheTrait
{
    protected FrontendInterface $cantoFileCache;

    protected function clearCantoCacheForFile(File $file): void
    {
        $scheme = CantoUtility::getSchemeFromCombinedIdentifier($file->getIdentifier());
        $identifier = CantoUtility::getIdFromCombinedIdentifier($file->getIdentifier());
        $combinedIdentifier = CantoUtility::buildCombinedIdentifier($scheme, $identifier);
        $cacheIdentifier = sha1($combinedIdentifier);

        if ($this->cantoFileCache->has($cacheIdentifier)) {
            $this->cantoFileCache->remove($cacheIdentifier);
        }
    }
}
