<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Templates.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendTemplates\EventListener;

use InvalidArgumentException;
use TYPO3\CMS\Backend\Controller\Event\ModifyLinkHandlersEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Page\PageRenderer;

final readonly class LinkBrowserClassSelectListener
{
    public function __construct(private PageRenderer $pageRenderer)
    {
    }

    /** @throws InvalidArgumentException */
    #[AsEventListener(identifier: 'frontend-templates/link-browser-class-select')]
    public function __invoke(ModifyLinkHandlersEvent $event): void
    {
        $this->pageRenderer->addInlineLanguageLabelFile('EXT:frontend_templates/Resources/Private/Language/Backend/LinkBrowser/classes.xlf');
        $this->pageRenderer->loadJavaScriptModule('@psbits/frontend-templates/Backend/link-class-select.js');
    }
}
