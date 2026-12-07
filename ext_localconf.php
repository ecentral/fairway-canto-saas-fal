<?php

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

use Fairway\CantoSaasFal\Controller\MetadataWebhookController;
use Fairway\CantoSaasFal\Form\Container\FileControlContainer;
use Fairway\CantoSaasFal\Form\Container\FileControlContainerV12;
use Fairway\CantoSaasFal\Form\Container\FileControlContainerV13;
use Fairway\CantoSaasFal\Hooks\DataHandlerHooks;
use Fairway\CantoSaasFal\Middleware\RequestCantoMiddleware;
use Fairway\CantoSaasFal\Resource\Driver\CantoDriver;
use Fairway\CantoSaasFal\Resource\Driver\CantoDriverV12;
use Fairway\CantoSaasFal\Resource\Metadata\Extractor;
use Fairway\CantoSaasFal\Resource\Processing\CantoMdcProcessor;
use Fairway\CantoSaasFal\Resource\Processing\CantoPreviewProcessor;
use Fairway\CantoSaasFal\Resource\Processing\CantoPreviewProcessorV14;
use Fairway\CantoSaasFal\Xclass\Core\Resource\ResourceStorageV12AndV13;
use TYPO3\CMS\Backend\Form\Container\FilesControlContainer;
use TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend;
use TYPO3\CMS\Core\Cache\Frontend\VariableFrontend;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Resource\Driver\DriverRegistry;
use TYPO3\CMS\Core\Resource\Index\ExtractorRegistry;
use TYPO3\CMS\Core\Resource\Index\Indexer;
use TYPO3\CMS\Core\Resource\ProcessedFile;
use TYPO3\CMS\Core\Resource\ResourceStorage;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;
use TYPO3\CMS\Filelist\Controller\FileListController;

$currentTypo3MajorVersion = GeneralUtility::makeInstance(Typo3Version::class)->getMajorVersion();

$driverClass = $currentTypo3MajorVersion < 13
    ? CantoDriverV12::class
    : CantoDriver::class;
// Driver

$driverRegistry = GeneralUtility::makeInstance(DriverRegistry::class);
$driverRegistry->registerDriverClass(
    $driverClass,
    $driverClass::DRIVER_NAME,
    'Canto (DAM)',
    'FILE:EXT:canto_saas_fal/Configuration/FlexForm/CantoDriver.xml'
);
// Register canto specific file processors.
$GLOBALS['TYPO3_CONF_VARS']['SYS']['fal']['processors']['CantoPreviewProcessor'] = [
    'className' => $currentTypo3MajorVersion < 14
        ? CantoPreviewProcessor::class
        : CantoPreviewProcessorV14::class,
    'before' => [
        'SvgImageProcessor',
    ],
];

ExtensionManagementUtility::addTypoScript(
    'canto_saas_fal',
    'setup',
    "@import 'EXT:canto_saas_fal/Configuration/TypoScript/setup.typoscript'",
);

$GLOBALS['TYPO3_CONF_VARS']['SYS']['fal']['processors']['CantoMdcProcessor'] = [
    'className' => CantoMdcProcessor::class,
    'before' => ['LocalImageProcessor'],
];

// Register XClasses to handle multi folder assignments.
$GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'][Indexer::class] = [
    'className' => \Fairway\CantoSaasFal\Xclass\Indexer::class,
];
$GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'][FileListController::class] = [
    'className' => \Fairway\CantoSaasFal\Xclass\FileListController::class,
];

// Hooks
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass'][1627626213]
    = DataHandlerHooks::class;

if ($currentTypo3MajorVersion === 12) {

    $GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1628070217] = [
        'nodeName' => 'file',
        'priority' => 100,
        'class' => FileControlContainerV12::class,
    ];
}

if ($currentTypo3MajorVersion === 13) {

    $GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1628070217] = [
        'nodeName' => 'file',
        'priority' => 100,
        'class' => FileControlContainerV13::class,
    ];
}

if ($currentTypo3MajorVersion > 13) {
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'][FilesControlContainer::class] = [
        'className' => FileControlContainer::class,
    ];
}
$extractorRegistry = GeneralUtility::makeInstance(ExtractorRegistry::class);
$extractorRegistry->registerExtractionService(Extractor::class);
unset($extractorRegistry);

$GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'][ProcessedFile::class] = [
    'className' => Fairway\CantoSaasFal\Xclass\ProcessedFile::class,
];

// Register files and folder information cache
if (!is_array($GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations']['canto_saas_fal_folder'] ?? null)) {
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations']['canto_saas_fal_folder'] = [
        'backend' => Typo3DatabaseBackend::class,
        'frontend' => VariableFrontend::class,
        'groups' => [
            'system',
            'canto',
        ],
        'options' => [
            'defaultLifetime' => 3600,
        ],
    ];
}
if (!is_array($GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations']['canto_saas_fal_file'] ?? null)) {
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations']['canto_saas_fal_file'] = [
        'backend' => Typo3DatabaseBackend::class,
        'frontend' => VariableFrontend::class,
        'groups' => [
            'system',
            'canto',
        ],
        'options' => [
            'defaultLifetime' => 3600,
        ],
    ];
}

$mediaFileExtensions = $GLOBALS['TYPO3_CONF_VARS']['SYS']['mediafile_ext'];
$GLOBALS['CANTO_SAAS_FAL']['IMAGE_TYPES'] = explode(',', $mediaFileExtensions);

if ($GLOBALS['TYPO3_CONF_VARS']['SYS']['mediafile_ext']) {
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['mediafile_ext'] .= ',eps';
}

if ($GLOBALS['TYPO3_CONF_VARS']['GFX']['imagefile_ext']) {
    $GLOBALS['TYPO3_CONF_VARS']['GFX']['imagefile_ext'] .= ',eps';
}

ExtensionUtility::configurePlugin(
    'canto_saas_fal',
    'metadataWebhook',
    [
        MetadataWebhookController::class => 'index',
    ],
    [
        MetadataWebhookController::class => 'index',
    ],
);

$GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'][ResourceStorage::class] = [
    'className' => $currentTypo3MajorVersion < 14
        ? ResourceStorageV12AndV13::class
        : Fairway\CantoSaasFal\Xclass\Core\Resource\ResourceStorage::class,
];

$GLOBALS['TYPO3_CONF_VARS']['SYS']['middleware'][RequestCantoMiddleware::class] = [
    'target' => RequestCantoMiddleware::class,
];
