<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

if (!class_exists(\Fairway\CantoSaasFal\Resource\Driver\CantoDriverV12::class, false)) {
    class_alias(
        \Fairway\CantoSaasFal\Resource\Driver\CantoDriver::class,
        \Fairway\CantoSaasFal\Resource\Driver\CantoDriverV12::class
    );
}
