<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Templates.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendTemplates\Tests\Functional\Typolink;

use DOMDocument;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\Test;
use PSBits\FrontendTemplates\Backend\LinkHandler\PaymentLinkHandler;
use PSBits\FrontendTemplates\LinkHandling\PaymentLinkHandler as CorePaymentLinkHandler;
use PSBits\FrontendTemplates\Typolink\PaymentLinkBuilder;
use PSBits\Qa\Testing\Fixtures\FrontendRequestFactory;
use TYPO3\CMS\Backend\Controller\AbstractLinkBrowserController;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\LinkHandling\LinkService;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Page\AssetCollector;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Fluid\Core\Rendering\RenderingContextFactory;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\Typolink\LinkFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

use function substr_count;

#[IgnoreDeprecations]
class PaymentLinkTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'typo3/sysext/fluid_styled_content',
        'typo3conf/ext/friendsoftypo3/content-blocks',
        'typo3conf/ext/psbits/foundation',
        'typo3conf/ext/psbits/frontend-templates',
        'typo3conf/ext/psbits/view-helpers',
        'typo3conf/ext/wapplersystems/ws-scss',
    ];

    protected function tearDown(): void
    {
        unset($GLOBALS['TYPO3_REQUEST']);
        parent::tearDown();
    }

    #[Test]
    public function paymentLinkRendersQrDialogAndCopyButtons(): void
    {
        self::assertSame(PaymentLinkBuilder::class, $GLOBALS['TYPO3_CONF_VARS']['FE']['typolinkBuilder']['psbitsPayment']);
        $request                  = FrontendRequestFactory::createFrontendRequest('tx_frontendtemplates');
        $request                  = $request->withAttribute('normalizedParams', NormalizedParams::createFromRequest($request));
        $GLOBALS['TYPO3_REQUEST'] = $request;
        $renderer                 = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $renderer->setRequest($request);
        $url = (new CorePaymentLinkHandler())->asString([
            'amount'    => '12,50',
            'iban'      => 'DE89370400440532013000',
            'recipient' => 'Parish & friends',
            'reference' => 'Donation <thanks>',
        ]);
        $link   = GeneralUtility::makeInstance(LinkFactory::class)->create('Payment', ['parameter' => $url], $renderer);
        $dialog = $link->getAttribute('data-psbits-payment-dialog');
        self::assertSame('dialog', $link->getAttribute('aria-haspopup'));
        self::assertStringContainsString('data:image/svg+xml;base64,', $dialog);
        self::assertStringContainsString('Parish &amp; friends', $dialog);
        self::assertStringNotContainsString('<thanks>', $dialog);
        self::assertStringContainsString('data-psbits-copy-text="12.50"', $dialog);
        self::assertStringContainsString('DE89 3704 0044 0532 0130 00', $dialog);
        self::assertStringContainsString('data-psbits-copy-text="DE89370400440532013000"', $dialog);
        self::assertStringContainsString('data-psbits-copy-status=', $dialog);
        self::assertStringNotContainsString('data-psbits-copy-feedback', $dialog);
        self::assertStringNotContainsString('bank://', $dialog);
        self::assertArrayHasKey('psbitsPaymentLinks', GeneralUtility::makeInstance(AssetCollector::class)->getJavaScripts());

        $document = new DOMDocument();
        $document->loadHTML($dialog);
        self::assertSame(4, $document->getElementsByTagName('dd')->length);
        self::assertSame('Copy Recipient:', $document->getElementsByTagName('button')->item(3)->getAttribute('aria-label'));
    }

    #[Test]
    public function paymentLinkSurvivesRteParagraphWrapping(): void
    {
        $request                  = FrontendRequestFactory::createFrontendRequest('tx_frontendtemplates');
        $request                  = $request->withAttribute('normalizedParams', NormalizedParams::createFromRequest($request));
        $GLOBALS['TYPO3_REQUEST'] = $request;
        $renderer                 = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $renderer->setRequest($request);
        $url = (new CorePaymentLinkHandler())->asString([
            'iban'      => 'DE89370400440532013000',
            'recipient' => 'Parish',
        ]);
        $link = GeneralUtility::makeInstance(LinkFactory::class)->create('Payment', ['parameter' => $url], $renderer);
        $html = $renderer->encaps_lineSplit($link->getHtml(), ['encapsTagList' => 'p', 'nonWrappedTag' => 'P']);

        self::assertSame(1, substr_count($html, '<p>'));
        self::assertStringContainsString('data-psbits-copy-status=', $html);
        self::assertStringContainsString('data-psbits-payment-dialog=', $html);
        self::assertStringContainsString('>Payment</a></p>', $html);
    }

    #[Test]
    public function wizardReopensPaymentLinksAndRendersTheirValues(): void
    {
        $pageTs = BackendUtility::getPagesTSconfig(0);
        self::assertSame(PaymentLinkHandler::class, $pageTs['TCEMAIN.']['linkHandler.']['psbitsPayment.']['handler']);
        $request                  = FrontendRequestFactory::createFrontendRequest('tx_frontendtemplates');
        $GLOBALS['TYPO3_REQUEST'] = $request;
        $handler                  = new PaymentLinkHandler();
        $handler->initialize($this->createMock(AbstractLinkBrowserController::class), 'psbitsPayment', []);
        self::assertFalse($handler->canHandleLink(['type' => 'psbitsClipboard', 'url' => []]));
        $url  = (new CorePaymentLinkHandler())->asString(['iban' => 'DE89370400440532013000', 'recipient' => 'Parish']);
        $data = GeneralUtility::makeInstance(LinkService::class)->resolve($url);
        $type = $data['type'];
        unset($data['type']);
        self::assertTrue($handler->canHandleLink(['type' => $type, 'url' => $data]));
        self::assertSame($url, $handler->formatCurrentUrl());
        $factory = new BackendViewFactory(
            GeneralUtility::makeInstance(RenderingContextFactory::class),
            GeneralUtility::makeInstance(PackageManager::class),
        );
        $handler->setView($handler->createView($factory, $request));
        $html = $handler->render($request);
        self::assertStringContainsString('data-psbits-link-type="psbitsPayment"', $html);
        self::assertStringContainsString('name="iban"', $html);
        self::assertStringContainsString('value="DE89370400440532013000"', $html);
        self::assertStringNotContainsString('name="text"', $html);
    }

    #[Test]
    public function wizardSupportsTheRteLinkStructure(): void
    {
        $url = (new CorePaymentLinkHandler())->asString([
            'amount'    => '',
            'bic'       => '',
            'iban'      => 'DE89370400440532013000',
            'recipient' => 'Kirche',
            'reference' => '',
        ]);
        $data = GeneralUtility::makeInstance(LinkService::class)->resolve($url);
        $type = $data['type'];
        unset($data['type']);
        $handler = new PaymentLinkHandler();

        self::assertTrue($handler->isUpdateSupported());
        self::assertTrue($handler->canHandleLink(['type' => $type, 'url' => $data]));
        self::assertSame($url, $handler->formatCurrentUrl());
        self::assertFalse($handler->canHandleLink(['type' => 'psbitsClipboard', 'url' => $data]));
    }
}
