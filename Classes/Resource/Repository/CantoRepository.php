<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Resource\Repository;

use Fairway\CantoSaasApi\Client;
use Fairway\CantoSaasApi\Endpoint\Authorization\AuthorizationFailedException;
use Fairway\CantoSaasApi\Endpoint\Authorization\NotAuthorizedException;
use Fairway\CantoSaasApi\Http\Asset\GetContentDetailsRequest;
use Fairway\CantoSaasApi\Http\Asset\SearchRequest;
use Fairway\CantoSaasApi\Http\Authorization\OAuth2Request;
use Fairway\CantoSaasApi\Http\InvalidResponseException;
use Fairway\CantoSaasApi\Http\LibraryTree\GetDetailsRequest;
use Fairway\CantoSaasApi\Http\LibraryTree\GetTreeRequest;
use Fairway\CantoSaasApi\Http\LibraryTree\ListAlbumContentRequest;
use Fairway\CantoSaasFal\Domain\Model\Dto\AssetSearch;
use Fairway\CantoSaasFal\Domain\Model\Dto\AssetSearchResponse;
use Fairway\CantoSaasFal\Resource\CantoClientFactory;
use Fairway\CantoSaasFal\Resource\Event\BeforeLocalFileProcessingEvent;
use Fairway\CantoSaasFal\Utility\CantoUtility;
use Fairway\CantoSaasFal\Utility\DriverUtility;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\EventDispatcher\EventDispatcher;
use TYPO3\CMS\Core\Http\ApplicationType;
use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Core\Resource\Exception\FolderDoesNotExistException;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\PathUtility;

class CantoRepository
{
    public const REGISTRY_NAMESPACE = 'cantoSaasFal';
    public const CANTO_CACHE_TAG_BLUEPRINT = 'canto_storage_%s';

    /**
     * The session token is valid for 30 days.
     * This property contains the time in seconds, until the token should be renewed.
     * Default: 29 days
     */
    protected int $sessionTokenValid = 2505600;

    protected Client $client;

    protected Registry $registry;

    protected FrontendInterface $cantoFolderCache;

    protected FrontendInterface $cantoFileCache;

    protected array $driverConfiguration;

    protected int $storageUid;

    protected string $cantoCacheTag;

    protected EventDispatcher $dispatcher;

    protected ExtensionConfiguration $extensionConfiguration;

    public function __construct(
        Registry $registry,
        FrontendInterface $cantoFolderCache,
        FrontendInterface $cantoFileCache,
        EventDispatcher $dispatcher
    ) {
        $this->registry = $registry;
        $this->cantoFolderCache = $cantoFolderCache;
        $this->cantoFileCache = $cantoFileCache;
        $this->dispatcher = $dispatcher;

        $this->extensionConfiguration = new ExtensionConfiguration();
    }

    /**
     * @throws AuthorizationFailedException
     */
    public function initialize(int $storageUid, array $driverConfiguration): void
    {
        $this->driverConfiguration = $driverConfiguration;
        $this->storageUid = $storageUid;
        $this->cantoCacheTag = sprintf(self::CANTO_CACHE_TAG_BLUEPRINT, $this->storageUid);
        $this->client = $this->buildCantoClient();
        $this->authenticateAgainstCanto();
    }

    public function getCantoCacheTag(): string
    {
        return $this->cantoCacheTag;
    }

    public function setSessionTokenValid(int $sessionTokenValid): void
    {
        $this->sessionTokenValid = $sessionTokenValid;
    }

    public function getClient(): Client
    {
        return $this->client;
    }

    public function getDriverConfiguration(): array
    {
        return $this->driverConfiguration;
    }

