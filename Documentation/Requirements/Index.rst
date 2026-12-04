============
Requirements
============

The technical and organizational requirements must be met before the Fairway Canto Extension can be used.

TYPO3
=====

The extension supports TYPO3 **12 LTS, 13 LTS and 14 LTS**. TYPO3 11 is no longer supported since version 1.4.0.

PHP
===

The extension requires **PHP 8.2 or later**. It is tested with:

* PHP 8.2
* PHP 8.3
* PHP 8.4

Canto
=====

A suitable **Canto** account or access is required to establish the connection.

Depending on the configuration, the following may also be required:

* Canto account or technical user
* Access to the required assets
* API access
* Appropriate API permissions
* Client ID / Client Secret or other required credentials
* Permissions for the folders, albums, or assets that should be available in TYPO3

Technical dependencies
======================

#. **PHP:**

   * Composer requirement: ``^8.2``
   * Extension Manager constraint: ``8.2.0-8.99.99``

#. **TYPO3 Core:**

   * Composer requirement: ``^12 || ^13 || 14``
   * Extension Manager constraint: ``12.4.0-14.3.99``

#. **TYPO3 filemetadata:**

   * Composer requirement: ``^12 || ^13 || 14``
   * Extension Manager constraint: ``12.4.0-14.3.99``

#. **TYPO3 filelist:**

   * Composer requirement: ``^12 || ^13 || ^14``
   * Extension Manager constraint: ``12.4.0-14.3.99``
#. **Extension key:** ``canto_saas_fal``
#. **Composer package:** ``fairway/canto-saas-fal``
#. **Required API package:** ``fairway/canto-saas-api``
#. **Required PHP extension:** ``ext-json``
#. **Composer libraries used:**

   * ``guzzlehttp/guzzle``
   * ``psr/log``

#. **Required Canto credentials:**

   * ``App id``
   * ``App secret``
   * ``Canto name``
   * ``Canto domain``

#. **TYPO3 FAL:** A File Storage with the driver type ``Canto`` must be configured.

Fairway Canto Extension
=======================

A version of the **Fairway Canto Extension** that is compatible with the TYPO3 version used by the project must be installed and activated.
