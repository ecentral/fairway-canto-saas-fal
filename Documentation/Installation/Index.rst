============
Installation
============

Installation via Composer
=========================

The Fairway Canto extension is installed via Composer.

.. code-block:: bash

   composer require fairway/canto-saas-fal

Afterwards, the usual TYPO3 steps for activating or updating the extension must be carried out.

After installing the Canto extension via Composer, the following steps are required or should be taken into account:

* **Update the database schema:** This is required because the extension defines the ``sys_file_canto_album`` table in ``ext_tables.sql`` for mapping Canto albums.
* **Clear the TYPO3 caches:** This is required after installation or activation so that the Canto driver, TCA extensions, backend routes, middleware, TypoScript configuration, and services are loaded correctly.
* **Configure the extension:** A TYPO3 File Storage using the Canto driver must be created or configured. The required Canto connection and configuration fields must be provided.
* **Install additional dependencies:** No further manual installation steps are required. Required PHP extensions and libraries are defined and installed through Composer.
* **Set up scheduled tasks:** The extension does not define any traditional TYPO3 Scheduler tasks. However, several console commands are available and can be automated via cron or the TYPO3 Scheduler if required.
