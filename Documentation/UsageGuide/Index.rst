===========
Usage Guide
===========

TYPO3 Fileadmin and Storages
============================

TYPO3 manages files through the **File Abstraction Layer (FAL)**. Different storages can be integrated into TYPO3 file management.

The Canto integration uses this concept to make assets from the DAM available within TYPO3.

For more information about TYPO3 file management, see:

* `File storages – TYPO3 Explained <https://docs.typo3.org/m/typo3/reference-coreapi/main/en-us/ApiOverview/Fal/Administration/Storages.html>`__
* `More about file mounts – TYPO3 Explained <https://docs.typo3.org/m/typo3/reference-coreapi/11.5/en-us/ApiOverview/Backend/AccessControl/MoreAboutFileMounts/Index.html>`__
* `TYPO3 backend user groups – Getting Started <https://docs.typo3.org/m/typo3/tutorial-getting-started/main/en-us/Administration/BackendUsers/Groups.html>`__

Setting Up a Canto DAM Storage
==============================

Before editors can access Canto assets, a corresponding DAM storage must be configured in TYPO3.

Create a Storage
----------------

#. Log in to the TYPO3 backend as an administrator.
#. Open the module for managing File Storages, usually under :guilabel:`System > File Storages`.
#. Create a new File Storage.
#. Enter a descriptive name, for example ``Canto DAM``.
#. Select the storage driver ``Canto (DAM)`` provided by the extension.
#. Enter the required Canto connection details:

   * ``App id``: App ID of the Canto application.
   * ``App secret``: App secret of the Canto application.
   * ``Canto name``: Name or subdomain of the Canto instance.
   * ``Canto domain``: Domain of the Canto instance. Available values are ``canto.com``, ``canto.de``, or ``canto.global``.

#. Optionally enter ``User id (email)`` if a user-specific Canto account should be used.
#. Save the File Storage.
#. Update the database schema and then clear the TYPO3 caches.
#. Under :guilabel:`File > Filelist`, check whether the new Canto storage is displayed and whether folders, albums, and assets are loaded correctly.
#. If backend users or user groups should have access to the Canto storage, enable the required basic permissions:

   * ``Canto Files: Read``
   * ``Canto Files: Copy``

#. Optionally set ``Default storage to use`` in the site configuration if the Canto storage should be used as the default storage for the Asset Picker.
#. If required, enable the corresponding Asset Picker TSconfig for editors.

Required Configuration Data
---------------------------

The Basic version uses the following configuration fields of the Fairway Canto extension for the TYPO3 File Storage:

.. list-table::
   :header-rows: 1
   :widths: 20 20 10 50

   * - Field
     - Backend label
     - Required
     - Description
   * - ``appId``
     - App id
     - Yes
     - App ID of the Canto application used for the API connection.
   * - ``appSecret``
     - App secret
     - Yes
     - App secret of the Canto application used for the API connection.
   * - ``cantoName``
     - Canto name
     - Yes
     - Name or subdomain of the Canto instance.
   * - ``cantoDomain``
     - Canto domain
     - Yes
     - Domain of the Canto instance. Supported values: ``canto.com``, ``canto.de``, or ``canto.global``. Default: ``canto.com``.
   * - ``userId``
     - User id (email)
     - No
     - Optional user reference using the email address of a Canto user.

After successful configuration, the Canto storage appears in TYPO3 file management.

Using Canto in TYPO3 Fileadmin
==============================

The available assets can be viewed and selected in the TYPO3 backend under :guilabel:`File > Filelist`.

Open the Canto Storage
----------------------

#. Log in to the TYPO3 backend.
#. Open :guilabel:`File` in the left-hand navigation.
#. Select :guilabel:`Filelist`.
#. Select the Canto storage in the directory tree.
#. Open the required area.

Depending on the configuration and the user's permissions, the assets made available from Canto can be accessed here.

These may include:

* Images
* Graphics
* Videos
* Documents
* Other approved file types

Finding and Selecting Assets
============================

Within the connected Canto storage, users can browse and select the assets that are available for TYPO3.

Canto organizes assets using features such as folders and albums and provides different options for searching and filtering assets. Which of these functions are available through Fairway in TYPO3 depends on the extension configuration.

Select an Asset
---------------

#. Open the Canto storage.
#. Navigate to the required area or search for the required asset.
#. Check the asset using its preview, file name, and available information.
#. Select the asset.
#. Confirm the selection in TYPO3.

The assets continue to be managed centrally in Canto and are made available in TYPO3 through Fairway.

Using Images in Content Elements
================================

Canto images can be used wherever a TYPO3 content element provides a suitable image or media field.

Typical examples include:

* **Text & Images**
* **Text & Media**
* **Images Only**
* Project-specific content elements with image fields

The available content elements depend on the individual TYPO3 installation.

Add an Image
------------

#. Open the required page under :guilabel:`Web > Page`.
#. Edit an existing content element or create a new one.
#. Open the :guilabel:`Images` section.
#. Select :guilabel:`Add image` or :guilabel:`Add media file`.
#. Open the Canto storage in the TYPO3 file picker.
#. Navigate to the required asset or search for it.
#. Select the required image.
#. Confirm the selection.
#. Save the content element.

The selected Canto asset is now linked to the content element.

Selecting Multiple Images
=========================

If the content element supports multiple images, several assets from Canto can be selected.

#. Open the file or asset picker.
#. Select the Canto storage.
#. Select the required images.
#. Confirm the selection.
#. If necessary, adjust the order of the images in the content element.
#. Save the content element.

Using Metadata
==============

Assets from Canto can contain additional metadata.

This may include:

* Title
* Description
* Keywords
* Alternative text
* Copyright or author information
* Usage information
* Other metadata maintained in Canto

Which metadata is made available in TYPO3 through Fairway depends on the extension configuration.

Alternative Text
----------------

Depending on the configuration, metadata imported from Canto can be supplemented or overridden for the specific use of an asset within a TYPO3 content element.

For images, always check whether a suitable **alternative text** is available.

Editing the Image Crop
======================

For appropriately configured image fields, the TYPO3 image editor can be used with Canto assets.

Set the Image Crop
------------------

#. Open the content element containing the selected image.
#. Select the editing option for the image.
#. Open :guilabel:`Crop`.
#. Set the required image area.
#. Apply the changes.
#. Save the content element.

The original asset in Canto is not changed. The crop only affects this specific use of the image within TYPO3.

Using Videos from Canto
=======================

Videos from Canto can be used in content elements if the corresponding content element or media field supports the file type.

Add a Video
-----------

#. Open the required page under :guilabel:`Web > Page`.
#. Edit an existing content element or create a new one.
#. Open the :guilabel:`Media` section.
#. Select :guilabel:`Add media file`.
#. Open the Canto storage in the file picker.
#. Navigate to the required video or search for it.
#. Select the video.
#. Confirm the selection.
#. Save the content element.

.. note::
   Supported video formats and the way files are provided through Fairway depend on the individual TYPO3, Canto, and Fairway configuration.

Replacing an Asset
==================

To replace an asset that is already being used with another asset from Canto:

#. Open the relevant content element.
#. Go to the :guilabel:`Images` or :guilabel:`Media` section.
#. Remove the existing media reference.
#. Select :guilabel:`Add image` or :guilabel:`Add media file`.
#. Open the Canto storage.
#. Find and select the new asset.
#. Confirm the selection.
#. Save the content element.
#. Check the result on the website.