    /**
     * @throws InvalidResponseException
     * @throws NotAuthorizedException
     */
    public function search(AssetSearch $search): AssetSearchResponse
    {
        $request = new SearchRequest();
        $request->setKeyword($search->getKeyword())
            ->setTags($search->getTags())
            ->setKeywords($search->getCategories())
            ->setSearchInField($search->getSearchInField())
            ->setStart($search->getStart())
            ->setLimit($search->getLimit())
            ->setApproval($search->getStatus())
            ->setScheme($search->getScheme());
        $response = $this->client->asset()->search($request);
        $assetSearchResponse = new AssetSearchResponse();

        return $assetSearchResponse
            ->setFound($response->getFound())
            ->setResults($response->getResults());
    }

    /**
     * @throws FolderDoesNotExistException
     */
    public function getFolderDetails(string $scheme, string $folderIdentifier): array
    {
        $combinedIdentifier = CantoUtility::buildCombinedIdentifier($scheme, $folderIdentifier);
        $cacheIdentifier = $this->buildValidCacheIdentifier($combinedIdentifier);
        if ($this->cantoFolderCache->has($cacheIdentifier)) {
            $cacheItem = $this->cantoFolderCache->get($cacheIdentifier);
            if (is_array($cacheItem)) {
                return $cacheItem;
            }
        }

        $request = new GetDetailsRequest($folderIdentifier, $scheme);
        try {
            $response = $this->client->libraryTree()->getDetails($request);
        } catch (NotAuthorizedException $e) {
            try {
                $this->forceReauthentication();
                $response = $this->client->libraryTree()->getDetails($request);
            } catch (NotAuthorizedException | InvalidResponseException | AuthorizationFailedException $e) {
                throw new FolderDoesNotExistException(
                    'Folder "' . $folderIdentifier . '" does not exist.',
                    1626950904,
                    $e
                );
            }
        } catch (InvalidResponseException $e) {
            throw new FolderDoesNotExistException(
                'Folder "' . $folderIdentifier . '" does not exist.',
                1626950904,
                $e
            );
        }
        $result = $response->getResponseData();
        $this->setFolderCache($combinedIdentifier, $result);
        return $result;
    }

    public function setFolderCache(string $folderIdentifier, array $result): void
    {
        $cacheIdentifier = $this->buildValidCacheIdentifier($folderIdentifier);
        if (!$this->cantoFolderCache->has($cacheIdentifier)) {
            $this->cantoFolderCache->set(
                $cacheIdentifier,
                $result,
                [$this->cantoCacheTag]
            );
        }
    }

    public function getFileDetails(string $scheme, string $fileIdentifier, bool $useCache=true): ?array
    {
        $combinedIdentifier = CantoUtility::buildCombinedIdentifier($scheme, $fileIdentifier);
        $cacheIdentifier = $this->buildValidCacheIdentifier($combinedIdentifier);

        if ($useCache && $this->cantoFileCache->has($cacheIdentifier)) {
            $cachedItem = $this->cantoFileCache->get($cacheIdentifier);
            if (!is_array($cachedItem)) {
                return null;
            }

            return $cachedItem;
        }

        $request = new GetContentDetailsRequest($fileIdentifier, $scheme);
        try {
            $response = $this->client->asset()->getContentDetails($request);
        } catch (NotAuthorizedException $e) {
            try {
                $this->forceReauthentication();
                $response = $this->client->asset()->getContentDetails($request);
            } catch (NotAuthorizedException | InvalidResponseException | AuthorizationFailedException $e) {
                return null;
            }
        } catch (InvalidResponseException $e) {
            return null;
        }
        $result = $this->enrichFileDataWithResolvedDimensions($response->getResponseData());
        $this->setFileCache($combinedIdentifier, $result);

        return $result;
    }

