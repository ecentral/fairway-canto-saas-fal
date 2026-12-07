<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Resource\Metadata;

interface MetadataRepositoryInterface
{
    public function findByFileUidAndLanguageUid(int $uid, int $languageUid): array;

    public function findAllByFileUid(int $uid): array;
}
