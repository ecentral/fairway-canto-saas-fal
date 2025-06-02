<?php

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

use Fairway\CantoSaasFal\Middleware\RequestCantoMiddleware;

return [
    'frontend' => [
        'fairway/canto-saas-fal-file-redirect' => [
            'target' => RequestCantoMiddleware::class,
            'before' => [
                'typo3/cms-core/normalized-params-attribute',
            ],
        ],
    ],
];
