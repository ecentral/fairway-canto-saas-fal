========
Features
========

The **Fairway Canto Extension** integrates **Canto as a Digital Asset Management (DAM) system** into TYPO3.

The main features include:

* Integration of **Canto with TYPO3**
* Canto available as a storage in TYPO3
* Access to assets that are centrally managed in Canto
* Use of Canto assets in TYPO3 content elements
* Support for images, videos, documents, and other approved file types
* Selection of Canto assets through the TYPO3 file picker
* Use of asset metadata within TYPO3
* Navigation through the asset structure available in Canto
* Search for assets
* Use of images with TYPO3 features such as image cropping

Basic Version
=============

The **Basic Version** provides the core integration between Canto and TYPO3 file management.

The main features include:

* **Integration of Canto images in TYPO3:** Images from Canto can be used directly in TYPO3 content elements and displayed on the website.
* **User and group permissions:** Read permissions for Canto images and folders can be defined in TYPO3. This controls which assets are visible and available in the TYPO3 file tree.
* **Dedicated asset browser:** A separate asset browser with an integrated search function is available independently of the TYPO3 file tree. Canto files can also be accessed through the standard TYPO3 file tree.
* **Flexible file integration:** Files can be included either as download links or displayed directly as images in the frontend.
* **Automated synchronization:** Assets can be synchronized from Canto to TYPO3 automatically using a configurable scheduler. This can be handled by a TYPO3 Scheduler task or a server-side cron job.

Premium Version
===============

The **Premium Version** provides additional features for more advanced Canto integrations in TYPO3.

The additional features include:

* **Bidirectional synchronization:** In addition to importing assets from Canto, images can also be uploaded from TYPO3 to Canto. Assets can be deleted, renamed, and updated with new metadata.
* **Use of MDC URLs:** Instead of importing images into TYPO3, assets can be delivered directly through cloud-based MDC links. This can reduce local storage requirements and improve delivery efficiency.
* **Custom MDC URLs:** Custom file names can be used for assets delivered through MDC links.
* **URL masking:** TYPO3 can display an internal URL instead of the direct cloud URL, so website visitors do not see that the asset is delivered from the cloud.
* **Configurable master image size:** The default image size can be configured individually. In the Basic Version, the maximum master image size is fixed at 2048 px.
* **Root folder definition:** A specific folder can be defined as the starting point of the Canto file tree in the TYPO3 backend.
* **Root folder schema:** The file tree can be configured to display only folders or both folders and archives.
* **Scope definition:** The visible asset scope can be controlled according to Canto roles such as Admin, Contributor, or Consumer.
* **Advanced metadata processing:** Categories and metadata can be exported from Canto to TYPO3 and mapped to TYPO3 file metadata fields or to the TYPO3 category tree.
* **Metadata synchronization:** Metadata changes made in TYPO3 can be synchronized back to Canto.
* **Advanced user and group permissions for Canto SaaS:**

  * **Folders:** Write, add, delete, and recursive delete permissions.
  * **Files:** Write, add, rename, delete, and edit metadata permissions.
  * **Planned folder features:** Rename, move, and copy.
  * **Planned file features:** Replace, move, and copy.
