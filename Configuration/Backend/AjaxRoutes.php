<?php

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

use Fairway\CantoSaasFal\Controller\Backend\CantoAssetBrowserController;

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */
return [
    'import_canto_file' => [
        'path' => '/canto-saas-fal/import-canto-file',
        'access' => 'public',
        'target' => CantoAssetBrowserController::class . '::importFile',
    ],
    'add_canto_cdn_file' => [
        'path' => '/canto-saas-fal/import-canto-cdn-file',
        'access' => 'public',
        'target' => CantoAssetBrowserController::class . '::importCdn',
    ],
    'search_canto_file' => [
        'path' => '/canto-saas-fal/search-canto-file',
        'access' => 'public',
        'target' => CantoAssetBrowserController::class . '::search',
    ],
];
