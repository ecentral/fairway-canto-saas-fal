<?php

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Xclass\Core\Resource;

use TYPO3\CMS\Core\Resource\File as CoreFile;

class File extends CoreFile
{
    public function checkActionPermission($action): bool
    {
        if ($action === 'editMeta') {
            return true;
        }

        return parent::checkActionPermission($action);
    }
}
