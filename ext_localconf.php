<?php

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

use TYPO3\CMS\Core\Resource\Index\ExtractorRegistry;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

$currentTypo3MajorVersion = \TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(\TYPO3\CMS\Core\Information\Typo3Version::class)->getMajorVersion();
// Register new fal driver
$flexFormDS = 'FILE:EXT:canto_saas_fal/Configuration/FlexForm/CantoDriverV10AndV11.xml';
if ($currentTypo3MajorVersion >= 12) {
    //In this Version we remove the TCEForms from flexfrom xml
    $flexFormDS = 'FILE:EXT:canto_saas_fal/Configuration/FlexForm/CantoDriver.xml';
}
$GLOBALS['TYPO3_CONF_VARS']['SYS']['fal']['registeredDrivers'][\Fairway\CantoSaasFal\Resource\Driver\CantoDriver::DRIVER_NAME] = [
    'class' => \Fairway\CantoSaasFal\Resource\Driver\CantoDriver::class,
    'shortName' => \Fairway\CantoSaasFal\Resource\Driver\CantoDriver::DRIVER_NAME,
    'flexFormDS' => $flexFormDS,
    'label' => 'Canto DAM',
];

// Register canto specific file processors.
$GLOBALS['TYPO3_CONF_VARS']['SYS']['fal']['processors']['CantoPreviewProcessor'] = [
    'className' => \Fairway\CantoSaasFal\Resource\Processing\CantoPreviewProcessor::class,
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
    'className' => \Fairway\CantoSaasFal\Resource\Processing\CantoMdcProcessor::class,
    'before' => ['LocalImageProcessor'],
];

// Register XClasses to handle multi folder assignments.
$GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'][\TYPO3\CMS\Core\Resource\ResourceStorage::class] = [
    'className' => \Fairway\CantoSaasFal\Xclass\ResourceStorage::class,
];
$GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'][\TYPO3\CMS\Core\Resource\Index\Indexer::class] = [
    'className' => \Fairway\CantoSaasFal\Xclass\Indexer::class,
];
$GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'][\TYPO3\CMS\Filelist\Controller\FileListController::class] = [
    'className' => \Fairway\CantoSaasFal\Xclass\FileListController::class,
];

// Hooks
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processDatamapClass'][1627626213]
    = \Fairway\CantoSaasFal\Hooks\DataHandlerHooks::class;

// Override Inline node type to add canto asset button.
$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1628070217] = [
    'nodeName' => 'inline',
    'priority' => 100,
    'class' => \Fairway\CantoSaasFal\Form\Container\InlineControlContainer::class,
];

if ($currentTypo3MajorVersion < 12) {
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1628070217] = [
        'nodeName' => 'inline',
        'priority' => 100,
        'class' => \Fairway\CantoSaasFal\Form\Container\InlineControlContainer::class,
    ];
} elseif ($currentTypo3MajorVersion < 13) {
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1628070217] = [
        'nodeName' => \TYPO3\CMS\Backend\Form\Container\FilesControlContainer::NODE_TYPE_IDENTIFIER,
        'priority' => 100,
        'class' => \Fairway\CantoSaasFal\Form\Container\FileControlContainer::class,
    ];
} else {
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'][TYPO3\CMS\Backend\Form\Container\FilesControlContainer::class] = [
        'className' => Fairway\CantoSaasFal\Form\Container\FileControlContainer::class,
    ];
}

if ($currentTypo3MajorVersion < 13) {
    $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['ElementBrowsers']['canto']
        = \Fairway\CantoSaasFal\Browser\CantoAssetBrowserV12::class;
}
if ($currentTypo3MajorVersion >= 12) {
$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['ElementBrowsers']['canto']
    = \Fairway\CantoSaasFal\Browser\CantoAssetBrowser::class;
}
$extractorRegistry = GeneralUtility::makeInstance(ExtractorRegistry::class);
$extractorRegistry->registerExtractionService(\Fairway\CantoSaasFal\Resource\Metadata\Extractor::class);
unset($extractorRegistry);

$GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'][TYPO3\CMS\Core\Resource\ProcessedFile::class] = [
    'className' => Fairway\CantoSaasFal\Xclass\ProcessedFile::class,
];

// Register files and folder information cache
if (!is_array($GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations']['canto_saas_fal_folder'] ?? null)) {
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations']['canto_saas_fal_folder'] = [
        'backend' => \TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend::class,
        'frontend' => \TYPO3\CMS\Core\Cache\Frontend\VariableFrontend::class,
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
        'backend' => \TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend::class,
        'frontend' => \TYPO3\CMS\Core\Cache\Frontend\VariableFrontend::class,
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

\TYPO3\CMS\Extbase\Utility\ExtensionUtility::configurePlugin(
    'canto_saas_fal',
    'metadataWebhook',
    [
        \Fairway\CantoSaasFal\Controller\MetadataWebhookController::class => 'index',
    ],
    [
        \Fairway\CantoSaasFal\Controller\MetadataWebhookController::class => 'index',
    ],
);
/*
$signalSlotDispatcher = GeneralUtility::makeInstance(\TYPO3\CMS\Extbase\SignalSlot\Dispatcher::class);
$signalSlotDispatcher->connect(
    TYPO3\CMS\Backend\Controller\EditDocumentController::class,
    'initAfter',
    Fairway\CantoSaasFal\Resource\EventListener\AfterFormEnginePageInitializedEventListener::class,
    'updateMetadataInCantoSlot'
);*/

/*
 * Only for TYPO3 11+10
 * Ignored in V12 service.yaml
*/
if ($currentTypo3MajorVersion >= 10 &&
    $currentTypo3MajorVersion < 13) {
    $GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['ElementBrowsers']['canto'] = \Fairway\CantoSaasFal\Browser\CantoAssetBrowserV11AndV10::class;
}

$GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'][\TYPO3\CMS\Core\Resource\Security\FileMetadataPermissionsAspect::class] = [
    'className' => \Fairway\CantoSaasFal\Xclass\Resource\Security\FileMetadataPermissionsAspect::class,
];
$GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'][\TYPO3\CMS\Core\Resource\File::class] = [
    'className' => \Fairway\CantoSaasFal\Xclass\Core\Resource\File::class,
];
$GLOBALS['TYPO3_CONF_VARS']['SYS']['Objects'][TYPO3\CMS\Core\Resource\ResourceStorage::class] = [
    'className' => Fairway\CantoSaasFal\Xclass\Core\Resource\ResourceStorage::class,
];

$GLOBALS['TYPO3_CONF_VARS']['SYS']['middleware'][\Fairway\CantoSaasFal\Middleware\RequestCantoMiddleware::class] = [
    'target' => \Fairway\CantoSaasFal\Middleware\RequestCantoMiddleware::class,
];
