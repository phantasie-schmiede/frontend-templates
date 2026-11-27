<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Templates.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendTemplates\Tests\Functional\ContentBlocks;

use PHPUnit\Framework\Attributes\Test;
use PSBits\Qa\Testing\Fixtures\FrontendRequestFactory;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\TypoScript\AST\Node\RootNode;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use TYPO3\CMS\Frontend\Page\PageInformation;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

use function trim;

final class ArticleBlocksTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'typo3/sysext/fluid_styled_content',
        'typo3conf/ext/friendsoftypo3/content-blocks',
        'typo3conf/ext/psbits/foundation',
        'typo3conf/ext/psbits/frontend-templates',
        'typo3conf/ext/psbits/view-helpers',
        'typo3conf/ext/wapplersystems/ws-scss',
    ];

    #[Test]
    public function blocksAndRequiredFactFieldsAreRegistered(): void
    {
        self::assertArrayHasKey('psbits_infobox', $GLOBALS['TCA']['tt_content']['types']);
        self::assertArrayHasKey('psbits_quote', $GLOBALS['TCA']['tt_content']['types']);
        self::assertTrue($GLOBALS['TCA']['tx_frontendtemplates_facts']['columns']['label']['config']['required']);
        self::assertTrue($GLOBALS['TCA']['tx_frontendtemplates_facts']['columns']['value']['config']['required']);
    }

    #[Test]
    public function factsEscapeMarkupAndRetainLineBreaks(): void
    {
        $html = $this->renderBlock('infobox', [
            'facts'         => [['label' => '<img>', 'value' => "First line\nSecond line"]],
            'header_layout' => 100,
            'info_variant'  => 'information',
        ]);

        self::assertStringContainsString('&lt;img&gt;', $html);
        self::assertStringContainsString('<br', $html);
        self::assertStringContainsString('<dl', $html);
        self::assertStringContainsString('<dt>', $html);
        self::assertStringContainsString('<dd>', $html);
        self::assertStringNotContainsString('<a ', $html);
    }

    #[Test]
    public function featureLayoutsWithoutImagesRetainTextAndButtonsWithoutEmptyColumns(): void
    {
        foreach (['image-left', 'image-right', 'stacked'] as $layout) {
            $GLOBALS['TYPO3_REQUEST'] = $this->createRenderingRequest();
            $html                     = $this->renderBlock('feature', [
                '_grids'         => ['links' => [['content' => '<a href="/contact">Contact</a>']]],
                'bodytext'       => '<p>Feature text</p>',
                'header_layout'  => 100,
                'image'          => [],
                'layout_variant' => $layout,
            ]);
            unset($GLOBALS['TYPO3_REQUEST']);

            self::assertStringContainsString('Feature text', $html);
            self::assertStringContainsString('Contact', $html);
            self::assertStringNotContainsString('<figure', $html);
            self::assertStringNotContainsString('<picture', $html);
            self::assertStringNotContainsString('col-lg-6', $html);
            self::assertStringNotContainsString('col-lg-8', $html);
            self::assertStringNotContainsString('col-lg-10', $html);
        }
    }

    #[Test]
    public function heroWithoutImageRetainsTextAndButtonWithoutOverlayOrPreload(): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['fluid']['namespaces']['templates'] = ['PSBits\\FrontendTemplates\\ViewHelpers'];
        $GLOBALS['TYPO3_REQUEST']                                              = $this->createRenderingRequest();

        try {
            $html = $this->renderBlock('hero', [
                'bodytext'      => '<p>Hero text</p>',
                'cta_label'     => 'Contact',
                'eager_loading' => true,
                'header_layout' => 100,
                'header_link'   => 'https://example.org/contact',
                'image'         => [],
                'show_overlay'  => true,
                'text_align'    => 'start',
            ]);
        } finally {
            unset($GLOBALS['TYPO3_REQUEST']);
            unset($GLOBALS['TYPO3_CONF_VARS']['SYS']['fluid']['namespaces']['templates']);
        }

        self::assertStringContainsString('Hero text', $html);
        self::assertStringContainsString('Contact', $html);
        self::assertStringNotContainsString('hero-block--overlay', $html);
        self::assertStringNotContainsString('<figure', $html);
        self::assertStringNotContainsString('<picture', $html);
        self::assertStringNotContainsString('rel="preload"', $html);
    }

    #[Test]
    public function pictureAndPreloadPartialsWithoutFilesRenderNothing(): void
    {
        foreach (['Preload', 'Responsive'] as $partial) {
            $view = $this->get(ViewFactoryInterface::class)->create(new ViewFactoryData(
                templatePathAndFilename: GeneralUtility::getFileAbsFileName(
                    'EXT:frontend_templates/Resources/Private/Partials/Component/Picture/' . $partial . '.html'
                ),
                partialRootPaths: [GeneralUtility::getFileAbsFileName('EXT:frontend_templates/Resources/Private/Partials/')],
            ));
            $view->assign('file', null);

            self::assertSame('', trim($view->render($partial)));
        }
    }

    #[Test]
    public function quotationEscapesTextAndRendersAttribution(): void
    {
        $html = $this->renderBlock('quote', [
            'header_layout' => 100,
            'quote_author'  => 'A & B',
            'quote_source'  => 'Source',
            'quote_text'    => '<script>alert(1)</script>',
        ]);

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringContainsString('<blockquote', $html);
        self::assertStringContainsString('<cite>Source</cite>', $html);
    }

    #[Test]
    public function quotationWithoutAttributionHasNoEmptyCaption(): void
    {
        $html = $this->renderBlock('quote', [
            'header_layout' => 100,
            'quote_text'    => 'Only the quotation',
        ]);

        self::assertStringNotContainsString('<figcaption', $html);
    }

    private function createRenderingRequest(): ServerRequest
    {
        $pageInformation = new PageInformation();
        $pageInformation->setPageRecord(['uid' => 1]);
        $request = FrontendRequestFactory::createFrontendRequest(
            'tx_frontendtemplates',
            [],
            ['frontend.page.information' => $pageInformation]
        );
        $typoScript = $request->getAttribute('frontend.typoscript');
        $typoScript->setSetupTree(new RootNode());
        $setup                           = $typoScript->getSetupArray();
        $setup['lib.']['parseFunc_RTE.'] = ['allowTags' => '*'];
        $typoScript->setSetupArray($setup);

        return $request;
    }

    private function renderBlock(string $block, array $data): string
    {
        $view = $this->get(ViewFactoryInterface::class)->create(new ViewFactoryData(
            templatePathAndFilename: GeneralUtility::getFileAbsFileName(
                'EXT:frontend_templates/ContentBlocks/ContentElements/' . $block . '/templates/frontend.html'
            ),
            partialRootPaths: [GeneralUtility::getFileAbsFileName('EXT:frontend_templates/Resources/Private/Partials/')],
            request: $GLOBALS['TYPO3_REQUEST'] ?? null,
        ));
        $view->assign('data', $data);

        return $view->render('frontend');
    }
}
