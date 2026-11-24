<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

use Fairway\CantoSaasFal\Browser\CantoAssetBrowser;
use Fairway\CantoSaasFal\Browser\CantoAssetBrowserV12;
use Fairway\CantoSaasFal\Browser\CantoAssetBrowserV13;
use Fairway\CantoSaasFal\Form\Container\FileControlContainer;
use Fairway\CantoSaasFal\Form\Container\FileControlContainerV13;
use Fairway\CantoSaasFal\Resource\Metadata\MetadataRepository;
use Fairway\CantoSaasFal\Resource\Metadata\MetadataRepositoryInterface;
use Fairway\CantoSaasFal\Resource\Metadata\MetadataRepositoryV12AndV13;
use Fairway\CantoSaasFal\Resource\Processing\CantoPreviewProcessor;
use Fairway\CantoSaasFal\Resource\Processing\CantoPreviewProcessorV14;
use Fairway\CantoSaasFal\Resource\Processing\ProcessedFilePersister;
use Fairway\CantoSaasFal\Resource\Processing\ProcessedFilePersisterInterface;
use Fairway\CantoSaasFal\Resource\Processing\ProcessedFilePersisterV12AndV13;
use Fairway\CantoSaasFal\Resource\Repository\CantoFileIndexRepository;
use Fairway\CantoSaasFal\Resource\Repository\CantoFileIndexRepositoryV12AndV13;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use TYPO3\CMS\Core\Information\Typo3Version;

return static function (ContainerConfigurator $containerConfigurator, ContainerBuilder $containerBuilder): void {
    $services = $containerConfigurator->services();
    $majorVersion = (new Typo3Version())->getMajorVersion();

    if ($majorVersion < 14) {
        $services->set(MetadataRepositoryV12AndV13::class)
            ->autowire()
            ->public()
            ->share(false);
        $services->alias(MetadataRepositoryInterface::class, MetadataRepositoryV12AndV13::class)
            ->public();

        $services->set(CantoFileIndexRepositoryV12AndV13::class)
            ->autowire()
            ->public()
            ->share(false);

        $services->set(CantoPreviewProcessor::class)
            ->autowire()
            ->public();

        $services->set(ProcessedFilePersisterV12AndV13::class)
            ->autowire()
            ->public();
        $services->alias(ProcessedFilePersisterInterface::class, ProcessedFilePersisterV12AndV13::class)
            ->public();
    } else {
        $services->set(MetadataRepository::class)
            ->autowire()
            ->public();
        $services->alias(MetadataRepositoryInterface::class, MetadataRepository::class)
            ->public();

        $services->set(CantoFileIndexRepository::class)
            ->autowire()
            ->public();

        $services->set(CantoPreviewProcessorV14::class)
            ->autowire()
            ->autoconfigure()
            ->public();

        $services->set(ProcessedFilePersister::class)
            ->autowire()
            ->public();
        $services->alias(ProcessedFilePersisterInterface::class, ProcessedFilePersister::class)
            ->public();

        $services->set(FileControlContainer::class)
            ->autowire()
            ->public()
            ->share(false)
            ->tag('formEngine.node', [
                'identifier' => 'filesControl',
                'priority' => 100,
            ]);

        $services->set(CantoAssetBrowser::class)
            ->autowire()
            ->public()
            ->share(false)
            ->tag('recordlist.elementbrowser');
    }

    if ($majorVersion === 12) {
        $services->set(CantoAssetBrowserV12::class)
            ->autowire()
            ->public()
            ->share(false)
            ->tag('recordlist.elementbrowser');
    }

    if ($majorVersion === 13) {
        $services->set(FileControlContainerV13::class)
            ->autowire()
            ->public()
            ->share(false);

        $services->set(CantoAssetBrowserV13::class)
            ->autowire()
            ->public()
            ->share(false)
            ->tag('recordlist.elementbrowser');
    }
};
