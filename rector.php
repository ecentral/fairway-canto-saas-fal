<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

use Rector\Config\RectorConfig;
use Rector\Php71\Rector\FuncCall\RemoveExtraParametersRector;
use Rector\Php82\Rector\Class_\ReadOnlyClassRector;
use Rector\Php83\Rector\ClassConst\AddTypeToConstRector;
use Rector\Php84\Rector\Foreach_\ForeachToArrayAnyRector;
use Rector\Php84\Rector\MethodCall\NewMethodCallWithoutParenthesesRector;
use Rector\ValueObject\PhpVersion;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/Classes',
        __DIR__ . '/Configuration',
        __DIR__ . '/ext_emconf.php',
        __DIR__ . '/ext_localconf.php',
    ])
    ->withPhpVersion(PhpVersion::PHP_84)
    ->withPhpSets(php84: true)
    ->withSkip([
        AddTypeToConstRector::class,
        ForeachToArrayAnyRector::class,
        NewMethodCallWithoutParenthesesRector::class,
        // Version-specific classes intentionally do not follow the currently
        // installed TYPO3 signatures, so Rector must not rewrite them.
        __DIR__ . '/Classes/Browser/CantoAssetBrowserV12.php',
        __DIR__ . '/Classes/Form/Container/FileControlContainer.php',
        __DIR__ . '/Classes/Form/Container/InlineControlContainer.php',
        ReadOnlyClassRector::class => [
            __DIR__ . '/Classes/Resource/Metadata/MetadataRepositoryV12AndV13.php',
            __DIR__ . '/Classes/Resource/Repository/CantoFileIndexRepositoryV12AndV13.php',
        ],
        // TYPO3 v12/v13 still require the extractor class name argument.
        RemoveExtraParametersRector::class => [
            __DIR__ . '/ext_localconf.php',
        ],
    ])
    ->withImportNames(removeUnusedImports: true)
    ->withCache(cacheDirectory: __DIR__ . '/var/cache/rector');
