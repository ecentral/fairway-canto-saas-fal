<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Form\Container;

use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Backend\Form\Container\FilesControlContainer as FilesControlContainerCore;
use TYPO3\CMS\Backend\Form\InlineStackProcessor;
use TYPO3\CMS\Core\Crypto\HashService;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Resource\DefaultUploadFolderResolver;
use TYPO3\CMS\Core\Resource\Filter\FileExtensionFilter;
use TYPO3\CMS\Core\Resource\OnlineMedia\Helpers\OnlineMediaHelperRegistry;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class FileControlContainer extends FilesControlContainerCore
{
    public function __construct(
        IconFactory $iconFactory,
        protected InlineStackProcessor $inlineStackProcessor,
        EventDispatcherInterface $eventDispatcher,
        OnlineMediaHelperRegistry $onlineMediaHelperRegistry,
        DefaultUploadFolderResolver $defaultUploadFolderResolver,
        HashService $hashService,
    ) {
        parent::__construct(
            $iconFactory,
            $this->inlineStackProcessor,
            $eventDispatcher,
            $onlineMediaHelperRegistry,
            $defaultUploadFolderResolver,
            $hashService
        );
    }
    /**
     * Generate buttons to select, reference and upload files.
     * @param array $inlineStructure
     * @param array $inlineConfiguration
     * @param FileExtensionFilter $fileExtensionFilter
     */
    protected function getFileSelectors(array $inlineStructure, array $inlineConfiguration, FileExtensionFilter $fileExtensionFilter): array
    {
        $rval = parent::getFileSelectors($inlineStructure, $inlineConfiguration, $fileExtensionFilter);
        /** @var StorageRepository $storageReporitory */
        $storageReporitory = GeneralUtility::makeInstance(StorageRepository::class);
        $storages = $storageReporitory->findAll();

        if ($inlineConfiguration['maxitems'] > count($this->data['parameterArray']['fieldConf']['children'])) {
            foreach ($storages as $storage) {
                if ($storage->getDriverType() == 'Canto') {
                    if ($storage->getUid() > 0) {
                        $newbuttonData = $this->renderAssetPickerButton(
                            $inlineConfiguration,
                            $inlineStructure,
                            $fileExtensionFilter,
                            $storage->getUid(),
                            $storage->getName()
                        );
                        $rval[count($rval)] = $newbuttonData;
                    }
                }
            }
        }
        return $rval;
    }

    /**
     * @param array<string, mixed> $inlineConfiguration
     * @param array<string, mixed> $inlineStructure
     * @param int $storageId
     * @return string
     */
    private function renderAssetPickerButton(
        array $inlineConfiguration,
        array $inlineStructure,
        FileExtensionFilter $fileExtensionFilter,
        int $storageId,
        string $storageName
    ): string {
        // "type=file" fields do not define "foreign_table" in their TCA. They
        // always reference sys_file_reference, which is also what the core file
        // selector uses to build the IRRE object prefix.
        $foreignTable = (string)($inlineConfiguration['foreign_table'] ?? 'sys_file_reference');
        $allowed = implode(',', $fileExtensionFilter->getAllowedFileExtensions() ?? []);
        $currentStructureDomObjectIdPrefix = $this->inlineStackProcessor->getDomObjectIdPrefixFromStructure(
            $inlineStructure,
            $this->data['inlineFirstPid']
        );
        $objectPrefix = $currentStructureDomObjectIdPrefix . '-' . $foreignTable;

        $title = 'Add file';
        $title .= ' [' . $storageName . ']';

        $attributes = [
            'type' => 'button',
            'class' => 'btn btn-default t3js-element-browser',
            'data-mode' => 'cantosaas',
            'data-allowed-types' => $allowed,
            'data-irre-object-id' => $objectPrefix,
            'data-entry-point' => (string)$storageId,
            'title' => $title,
        ];
        if (isset($inlineConfiguration['inline']['inlineNewRelationButtonStyle'])) {
            $attributes['style'] = $inlineConfiguration['inline']['inlineNewRelationButtonStyle'];
        }

        return '<button ' . GeneralUtility::implodeAttributes($attributes, true) . '>'
            . htmlspecialchars($title)
            . '</button>';
    }
}
