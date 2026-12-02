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
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Set\SetRegistry;
use TYPO3\CMS\Core\TypoScript\AST\Node\RootNode;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\DataProcessing\DatabaseQueryProcessor;
use TYPO3\CMS\Frontend\Page\PageInformation;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

use function array_keys;
use function substr_count;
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
        self::assertArrayHasKey('psbits_footerblock', $GLOBALS['TCA']['tt_content']['types']);
        self::assertArrayHasKey('psbits_quote', $GLOBALS['TCA']['tt_content']['types']);
        self::assertTrue($GLOBALS['TCA']['tx_frontendtemplates_facts']['columns']['label']['config']['required']);
        self::assertTrue($GLOBALS['TCA']['tx_frontendtemplates_facts']['columns']['value']['config']['required']);
    }

    #[Test]
    public function emptyFooterBlockRendersNothing(): void
    {
        self::assertSame('', trim($this->renderBlock('footer-block', [])));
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
    public function footerBlockEscapesHeadingAndRendersLabeledLink(): void
    {
        $GLOBALS['TYPO3_REQUEST'] = $this->createRenderingRequest();

        try {
            $html = $this->renderBlock('footer-block', [
                'header'      => '<script>Contact</script>',
                'header_link' => 'https://example.org/donate',
                'link_label'  => 'Donate & help',
            ]);
        } finally {
            unset($GLOBALS['TYPO3_REQUEST']);
        }

        self::assertStringContainsString('&lt;script&gt;Contact&lt;/script&gt;', $html);
        self::assertStringContainsString('https://example.org/donate', $html);
        self::assertStringContainsString('Donate &amp; help', $html);
        self::assertStringNotContainsString('btn-primary', $html);
    }

    #[Test]
    public function footerDefaultsRetainCopyrightWithoutEmptyGrid(): void
    {
        $html = $this->renderFooter([]);

        self::assertStringContainsString('Example website', $html);
        self::assertStringContainsString('page-footer__copyright', $html);
        self::assertStringNotContainsString('page-footer--colored', $html);
        self::assertStringNotContainsString('page-footer__blocks', $html);
    }

    #[Test]
    public function footerGridIncludesAllRenderedBlocksAndSkipsEmptyOutput(): void
    {
        $content = [];

        for ($index = 0; 6 > $index; ++$index) {
            $content[] = ['data' => ['CType' => 'psbits_footerblock', 'header' => 'Block ' . $index]];
        }
        $content[] = ['data' => ['CType' => 'psbits_footerblock', 'header' => '']];

        $html = $this->renderFooter([], $content);
        self::assertSame(6, substr_count($html, 'class="page-footer__item"'));
        self::assertStringContainsString('Block 5', $html);

        $html = $this->renderFooter([], [['data' => ['CType' => 'psbits_footerblock', 'header' => '']]]);
        self::assertStringNotContainsString('page-footer__blocks', $html);
    }

    #[Test]
    public function footerQueryRespectsColumnTypeVisibilitySortingAndLanguage(): void
    {
        $this->getConnectionPool()->getConnectionForTable('pages')->insert('pages', ['title' => 'Footer', 'uid' => 2]);
        $connection = $this->getConnectionPool()->getConnectionForTable('tt_content');

        foreach ([
            ['header' => 'Second', 'sorting' => 20, 'uid' => 1],
            ['header' => 'First', 'sorting' => 10, 'uid' => 2],
            ['header' => 'Hidden', 'hidden' => 1, 'uid' => 3],
            ['colPos' => 0, 'header' => 'Wrong column', 'uid' => 4],
            ['CType' => 'text', 'header' => 'Wrong type', 'uid' => 5],
            ['header' => 'English first', 'l18n_parent' => 2, 'sys_language_uid' => 1, 'uid' => 6],
            ['header' => 'Scheduled', 'starttime' => 2147483647, 'uid' => 7],
            ['endtime' => 1, 'header' => 'Expired', 'uid' => 8],
        ] as $record) {
            $connection->insert('tt_content', array_replace([
                'colPos' => 200,
                'CType'  => 'psbits_footerblock',
                'pid'    => 2,
            ], $record));
        }

        $context = $this->get(Context::class);
        $cObject = $this->get(ContentObjectRenderer::class);
        $cObject->setRequest($this->createRenderingRequest());
        $cObject->start(['uid' => 1], 'pages');
        $processor     = $this->get(DatabaseQueryProcessor::class);
        $configuration = [
            'as'    => 'footerContent', 'orderBy' => 'sorting', 'pidInList' => '2',
            'table' => 'tt_content', 'where' => "{#colPos} = 200 AND {#CType} = 'psbits_footerblock'",
        ];

        $context->setAspect('language', new LanguageAspect());
        $result = $processor->process($cObject, [], $configuration, []);
        self::assertSame(['First', 'Second'], array_column(array_column($result['footerContent'], 'data'), 'header'));

        $context->setAspect('language', new LanguageAspect(1, 1, LanguageAspect::OVERLAYS_MIXED, [0]));
        $result = $processor->process($cObject, [], $configuration, []);
        self::assertSame(['English first', 'Second'], array_column(array_column($result['footerContent'], 'data'), 'header'));

        $context->setAspect('language', new LanguageAspect(1, 1, LanguageAspect::OVERLAYS_ON));
        $result = $processor->process($cObject, [], $configuration, []);
        self::assertSame(['English first'], array_column(array_column($result['footerContent'], 'data'), 'header'));
    }

    #[Test]
    public function footerSettingsAreRegisteredWithCompatibleDefaults(): void
    {
        $set = $this->get(SetRegistry::class)->getSet('psbits/frontend-templates');
        self::assertNotNull($set);
        $definitions = [];

        foreach ($set->settingsDefinitions as $definition) {
            if ('frontendTemplates.footer' === $definition->category) {
                $definitions[$definition->key] = $definition;
                self::assertFalse($definition->readonly);
            }
        }
        $prefix = 'plugin.tx_frontendtemplates.settings.';
        self::assertCount(5, $definitions);
        self::assertSame(0, $definitions[$prefix . 'footer.contentPid']->default);
        self::assertSame('', $definitions[$prefix . 'footer.copyrightName']->default);
        self::assertTrue($definitions[$prefix . 'footer.showCopyright']->default);
        self::assertSame('transparent', $definitions[$prefix . 'footer.variant']->default);
        self::assertSame(['transparent', 'primary', 'secondary'], array_keys($definitions[$prefix . 'footer.variant']->enum));
    }

    #[Test]
    public function footerVariantsAndCopyrightSettingsAreApplied(): void
    {
        foreach (['primary', 'secondary'] as $variant) {
            $html = $this->renderFooter([
                'copyrightName' => 'A & B',
                'showCopyright' => true,
                'variant'       => $variant,
            ]);

            self::assertStringContainsString('page-footer--' . $variant, $html);
            self::assertStringContainsString('A &amp; B', $html);
            self::assertStringNotContainsString('Example website', $html);
        }

        $html = $this->renderFooter(['showCopyright' => false, 'variant' => 'invalid']);

        self::assertStringNotContainsString('page-footer__copyright', $html);
        self::assertStringNotContainsString('page-footer--colored', $html);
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
        $pageInformation->setContentFromPid(1);
        $pageInformation->setId(1);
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

    private function renderFooter(array $settings, array $content = []): string
    {
        $request = $this->createRenderingRequest()->withAttribute('site', new Site('test', 1, [
            'base'         => 'https://example.org/',
            'websiteTitle' => 'Example website',
        ]));
        $typoScript                                  = $request->getAttribute('frontend.typoscript');
        $setup                                       = $typoScript->getSetupArray();
        $setup['tt_content.']['psbits_footerblock']  = 'TEXT';
        $setup['tt_content.']['psbits_footerblock.'] = ['field' => 'header'];
        $typoScript->setSetupArray($setup);
        $GLOBALS['TYPO3_REQUEST'] = $request;

        try {
            $view = $this->get(ViewFactoryInterface::class)->create(new ViewFactoryData(
                templatePathAndFilename: GeneralUtility::getFileAbsFileName(
                    'EXT:frontend_templates/Resources/Private/Partials/Page/Footer.html'
                ),
                partialRootPaths: [GeneralUtility::getFileAbsFileName('EXT:frontend_templates/Resources/Private/Partials/Page/')],
                request: $request,
            ));
            $view->assignMultiple(['containerClass' => 'container', 'footerContent' => $content, 'settings' => ['footer' => $settings]]);

            return $view->render('Footer');
        } finally {
            unset($GLOBALS['TYPO3_REQUEST']);
        }
    }
}
