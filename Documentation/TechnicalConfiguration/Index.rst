=======================
Technical Configuration
=======================

This section describes configuration that is **not performed through the TYPO3 backend**.

TypoScript / TSconfig
=====================

To use the Canto Asset Picker, the required permissions can be configured via User TSconfig or Group TSconfig:

.. code-block:: typoscript

   permissions.file.default.cantoAssetPicker = 1
   permissions.file.storage.[storageUID].cantoAssetPicker = 1

``permissions.file.default.cantoAssetPicker = 1`` enables the Canto Asset Picker by default for File Storages.

``permissions.file.storage.[storageUID].cantoAssetPicker = 1`` enables the Canto Asset Picker specifically for a particular File Storage.

Replace ``[storageUID]`` with the UID of the corresponding TYPO3 File Storage.

System Configuration
====================

No Canto- or Fairway-specific settings under ``config/system/`` are documented in the provided project configuration.

Environment Variables
=====================

Sensitive credentials such as API keys, client secrets, or other secrets should not be stored directly in publicly accessible configuration files.

For Canto SaaS FAL and Canto SaaS FAL Premium, the current code does not require any environment variables.

Canto credentials are not read from ``.env``, ``$_ENV``, ``$_SERVER``, or ``getenv()``. Instead, they are configured directly in the TYPO3 File Storage settings:

* ``appId``
* ``appSecret``
* ``cantoName``
* ``cantoDomain``
* optional ``userId``

Additional settings are configured through the TYPO3 extension configuration, site configuration, or the FlexForm of the respective File Storage.

For MDC, an additional global override is available internally:

.. code-block:: php

   $GLOBALS['CANTO_SAAS_FAL']['OVERRIDE_MDC_IS_ENABLED']

However, this is not an environment variable and is not required for standard project configuration.

PHP Configuration
=================

For Canto SaaS FAL and Canto SaaS FAL Premium, the following PHP and server requirements should be taken into account:

* **Required PHP extension:** According to the Composer configuration, ``ext-json`` is required.
* **HTTP access:** The extension uses ``guzzlehttp/guzzle`` to communicate with Canto. The TYPO3 installation must therefore be able to establish outgoing HTTPS connections to the Canto API and, where applicable, to MDC or CloudFront URLs.
* **Image processing:** For Canto preview images and for determining image dimensions, the extension uses TYPO3 image processing as well as PHP functions such as ``getimagesize()`` and file streams.
* **Additional image-processing extensions:** The Canto extension does not define direct Composer dependencies on ``ext-gd``, ``ext-imagick``, or ``ext-exif``. However, these extensions may still be required or relevant depending on TYPO3 and the configured image-processing setup.
* **TYPO3 GFX configuration:** TYPO3 image processing should be configured correctly and work properly if preview images or other image-processing features are used.
* **External streams:** For MDC or download URLs, the extension may access external cloud resources via streams. In environments with restrictive PHP or server settings, make sure the required external HTTPS connections are allowed.
* **Upload limits in Premium:** When uploading files with Canto SaaS FAL Premium, PHP and web server limits such as ``upload_max_filesize``, ``post_max_size``, ``memory_limit``, and ``max_execution_time`` may be relevant. The extension does not set its own values for these limits, so the server configuration should be adjusted to match the expected asset sizes.

Additional Configuration
========================

For the Fairway Canto integration, the following project-specific configuration areas are relevant:

* **Composer repository:** If the packages are not available via Packagist, the Fairway Composer repository must be added. The source document contains only a placeholder for the Premium repository.
* **Composer package for the Basic version:** ``fairway/canto-saas-fal``
* **Composer package for the Premium version:** ``fairway/canto-saas-fal-premium``
* **Storage driver for the Basic version:** Driver type ``Canto`` with the backend label ``Canto (DAM)``.
* **Storage FlexForm for the Basic version:** ``EXT:canto_saas_fal/Configuration/FlexForm/CantoDriver.xml``
* **Storage FlexForm for the Premium version:** ``EXT:canto_saas_fal_premium/Configuration/FlexForm/CantoDriverExtended.xml``
* **Site configuration:** The extension adds the ``canto_asset_picker_storage`` field to the site configuration, with the backend label ``Default storage to use``.
* **Asset Picker permissions:** Access to the Canto Asset Picker can be controlled via User TSconfig or Group TSconfig.
* **MDC delivery:** If features such as ``append_middleware_requests`` or ``Hide MDC-Cloud Url`` are used, the web server must ensure that the corresponding ``/download/`` requests are forwarded to TYPO3.
* **Webhooks:** If Canto webhooks are used for metadata changes, new asset versions, or deleted assets, the corresponding tokens from the TYPO3 extension configuration must also be configured in Canto.

Current Project Status
======================

The provided project information does not contain any additional Canto-specific settings in the central project configuration files:

* ``config/sites/main/config.yaml`` currently contains no Canto-specific site settings.
* ``config/system/settings.php`` currently contains no Canto-specific extension configuration.
* ``config/system/additional.php`` contains only project-specific or DDEV-related settings, for example for the database, GFX, mail, and system configuration.

For a production Canto integration, the required Canto credentials as well as optional Premium, MDC, and other storage settings must be configured for the respective TYPO3 File Storage in the backend.
