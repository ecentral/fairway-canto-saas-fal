<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Resource\EventListener;

use Fairway\CantoSaasFal\Resource\Driver\CantoDriver;
use Fairway\CantoSaasFal\Resource\Driver\CantoDriverV12;
use Fairway\CantoSaasFal\Resource\MdcUrlGenerator;
use Fairway\CantoSaasFal\Resource\Processing\ProcessedFilePersisterInterface;
use Fairway\CantoSaasFal\Resource\Repository\CantoRepository;
use Fairway\CantoSaasFal\Utility\CantoUtility;
use Throwable;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Resource\Event\BeforeFileProcessingEvent;
use TYPO3\CMS\Core\Resource\ProcessedFile;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final readonly class BeforeFileProcessingEventListener
{
    public function __construct(private ProcessedFilePersisterInterface $processedFilePersister, private MdcUrlGenerator $mdcUrlGenerator)
    {
    }

    public function __invoke(BeforeFileProcessingEvent $event)
    {

        $currentTypo3MajorVersion = GeneralUtility::makeInstance(Typo3Version::class)->getMajorVersion();

        $driverClass = $currentTypo3MajorVersion < 13
            ? CantoDriverV12::class
            : CantoDriver::class;

        if (!($event->getDriver() instanceof $driverClass)) {
            return;
        }

        $processedFile = $event->getProcessedFile();

        $identifier = $processedFile->getOriginalFile()->getIdentifier();
        if (!CantoUtility::isMdcActivated($event->getFile()->getStorage()->getConfiguration())) {
            return;
        }
        if (!in_array($processedFile->getOriginalFile()->getMimeType(), CantoRepository::IMAGE_MIME_TYPE, true)) {
            return;
        }
        $configuration = $event->getConfiguration();
        if ($event->getTaskType() === ProcessedFile::CONTEXT_IMAGEPREVIEW) {
            $configuration['fileExtension'] = 'jpg';
        }

        $url = $this->mdcUrlGenerator->generateMdcUrl($processedFile->getOriginalFile(), $configuration, true);

        $processedFile->setName($processedFile->getOriginalFile()->getName());

        if ($processedFile->isNew() || $processedFile->getUid() === 0) {
            $this->processedFilePersister->persist($processedFile, $event->getTaskType(), $configuration);
        }
        $properties = $processedFile->getProperties();
        $properties = array_merge($properties, $this->mdcUrlGenerator->resolveImageWidthHeight(
            $processedFile->getOriginalFile(),
            $configuration
        ));
        $properties['processing_url'] = $url;
        $processedFile->updateProperties($properties);
        $processedFile->setIdentifier(CantoUtility::identifierToProcessedIdentifier($identifier));

        if (empty($processedFile->getName())) {
            $processedFile->setName($processedFile->getOriginalFile()->getName());
        }
        try {
            $tempDir = Environment::getVarPath() . '/transient/';
            if (!is_dir($tempDir)) {
                GeneralUtility::mkdir_deep($tempDir);
            }

            $tempFile = $tempDir . 'canto_' . md5($url) . '.' . $processedFile->getExtension();

            $content = GeneralUtility::getUrl($url);
            if ($content !== false) {
                GeneralUtility::writeFile($tempFile, $content);

                $properties['local_temp_file'] = $tempFile;
                $processedFile->updateProperties($properties);
            }
        } catch (Throwable) {
            $processedFile->setName($processedFile->getOriginalFile()->getName());
        }
        $event->setProcessedFile($processedFile);
        $this->processedFilePersister->persist($processedFile, $event->getTaskType(), $event->getConfiguration());
    }
}
