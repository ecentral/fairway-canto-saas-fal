<?php

declare(strict_types=1);

/*
 * This file is part of the "canto_saas_fal" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace Fairway\CantoSaasFal\Controller\Backend;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use TYPO3\CMS\Core\View\ViewInterface;

final readonly class CantoAssetBrowserView implements CantoAssetBrowserViewInterface
{
    private ViewInterface $view;

    public function __construct(?ServerRequestInterface $request = null)
    {
        $viewFactory = GeneralUtility::makeInstance(ViewFactoryInterface::class);
        $this->view = $viewFactory->create(new ViewFactoryData(
            templateRootPaths: [
                100 => 'EXT:canto_saas_fal/Resources/Private/Templates/CantoAssetBrowser/Ajax/',
            ],
            partialRootPaths: [
                100 => 'EXT:canto_saas_fal/Resources/Private/Partials/',
            ],
            layoutRootPaths: [
                100 => 'EXT:canto_saas_fal/Resources/Private/Layouts/',
            ],
            request: $request,
        ));
    }

    public function assignMultiple(array $values): void
    {
        $this->view->assignMultiple($values);
    }

    public function render(): string
    {
        return $this->view->render('SearchResults');
    }
}
