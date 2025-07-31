
# Canto SaaS FAL

## Known Issue

### Canto User and Group Permissions

#### I don't have permissions with normal backend users and groups that have integrated a Canto file mount in the backend on the FileTree.

> Issue: It must be ensured that the user or group is allowed to read or write to the local file mount. To do this, the user or group must be assigned the local file mount in addition to the Canto file mount.
>
> In addition, it must be ensured that the same processing folder is configured in Canto Storage and Local Storage. For example: 1:/_processed
> 1 stands for the ID of the local storage and _processed stands for the folder in which generated images are stored for the backend and frontend.

## Asset Picker

### Configuration

The Canto asset picker can be globally enabled/disabled for each site
in the site configuration.

In addition, the asset picker must be enabled for editors
by setting `permissions.file.default.cantoAssetPicker = 1` in user TSconfig
or `permissions.file.storage.[storageUID].cantoAssetPicker = 1`.

#### MDC

To activate MDC mode, the MDC domain name and the MDC AWS account ID must be stored in the backend in your file storage for Canto.
MDC DomainName and the MDC AWS Account ID must be stored.
In addition, the Seo Urls can then be activated so that no cloud links appear in the frontend,
but readable urls with file names from Canto.


#### Hide MDC-Cloud Url
Hide MDC-Cloud Url can be activated in the Typo3 backend under ***Admintools->Settings->Configure Extension->canto_saas_fal->Hide MDC-Cloud Url***  can be activated.

**Important**
A .htaccess, Apache or Nginx configuration must also be stored, otherwise the Seo-Urls will not work!

##### .htaccess configuration

    RewriteEngine On

    # Wenn die URL mit /download/ beginnt
    RewriteCond %{REQUEST_URI} ^/download/

    # Und die Datei existiert NICHT
    RewriteCond %{DOCUMENT_ROOT}%{REQUEST_URI} !-f
    RewriteCond %{DOCUMENT_ROOT}%{REQUEST_URI} !-d

    # Dann leite an index.php weiter, mit allen Parametern
    RewriteRule ^(.*)$ /index.php [QSA,L]

##### nginx

    location ^~ /download/ {
		 try_files $uri /index.php$is_args$args;
	}

##### Apache

    <IfModule mod_rewrite.c>
	    RewriteEngine On
		# Regel nur für /download/
		RewriteCond %{REQUEST_URI} ^/download/
        RewriteCond %{DOCUMENT_ROOT}%{REQUEST_URI} !-f
        RewriteCond %{DOCUMENT_ROOT}%{REQUEST_URI} !-d
        RewriteRule ^(.*)$ /index.php [QSA,L]
	</IfModule>
