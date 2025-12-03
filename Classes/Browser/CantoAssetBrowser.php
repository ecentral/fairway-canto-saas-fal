<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Browser;

use Fairway\CantoSaasFal\Resource\CantoClientFactory;
use Fairway\CantoSaasFal\Resource\NoCantoStorageException;
use Fairway\CantoSaasFal\Resource\Repository\CantoRepository;
use Fairway\CantoSaasFal\Utility\DriverUtility;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\ElementBrowser\AbstractElementBrowser;
use TYPO3\CMS\Backend\ElementBrowser\ElementBrowserInterface;
use TYPO3\CMS\Backend\Tree\View\LinkParameterProviderInterface;
use TYPO3\CMS\Core\Resource\ResourceStorage;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\VersionNumberUtility;
use TYPO3\CMS\Core\View\FluidViewAdapter;

if (version_compare(VersionNumberUtility::getCurrentTypo3Version(), '13.0.0', '>')) {
    final class CantoAssetBrowser extends AbstractElementBrowser implements ElementBrowserInterface, LinkParameterProviderInterface
    {
        protected ResourceStorage $storage;

        public const IDENTIFIER = 'cantosaas';
        protected string $identifier = self::IDENTIFIER;

        /**
         * @param ServerRequestInterface $request
         * @throws NoCantoStorageException
         */
        protected function initialize(ServerRequestInterface $request): void
        {
            parent::initialize($request);

            $this->initializeStorage();
            $this->pageRenderer->loadJavaScriptModule('@fairway/canto-saas-fal/BrowseCantoAssetsV12.js');

            $this->pageRenderer->addCssFile('EXT:canto_saas_fal/Resources/Public/Css/CantoAssetBrowser.css');
            $this->pageRenderer->addCssFile('EXT:canto_saas_fal/Resources/Public/Css/CantoFonts.css');
        }

        protected function getBodyTagAttributes(): array
        {
            return [
                'data-mode'                    => 'canto',
                'data-storage-uid'             => (string)$this->storage->getUid(),
                'data-allowed-file-extensions' => explode('|', $this->bparams)[3] ?? ''
            ];
        }

        public function render(): string
        {
            $templateView = $this->view;
            $templateView = (fn ($templateView): FluidViewAdapter => $templateView)($templateView);

            $contentOnly = (bool)($this->getRequest()->getQueryParams()['contentOnly'] ?? false);
            $this->pageRenderer->setTitle($this->getLanguageService()->sL('LLL:EXT:canto_saas_fal/Resources/Private/Language/locallang_be.xlf:canto_asset_browser.title'));

            $domain = $this->getAssetPickerDomain();

            /** @var CantoClientFactory $cantoClientFactory */
            $cantoClientFactory = GeneralUtility::makeInstance(CantoClientFactory::class);
            $client = $cantoClientFactory->createClientFromDriverConfiguration($this->storage->getConfiguration());
            $client->authorizeWithClientCredentials();
            $accessToken = $client->getAccessToken();
            $getApiUrl = $client->getApiUrl();
            $apiUrl = $client->getApiUrl() . 'tree/';

            $cantoHierarchy = $cantoClientFactory->getCantoHierarchy($apiUrl, $client->getAccessToken());

            $albumId = $this->getRequest()->getQueryParams()['albumId'] ?? '';
            $albumContents = [];
            $selectedAlbumId = '';

            if (!empty($albumId)) {
                $selectedAlbumId = $albumId;
                $albumContents = $cantoClientFactory->getCantoAlbumContents($albumId, $accessToken, $getApiUrl);
            }

            /** @var CantoRepository $cantoRepository */
            $cantoRepository = GeneralUtility::makeInstance(CantoRepository::class);
            $cantoRepository->initialize($this->storage->getUid(), $this->storage->getConfiguration());
            $folderTree = $cantoRepository->getFolderIdentifierTree('name', 'ascending');

            $templateView->assignMultiple([
                'storage'           => $this->storage,
                'assetPickerDomain' => $domain,
                'token'             => $client->getAccessToken(),
                'folderTree'        => $folderTree,
                'tree'              => $cantoHierarchy,
                'albumContents'     => $albumContents,
                'selectedAlbumId'   => $selectedAlbumId
            ]);

            $content = $this->view->render('CantoAssetBrowser/Search');
            if ($contentOnly) {
                return $content;
            }

            $this->pageRenderer->setBodyContent('<body ' . $this->getBodyTagParameters() . '>' . $content);
            return $this->pageRenderer->render();
        }

        /**
         * Needs to stay to prevent error with phpstan because of wrong parent return declaration.
         * @param mixed[] $data
         * @return array
         */
        public function processSessionData($data): array
        {
            return [
                $data,
                false
            ];
        }

        public function getScriptUrl(): string
        {
            $thisScript = (string)$this->uriBuilder->buildUriFromRoute(
                $this->getRequest()->getAttribute('route')->getOption('_identifier')
            );
            return $thisScript;
        }

        public function getUrlParameters(array $values): array
        {
            return [
                'mode'    => 'canto',
                'bparams' => $this->bparams
            ];
        }

        public function isCurrentlySelectedItem(array $values): bool
        {
            return false;
        }

        /**
         * @throws NoCantoStorageException
         */
        protected function initializeStorage(): void
        {
            $storageId = (int)(explode('|', $this->bparams)[5] ?? 0);
            $this->storage = $this->findStorageById($storageId);
        }

        protected function initializeView(): void
        {
            $view = $this->moduleTemplate->getView();
            $view->setLayoutRootPaths([
                100 => 'EXT:canto_saas_fal/Resources/Private/Layouts/'
            ]);
            $view->setPartialRootPaths([
                100 => 'EXT:canto_saas_fal/Resources/Private/Partials/',
            ]);
            $view->setTemplateRootPaths([
                100 => 'EXT:canto_saas_fal/Resources/Private/Templates/CantoAssetBrowser/'
            ]);
        }

        /**
         * @throws NoCantoStorageException
         */
        protected function findStorageById(int $storageId): ResourceStorage
        {
            $storage = $this->getStorageRepository()->findByUid($storageId);
            if ($storage === null || $storage->getDriverType() !== DriverUtility::getDriver()::DRIVER_NAME) {
                throw new NoCantoStorageException('Invalid canto storage given.', 1628164687);
            }
            return $storage;
        }

        protected function getStorageRepository(): StorageRepository
        {
            return GeneralUtility::makeInstance(StorageRepository::class);
        }

        public function getAssetPickerDomain(): string
        {
            $domain = $this->storage->getConfiguration()['cantoDomain'] ?? '';
            if (!is_string($domain) || $domain === '') {
                throw new \Exception('Pixelboxx-Domain does not seem to be configured for %d', $this->storage->getUid());
            }
            return $domain;
        }
    }
} else {
    final class CantoAssetBrowser
    {

    }
}
