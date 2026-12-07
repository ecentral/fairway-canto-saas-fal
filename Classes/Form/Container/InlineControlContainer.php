<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Form\Container;

use Fairway\CantoSaasFal\Utility\DriverUtility;
use Fairway\CantoSaasFal\Utility\SiteConfigurationResolver;
use TYPO3\CMS\Backend\Form\InlineStackProcessor;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class InlineControlContainer extends \TYPO3\CMS\Backend\Form\Container\InlineControlContainer
{
    protected function renderPossibleRecordsSelectorTypeGroupDB(array $inlineStructure, array $inlineConfiguration): string
    {
        $buttons = parent::renderPossibleRecordsSelectorTypeGroupDB($inlineStructure, $inlineConfiguration);
        if (($storageId = $this->getTargetStorageId()) > 0
            && $this->cantoAssetPickerEnabled($inlineConfiguration, $storageId)) {
            $buttons = $this->appendButton(
                $buttons,
                $this->renderCantoAssetPickerButton($inlineConfiguration, $storageId)
            );
        }
        return $buttons;
    }

    protected function getTargetStorageId(): int
    {
        $storageId = (int)(SiteConfigurationResolver::get('canto_asset_picker_storage') ?? 0);
        if ($storageId === 0) {
            $storages = $this->getStorageRepository()->findByStorageType(DriverUtility::getDriver()::DRIVER_NAME);
            if (isset($storages[0])) {
                $storageId = $storages[0]->getUid();
            }
        }
        return $storageId;
    }

    protected function cantoAssetPickerEnabled(array $inlineConfiguration, int $storageId): bool
    {
        $UserTsConfig = $this->getBackendUser()->getTSConfig();
        $isFileBrowser = ($inlineConfiguration['overrideChildTca']['columns']['uid_local']['config']['appearance']['elementBrowserType'] ?? '') === 'file';
        $isAssetPickerAllowed = $this->getBackendUser()->isAdmin()
            || ($UserTsConfig['permissions.']['file.']['default.']['cantoAssetPicker'] ?? '0') === '1'
            || ($UserTsConfig['permissions.']['file.']['storage.'][$storageId . '.']['cantoAssetPicker'] ?? '0') === '1';
        return $isFileBrowser && $isAssetPickerAllowed;
    }

    protected function renderCantoAssetPickerButton(array $inlineConfiguration, int $storageId): string
    {
        $buttonStyle = '';
        if (isset($inlineConfiguration['inline']['inlineNewRelationButtonStyle'])) {
            $buttonStyle = ' style="' . $inlineConfiguration['inline']['inlineNewRelationButtonStyle'] . '"';
        }
        $groupFieldConfiguration = $inlineConfiguration['selectorOrUniqueConfiguration']['config'];
        $foreign_table = $inlineConfiguration['foreign_table'];
        $allowed = $groupFieldConfiguration['allowed'];
        $inlineStackProcessor = GeneralUtility::makeInstance(InlineStackProcessor::class);
        $currentStructureDomObjectIdPrefix = $inlineStackProcessor->getDomObjectIdPrefixFromStructure(
            $this->data['inlineStructure'],
            $this->data['inlineFirstPid']
        );
        $objectPrefix = $currentStructureDomObjectIdPrefix . '-' . $foreign_table;
        if (is_array($groupFieldConfiguration['appearance'])) {
            if (isset($groupFieldConfiguration['appearance']['elementBrowserAllowed'])) {
                $allowed = $groupFieldConfiguration['appearance']['elementBrowserAllowed'];
            }
        }
        $title = 'Add canto file';
        $browserParams = '|||' . $allowed . '|' . $objectPrefix . '|' . $storageId;
        $iconFactory = GeneralUtility::makeInstance(IconFactory::class);
        return '
            <button type="button" class="btn btn-default t3js-element-browser" data-mode="canto" data-params="' . $browserParams . '"
                ' . $buttonStyle . ' title="' . $title . '">
                ' . $iconFactory->getIcon('actions-online-media-add', IconSize::SMALL)->render() . '
                ' . $title . '
            </button>';
    }

    /**
     * Append the new $buttonHtml after the last button inside $origHtml.
     */
    protected function appendButton(string $origHtml, string $buttonHtml): string
    {
        $inlineControlsPosition = strpos($origHtml, 't3js-inline-controls');
        $inlineControlsClosingTagPosition = strpos($origHtml, '</div>', $inlineControlsPosition);
        return substr_replace($origHtml, $buttonHtml, $inlineControlsClosingTagPosition, 0);
    }

    protected function getUriBuilder(): UriBuilder
    {
        return GeneralUtility::makeInstance(UriBuilder::class);
    }

    protected function getStorageRepository(): StorageRepository
    {
        return GeneralUtility::makeInstance(StorageRepository::class);
    }

    protected function getBackendUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }
}
