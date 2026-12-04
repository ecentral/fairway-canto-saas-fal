### Update
2.0.0 - Add TYPO3 v14 support
1.4.0 - TYPO3 v11 and PHP below 8.2 are no longer supported, the extension now requires TYPO3 v12 or v13 and PHP 8.2. Fix file list error when a public URL is generated without a file object, add TYPO3 documentation and SVG extension icon, normalize GPL license text
1.3.2 - Fix broken PDF preview generation, failed previews are generated again once Canto is reachable, update command and repository API usage for TYPO3 v13
1.3.1 - Faster scheduler commands with batch processing, resolve PDF preview dimensions before TYPO3 processing, use the Canto preview for non-image files instead of the first page rendered by MDC
1.3.0 - TYPO3 v13 support. The Canto storage is now read-only unless the CantoSaasFalPremium extension is installed. MDC domain and AWS account ID are configured in the storage, the separate metadata and storage configuration was removed and the Canto asset picker can no longer be disabled. Content security policies added for the backend
1.2.0 - User and group rights for Canto have been added. These can now be customized in the backend under Users and Groups, Canto Files, and Canto Folder.
1.1.2 - Fix extractor metadata import
1.1.1 - MDC Cloud Url revised
1.1.0 - RequestMiddleware added so that MDC urls can be hidden
1.0.9 - Filecropping fix for v12 and v13, append filename from custom seo parameter
1.0.8 - Implemented Canto folder structure with hierarchy display, access token configuration, CSS adjustments and updated dependencies
1.0.7.6.2 - Fix images height greater 0 for frontend
1.0.7.6.1 - Fix images size greater 0 for frontend
1.0.7.6 - Fix image dimension in backend and file preview link with wrong asset type link
1.0.7.5 - Fixing the ‘out of memory’ exception in the extractor for category mapping
1.0.7.4 - Append frontend output for mdc assets url and append handling for different content elements
1.0.7.3 - Fix ElementAssestBrowser for Typo3 11 and 10 and append a fallback class ElementAssetBrowserV11AndV10 and append maxitems for canto asset browser button
1.0.7.2 - Fixed the problem of missing height and width after attaching to a content element without calling the file tree in the side menu
1.0.7.1 - Fix wrong storageUid handling and warnings
1.0.7.0 - Implementation of a new file browser for the V12
1.0.6.73 - A check for the modified timestamp has been added. Only processed images modified in Canto are now deleted
1.0.6.7 - Fix wrong cli handling in combintaion with scheduler commands
1.0.6.6 - Fix wrong driver SyncMetaDataCategoriesEventListener Handling
1.0.6.5 - New handle category mapping in EventListener
1.0.6.4 - Append new Command job for clear the canto file cache and delete frontend processed images
1.0.6.3 - Change preview image size for typo3 backend
1.0.6.2 - Fix performace on backend and fronted filelisting
1.0.6.1 - Fix router handling of AfterFormEnginePageInitializedEventListener
1.0.6.0 - Update for TYPO3 v12
1.0.5.0 - Fix missing check of file source and append filedriver check
