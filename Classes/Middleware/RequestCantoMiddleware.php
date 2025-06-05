<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class RequestCantoMiddleware implements MiddlewareInterface
{
    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        $path = $request->getUri()->getPath();

        // Muster: /download/{assetType}/{mdcDocumentType}/{assetId}/{hashedParameter}/{filename}
        if (preg_match('#^/download/([a-zA-Z0-9=]+)/([a-zA-Z0-9]+)/(asset|rendition)/(image|video|document)/([a-zA-Z0-9=]+)/([a-zA-Z0-9=]+)/([a-zA-Z0-9\.\-_%]+)$#', $path, $matches)) {
            [$fullMatch, $mdcDomainName, $mdcAwsAccountId, $assetType, $mdcDocumentType, $assetId, $hashedParameter, $filename] = $matches;

            $cloudUrl = $this->buildCloudUrl($mdcDomainName, $mdcAwsAccountId, $assetType, $mdcDocumentType, $assetId, $hashedParameter);
            $stream = @fopen($cloudUrl, 'rb');
            if ($stream) {
                // set content type
                if ($mdcDocumentType == 'image') {
                    //$mimeType = 'image/jpeg';
                    //header('Content-Type: ' . $mimeType);
                    header('Content-Disposition: inline; filename="' . $filename . '"');
                } elseif ($mdcDocumentType == 'document' && pathinfo($filename)['extension'] == 'pdf') {
                    header('Content-Type: application/pdf');
                    header('Content-Disposition: inline; filename="' . $filename . '"');
                } else {
                    header('Content-Type: application/octet-stream');
                    header('Content-Disposition: attachment; filename="' . $filename . '"');
                }
                fpassthru($stream);
                fclose($stream);
                exit;
            }
        }
        return $handler->handle($request);
    }

    protected function buildCloudUrl(string $mdcDomainName, string $mdcAwsAccountId, string $assetType, string $mdcDocumentType, string $assetId, string $hashedParameter): string
    {
        $parameter = base64_decode($hashedParameter);
        $domain = base64_decode($mdcDomainName);

        $path = "https://$domain/$assetType/$mdcAwsAccountId/$mdcDocumentType" . '_' . "$assetId/$parameter";
        return $path;
    }
}
