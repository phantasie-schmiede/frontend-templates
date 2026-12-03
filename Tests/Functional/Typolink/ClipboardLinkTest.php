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
use PSBits\FrontendTemplates\Backend\LinkHandler\ClipboardLinkHandler;
use PSBits\FrontendTemplates\LinkHandling\ClipboardLinkHandler as CoreClipboardLinkHandler;
use PSBits\FrontendTemplates\Typolink\ClipboardLinkBuilder;
use PSBits\Qa\Testing\Fixtures\FrontendRequestFactory;
use Psr\EventDispatcher\EventDispatcherInterface;
use ReflectionMethod;
use ReflectionProperty;
use TYPO3\CMS\Backend\Controller\AbstractLinkBrowserController;
use TYPO3\CMS\Backend\Controller\Event\ModifyLinkHandlersEvent;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\CMS\Core\Configuration\Loader\YamlFileLoader;
use TYPO3\CMS\Core\Configuration\Richtext;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\LinkHandling\LinkService;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Page\AssetCollector;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\TypoScript\TypoScriptService;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewInterface;
use TYPO3\CMS\Fluid\Core\Rendering\RenderingContextFactory;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\Typolink\LinkFactory;
use TYPO3\CMS\Frontend\Typolink\LinkResultInterface;
use TYPO3\CMS\RteCKEditor\Controller\BrowseLinksController;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

use function class_exists;
use function json_encode;
use function substr_count;
use function trim;