    /**
     * @return array{width: int, height: int}
     */
    public function resolveFileDimensions(array $fileData): array
    {
        $width = (int)($fileData['width'] ?? 0);
        $height = (int)($fileData['height'] ?? 0);
        $extension = strtolower(PathUtility::pathinfo((string)($fileData['name'] ?? ''), PATHINFO_EXTENSION));
        if ($extension !== 'pdf') {
            if ($width > 0 && $height > 0) {
                return ['width' => $width, 'height' => $height];
            }
            return ['width' => $width, 'height' => $height];
        }

        $previewUrl = $fileData['url']['directUrlPreview'] ?? null;
        if (!is_string($previewUrl) || $previewUrl === '') {
            return ['width' => $width, 'height' => $height];
        }

        $temporaryPath = GeneralUtility::tempnam('canto_pdf_preview_', '.jpg');
        try {
            $fileContentReadStream = $this->client
                ->asset()
                ->getAuthorizedUrlContent($previewUrl)
                ->getBody()
                ->detach();
            $tempFileWriteStream = fopen($temporaryPath, 'w');
            stream_copy_to_stream($fileContentReadStream, $tempFileWriteStream);
            fclose($tempFileWriteStream);

            $imageSize = @getimagesize($temporaryPath);
            if (is_array($imageSize) && !empty($imageSize[0]) && !empty($imageSize[1])) {
                return [
                    'width' => (int)$imageSize[0],
                    'height' => (int)$imageSize[1],
                ];
            }
        } catch (\Throwable $e) {
            return ['width' => $width, 'height' => $height];
        } finally {
            if (is_file($temporaryPath)) {
                @unlink($temporaryPath);
            }
        }

        return ['width' => $width, 'height' => $height];
    }

    protected function enrichFileDataWithResolvedDimensions(array $fileData): array
    {
        $dimensions = $this->resolveFileDimensions($fileData);
        if ($dimensions['width'] > 0) {
            $fileData['width'] = $dimensions['width'];
        }
        if ($dimensions['height'] > 0) {
            $fileData['height'] = $dimensions['height'];
        }

        return $fileData;
    }

    public function setFileCache(string $fileIdentifier, array $result): void
    {
        $cacheIdentifier = $this->buildValidCacheIdentifier($fileIdentifier);
        if (!$this->cantoFileCache->has($cacheIdentifier)) {
            $this->cantoFileCache->set(
                $cacheIdentifier,
                $result,
                [$this->cantoCacheTag]
            );
        }
    }

    public function getFileForLocalProcessing(string $fileIdentifier, bool $preview = true): string
    {
        $scheme = CantoUtility::getSchemeFromCombinedIdentifier($fileIdentifier);
        $identifier = CantoUtility::getIdFromCombinedIdentifier($fileIdentifier);
        $useMdc = CantoUtility::isMdcActivated($this->driverConfiguration);
        $fileData = $this->getFileDetails($scheme, $identifier);

        if ($fileData == null) {
            $extensionPath = \TYPO3\CMS\Core\Utility\ExtensionManagementUtility::extPath('canto_saas_fal');

            // Relativer Pfad zum Bild innerhalb der Extension
            $imagePath = 'Resources/Public/Images/fallback.png';

            // Vollständiger Pfad zum Bild
            $fullImagePath = $extensionPath . $imagePath;
            $driverClass = DriverUtility::getDriver();
            $driverClass::$transientCachedFiles[] = $fullImagePath;
            return $fullImagePath;
        }
        if (Environment::isCli() || ApplicationType::fromRequest($GLOBALS['TYPO3_REQUEST'])->isFrontend()) {
            if ($scheme === 'image') {
                $preview = false;
            }
        }
        $event = new BeforeLocalFileProcessingEvent($fileData, $scheme, $preview);
        $this->dispatcher->dispatch($event);
        $sourcePath = $event->getSourcePath();
        if ($sourcePath === null) {
            throw new \RuntimeException(
                sprintf('Getting original url for file %s failed.', $fileIdentifier),
                1627391514
            );
        }
        $temporaryPath = GeneralUtility::tempnam('canto_clone_', '.' . $event->getFileExtension());
        if ($useMdc && $scheme === 'image') {
            return '';
        }
        $this->downloadCantoFile($temporaryPath, $sourcePath, $fileIdentifier);

        touch($temporaryPath, CantoUtility::buildTimestampFromCantoDate($fileData['default']['Date modified']));
        if (!file_exists($temporaryPath)) {
            throw new \RuntimeException(
                'Copying file "' . $fileIdentifier . '" to temporary path "' . $temporaryPath . '" failed.',
                1320577649
            );
        }
        $driverClass = DriverUtility::getDriver();
        $driverClass::$transientCachedFiles[] = $temporaryPath;
        return $temporaryPath;
    }

