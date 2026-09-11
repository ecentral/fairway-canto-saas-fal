============
Requirements
============

The technical and organizational requirements must be met before the Fairway Canto Extension can be used.

TYPO3
=====

The source documentation lists TYPO3 versions **11, 12 and 13** as supported. It also contains Composer requirements of ``^12 || ^13`` and an Extension Manager constraint of ``10.4.0-13.4.99``. These version statements should be reconciled before publication.

PHP
===

Supported PHP versions listed in the source documentation:

* PHP 8.2
* PHP 8.3
* PHP 8.4

The Composer requirement is documented as ``^8``.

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

The source documentation lists the following technical dependencies:

#. **PHP:** ``^8``
#. **TYPO3 Core:**

   * Composer requirement: ``^12 || ^13``
   * Extension Manager constraint: ``10.4.0-13.4.99``

#. **TYPO3 filemetadata:**

   * Composer requirement: ``^12 || ^13``
   * Extension Manager constraint: ``10.4.0-13.4.99``

#. **TYPO3 filelist:** Composer requirement ``^12 || ^13``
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