#[IgnoreDeprecations]
class ClipboardLinkTest extends FunctionalTestCase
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
    public function classSelectorIsRegisteredForTheSharedLinkWizardEvent(): void
    {
        GeneralUtility::makeInstance(EventDispatcherInterface::class)->dispatch(new ModifyLinkHandlersEvent([], []));
        $renderer = GeneralUtility::makeInstance(PageRenderer::class);
        self::assertNotEmpty($renderer->getJavaScriptRenderer()->getState());
        self::assertStringContainsString('link-class-select.js', json_encode($renderer->getJavaScriptRenderer()->getState(), JSON_THROW_ON_ERROR));
        self::assertStringContainsString('classes.xlf', json_encode($renderer->getInlineLanguageLabelFiles(), JSON_THROW_ON_ERROR));
    }

    #[Test]
    public function clipboardLinkRendersExactTextAndLocalizedFeedback(): void
    {
        self::assertSame(ClipboardLinkBuilder::class, $GLOBALS['TYPO3_CONF_VARS']['FE']['typolinkBuilder']['psbitsClipboard']);
        $text = " Grüße & <text> \"quoted\"\nSecond line ";
        $link = $this->createLink('psbitsClipboard', ['text' => $text]);

        self::assertSame($text, $link->getAttribute('data-psbits-copy-text'));
        self::assertSame('#', $link->getUrl());
        self::assertSame('button', $link->getAttribute('role'));
        self::assertStringContainsString('Copied', $link->getHtml());
        self::assertStringNotContainsString('data-psbits-copy-feedback', $link->getHtml());
        self::assertStringNotContainsString('<text>', $link->getHtml());
        self::assertStringContainsString('<button', $link->getHtml());
        self::assertStringContainsString('aria-label="Copy to clipboard"', $link->getHtml());
        self::assertStringNotContainsString('<a ', $link->getHtml());
        self::assertArrayHasKey('psbitsClipboardLinks', GeneralUtility::makeInstance(AssetCollector::class)->getJavaScripts());
    }

    #[Test]
    public function clipboardLinkSurvivesRteParagraphWrapping(): void
    {
        $request                  = FrontendRequestFactory::createFrontendRequest('tx_frontendtemplates');
        $request                  = $request->withAttribute('normalizedParams', NormalizedParams::createFromRequest($request));
        $GLOBALS['TYPO3_REQUEST'] = $request;
        $renderer                 = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $renderer->setRequest($request);
        $url  = (new CoreClipboardLinkHandler())->asString(['text' => 'Copy me']);
        $link = GeneralUtility::makeInstance(LinkFactory::class)->create('Copy', ['parameter' => $url], $renderer);
        $html = $renderer->encaps_lineSplit($link->getHtml(), ['encapsTagList' => 'p', 'nonWrappedTag' => 'P']);

        self::assertSame(1, substr_count($html, '<p>'));
        self::assertStringContainsString('data-psbits-copy-status=', $html);
        self::assertStringContainsString('data-psbits-copy-text="Copy me"', $html);
        $document = new DOMDocument();
        $document->loadHTML($html);
        self::assertSame('Copy', trim($document->getElementsByTagName('span')->item(1)->textContent));
        self::assertStringContainsString('</button>', $html);
    }

    #[Test]
    public function rteConfigurationEnablesBothButtonClasses(): void
    {
        $configuration = $this->createRichtext()->getConfiguration(
            'tt_content',
            'bodytext',
            0,
            'text',
            ['richtextConfiguration' => 'test-no-preset'],
        );

        self::assertSame('btn btn-primary,btn btn-secondary', $configuration['buttons']['link']['properties']['class']['allowedClasses']);
    }

    #[Test]
    public function rteControllerRendersTheConfiguredClassSelector(): void
    {
        if (!class_exists(BrowseLinksController::class)) {
            self::markTestSkipped('The optional rte_ckeditor package is required to render its link wizard.');
        }

        $configuration = $this->createRichtext()->getConfiguration(
            'tt_content',
            'bodytext',
            0,
            'text',
            ['richtextConfiguration' => 'test-no-preset'],
        );
        $controller = $this->getMockBuilder(BrowseLinksController::class)->disableOriginalConstructor()->onlyMethods(['getLanguageService'])->getMock();
        $controller->method('getLanguageService')->willReturn(GeneralUtility::makeInstance(LanguageServiceFactory::class)->create('en'));

        foreach ([
            'buttonConfig'           => $configuration['buttons']['link'],
            'displayedLinkHandler'   => new ClipboardLinkHandler(),
            'displayedLinkHandlerId' => 'psbitsClipboard',
            'thisConfig'             => $configuration,
        ] as $property => $value) {
            (new ReflectionProperty($controller, $property))->setValue($controller, $value);
        }

        $html = (new ReflectionMethod($controller, 'renderLinkAttributeFields'))->invoke($controller, $this->createMock(ViewInterface::class));
        self::assertStringContainsString('name="lclass"', $html);
        self::assertStringContainsString('value="btn btn-primary"', $html);
        self::assertStringContainsString('value="btn btn-secondary"', $html);
        self::assertStringContainsString('value=""', $html);
    }

    #[Test]
    public function wizardReopensClipboardLinksAndRendersTheirValues(): void
    {
        $pageTs = BackendUtility::getPagesTSconfig(0);
        self::assertArrayHasKey('psbitsClipboard.', $pageTs['TCEMAIN.']['linkHandler.']);
        self::assertSame(ClipboardLinkHandler::class, $pageTs['TCEMAIN.']['linkHandler.']['psbitsClipboard.']['handler']);
        self::assertStringContainsString('psbitsClipboard', $pageTs['RTE.']['default.']['allowedTypes']);
        $request                  = FrontendRequestFactory::createFrontendRequest('tx_frontendtemplates');
        $GLOBALS['TYPO3_REQUEST'] = $request;

        $handler = new ClipboardLinkHandler();
        $handler->initialize($this->createMock(AbstractLinkBrowserController::class), 'psbitsClipboard', []);
        self::assertFalse($handler->canHandleLink(['type' => 'psbitsPayment', 'url' => []]));
        $url  = (new CoreClipboardLinkHandler())->asString(['text' => 'Text & more']);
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
        self::assertStringContainsString('data-psbits-link-type="psbitsClipboard"', $html);
        self::assertStringContainsString('name="text"', $html);
        self::assertStringNotContainsString('name="iban"', $html);
        self::assertStringContainsString('Text &amp; more', $html);
        $document = new DOMDocument();
        $document->loadHTML($html);
        self::assertSame('Text & more', $document->getElementsByTagName('textarea')->item(0)->textContent);
    }

    #[Test]
    public function wizardSupportsTheRteLinkStructure(): void
    {
        $url  = (new CoreClipboardLinkHandler())->asString(['text' => 'Text & more']);
        $data = GeneralUtility::makeInstance(LinkService::class)->resolve($url);
        $type = $data['type'];
        unset($data['type']);
        $handler = new ClipboardLinkHandler();

        self::assertTrue($handler->isUpdateSupported());
        self::assertTrue($handler->canHandleLink(['type' => $type, 'url' => $data]));
        self::assertSame($url, $handler->formatCurrentUrl());
        self::assertFalse($handler->canHandleLink(['type' => 'psbitsPayment', 'url' => $data]));
    }

    private function createLink(string $type, array $data): LinkResultInterface
    {
        $request                  = FrontendRequestFactory::createFrontendRequest('tx_frontendtemplates');
        $request                  = $request->withAttribute('normalizedParams', NormalizedParams::createFromRequest($request));
        $GLOBALS['TYPO3_REQUEST'] = $request;
        $renderer                 = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $renderer->setRequest($request);
        $url = (new CoreClipboardLinkHandler())->asString($data);

        return GeneralUtility::makeInstance(LinkFactory::class)->create('Copy', ['parameter' => $url], $renderer);
    }

    private function createRichtext(): Richtext
    {
        return new Richtext(
            GeneralUtility::makeInstance(EventDispatcherInterface::class),
            GeneralUtility::makeInstance(CacheManager::class)->getCache('runtime'),
            GeneralUtility::makeInstance(YamlFileLoader::class),
            GeneralUtility::makeInstance(TypoScriptService::class),
        );
    }
}