    private function downloadCantoFile(string $temporaryPath, ?string $sourcePath, string $fileIdentifier): void
    {
        try {
            try {
                $response = $this->client->asset()->getAuthorizedUrlContent($sourcePath);
            } catch (NotAuthorizedException $e) {
                $this->forceReauthentication();
                $response = $this->client->asset()->getAuthorizedUrlContent($sourcePath);
            }
            $fileContentReadStream = $response->getBody()->detach();
            $tempFileWriteStream = fopen($temporaryPath, 'w');
            stream_copy_to_stream($fileContentReadStream, $tempFileWriteStream);
            fclose($tempFileWriteStream);
        } catch (NotAuthorizedException | InvalidResponseException | AuthorizationFailedException $e) {
            throw new \RuntimeException(
                sprintf('Getting original file content for file %s failed.', $fileIdentifier),
                1627549128
            );
        }
    }

    public const IMAGE_MIME_TYPE = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'bmp'  => 'image/bmp',
        'webp' => 'image/webp',
        'tiff' => 'image/tiff',
        'tif'  => 'image/tiff',
        'svg'  => 'image/svg+xml',
        'ico'  => 'image/vnd.microsoft.icon',
        'heic' => 'image/heic',
        'heif' => 'image/heif',
        'avif' => 'image/avif',
        'x-icon' => 'image/x-icon'
    ];

    public function generateMdcUrl(string $assetId, string $mdcDocumentType, string $mimetype, bool $srcForImage = false): string
    {
        $domain = $this->driverConfiguration['mdcDomainName'];
        $awsAccountId = $this->driverConfiguration['mdcAwsAccountId'];
        if ($srcForImage) {
            if (in_array($mimetype, CantoRepository::IMAGE_MIME_TYPE)) {
                return sprintf('https://%s/image/%s/image_%s/', $domain, $awsAccountId, $assetId);
            }
        } else {
            if ($mdcDocumentType == 'video' || $mdcDocumentType == 'image' || $mdcDocumentType == 'document') {
                return sprintf('https://%s/asset/%s/%s_%s/', $domain, $awsAccountId, $mdcDocumentType, $assetId);
            }
        }
        return sprintf('https://%s/rendition/%s/image_%s/', $domain, $awsAccountId, $assetId);
    }

    public function getFilesInFolder(
        string $folderIdentifier,
        int $start,
        int $limit,
        string $sortBy = ListAlbumContentRequest::SORT_BY_TIME,
        string $sortDirection = ListAlbumContentRequest::SORT_DIRECTION_ASC
    ): array {
        $request = new ListAlbumContentRequest($folderIdentifier);
        $request->setSortBy($sortBy)
            ->setSortDirection($sortDirection)
            ->setLimit($limit)
            ->setStart($start);
        try {
            $response = $this->client->libraryTree()->listAlbumContent($request);
        } catch (InvalidResponseException | NotAuthorizedException $e) {
            return [];
        }
        return $response->getResults();
    }

    public function countFilesInFolder(string $folderIdentifier): int
    {
        $request = new ListAlbumContentRequest($folderIdentifier);
        $request->setLimit(1);
        try {
            $response = $this->client->libraryTree()->listAlbumContent($request);
        } catch (InvalidResponseException | NotAuthorizedException $e) {
            return 0;
        }
        return $response->getFound();
    }

    public function getFolderIdentifierTree(string $sortBy, string $sortDirection): array
    {
        $treeIdentifier = sha1($this->storageUid . $sortBy . $sortDirection);
        $cacheIdentifier = sprintf('fulltree_%s', $treeIdentifier);
        if ($this->cantoFolderCache->has($cacheIdentifier)) {
            return $this->cantoFolderCache->get($cacheIdentifier);
        }

        try {
            $folderIdentifier = '';
            if ($this->driverConfiguration['rootFolderScheme'] === CantoUtility::SCHEME_FOLDER
                && $this->driverConfiguration['rootFolder'] !== '') {
                $folderIdentifier = $this->driverConfiguration['rootFolder'];
            }
            $response = $this->client->libraryTree()->getTree(new GetTreeRequest($folderIdentifier));
            $folderTree = $this->buildFolderTree($response->getResults());
            $this->cantoFolderCache->set(
                $cacheIdentifier,
                $folderTree,
                [$this->cantoCacheTag]
            );
        } catch (NotAuthorizedException | InvalidResponseException $e) {
            return [];
        }
        return $folderTree ?: [];
    }

    protected function buildFolderTree(array $treeItems): array
    {
        $folderIdentifiers = [];
        foreach ($treeItems as $folder) {
            $folderIdentifier = CantoUtility::buildCombinedIdentifier($folder['scheme'], $folder['id']);
            $folderIdentifiers[$folderIdentifier] = $this->buildFolderTree($folder['children'] ?? []);
            $this->setFolderCache($folderIdentifier, $folder);
        }
        return $folderIdentifiers;
    }

    protected function buildValidCacheIdentifier(string $cacheIdentifier): string
    {
        return sha1($cacheIdentifier);
    }

    /**
     * @throws AuthorizationFailedException
     */
    protected function authenticateAgainstCanto(): void
    {
        $accessTokenValidKey = sprintf('accessTokenForStorage%sValidUntil', $this->storageUid);
        $accessTokenKey = sprintf('accessTokenForStorage%s', $this->storageUid);
        $accessTokenValid = $this->registry->get(self::REGISTRY_NAMESPACE, $accessTokenValidKey, 0);
        $accessToken = $this->registry->get(self::REGISTRY_NAMESPACE, $accessTokenKey);
        $now = (new \DateTime())->getTimestamp();

        if ($accessToken === null || $accessTokenValid < $now) {
            $accessToken = $this->client
                ->authorizeWithClientCredentials(
                    $this->driverConfiguration['userId'] ?? '',
                    $this->driverConfiguration['scope'] ?? OAuth2Request::SCOPE_ADMIN
                )
                ->getAccessToken();
            $this->registry->set(self::REGISTRY_NAMESPACE, $accessTokenKey, $accessToken);
            $this->registry->set(
                self::REGISTRY_NAMESPACE,
                $accessTokenValidKey,
                $now + $this->sessionTokenValid
            );
        }
        $this->client->setAccessToken($accessToken);
    }

    /**
     * Discards the persisted access token and authenticates again.
     * Canto can invalidate sessions server-side long before the locally
     * stored validity window expires (e.g. when another system authorizes
     * with the same app credentials).
     */
    protected function forceReauthentication(): void
    {
        $this->registry->remove(self::REGISTRY_NAMESPACE, sprintf('accessTokenForStorage%s', $this->storageUid));
        $this->registry->remove(self::REGISTRY_NAMESPACE, sprintf('accessTokenForStorage%sValidUntil', $this->storageUid));
        $this->authenticateAgainstCanto();
    }

    protected function buildCantoClient(): Client
    {
        /** @var CantoClientFactory $cantoClientFactory */
        $cantoClientFactory = GeneralUtility::makeInstance(CantoClientFactory::class);
        return $cantoClientFactory->createClientFromDriverConfiguration($this->driverConfiguration);
    }
}
