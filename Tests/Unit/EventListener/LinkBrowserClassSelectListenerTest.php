<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Templates.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendTemplates\Tests\Unit\EventListener;

use PHPUnit\Framework\Attributes\Test;
use PSBits\FrontendTemplates\EventListener\LinkBrowserClassSelectListener;
use TYPO3\CMS\Backend\Controller\Event\ModifyLinkHandlersEvent;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class LinkBrowserClassSelectListenerTest extends UnitTestCase
{
    #[Test]
    public function loadsTheClassSelectorWithoutChangingLinkHandlerConfiguration(): void
    {
        $renderer = $this->createMock(PageRenderer::class);
        $renderer->expects(self::once())->method('addInlineLanguageLabelFile')->with('EXT:frontend_templates/Resources/Private/Language/Backend/LinkBrowser/classes.xlf');
        $renderer->expects(self::once())->method('loadJavaScriptModule')->with('@psbits/frontend-templates/Backend/link-class-select.js');
        $handlers = ['page.' => ['handler' => 'page-handler'], 'psbitsPayment.' => ['handler' => 'payment-handler']];
        $event    = new ModifyLinkHandlersEvent($handlers, []);
        (new LinkBrowserClassSelectListener($renderer))($event);

        self::assertSame($handlers, $event->getLinkHandlers());
    }
}
