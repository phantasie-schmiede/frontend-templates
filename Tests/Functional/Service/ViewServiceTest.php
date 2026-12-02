<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Templates.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendTemplates\Tests\Functional\Service;

use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\Test;
use PSBits\Foundation\Service\TypoScriptProviderService;
use PSBits\FrontendTemplates\Data\ExtensionInformation;
use PSBits\FrontendTemplates\Service\ViewService;
use PSBits\FrontendTemplates\ViewHelpers\Component\ButtonViewHelper;
use PSBits\FrontendTemplates\ViewHelpers\Component\ProgressBarViewHelper;
use PSBits\Qa\Testing\Fixtures\FrontendRequestFactory;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Site\Set\SetRegistry;
use TYPO3\CMS\Core\Site\SiteSettingsFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use TYPO3\CMS\Fluid\Core\Rendering\RenderingContextFactory;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

use function array_filter;
use function method_exists;
use function strlen;
use function substr;

/**
 * Renders the component view helpers through the real view service, view factory and templates, so the template
 * wiring (namespaces, partials, view settings) runs for real.
 */
#[IgnoreDeprecations]
class ViewServiceTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'typo3/sysext/fluid_styled_content',
        'typo3conf/ext/friendsoftypo3/content-blocks',
        'typo3conf/ext/psbits/foundation',
        'typo3conf/ext/psbits/frontend-templates',
        'typo3conf/ext/psbits/view-helpers',
        'typo3conf/ext/wapplersystems/ws-scss',
    ];
    private ServerRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootstrapRequest();
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['TYPO3_REQUEST']);

        parent::tearDown();
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Test]
    public function socialMediaDoesNotRenderAnEmptyList(): void
    {
        $output = $this->renderSocialMedia(['facebook' => '', 'instagram' => '   ']);

        self::assertStringNotContainsString('<ul', $output);
        self::assertStringNotContainsString('<a', $output);
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Test]
    public function socialMediaIsRegisteredAsEditableSiteSettings(): void
    {
        $set = GeneralUtility::makeInstance(SetRegistry::class)->getSet('psbits/frontend-templates');

        self::assertNotNull($set);
        $definitions = array_filter(
            $set->settingsDefinitions,
            static fn($definition): bool => 'frontendTemplates.socialMedia' === $definition->category
        );
        self::assertCount(18, $definitions);

        foreach ($definitions as $definition) {
            self::assertSame('frontendTemplates.socialMedia', $definition->category);
            self::assertSame('', $definition->default);
            self::assertFalse($definition->readonly);
            self::assertSame('string', $definition->type);
            self::assertStringStartsWith('plugin.tx_frontendtemplates.settings.socialMedia.', $definition->key);
            self::assertSame(
                'LLL:EXT:frontend_templates/Resources/Private/Language/Backend/Configuration/TypoScript/constants.xlf:settings.socialMedia.'
                . substr($definition->key, strlen('plugin.tx_frontendtemplates.settings.socialMedia.')),
                $definition->label
            );
        }
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Test]
    public function socialMediaOnlyRendersConfiguredProfiles(): void
    {
        $output = $this->renderSocialMedia([
            'bluesky'   => 'https://bsky.app/profile/example.org',
            'facebook'  => ' https://www.facebook.com/example ',
            'instagram' => '',
            'x'         => 'https://x.com/example',
        ]);

        self::assertStringContainsString('<ul', $output);
        self::assertStringContainsString('href="https://bsky.app/profile/example.org"', $output);
        self::assertStringContainsString('Bluesky', $output);
        self::assertStringContainsString('href="https://www.facebook.com/example"', $output);
        self::assertStringContainsString('bi-facebook', $output);
        self::assertStringContainsString('href="https://x.com/example"', $output);
        self::assertStringContainsString('bi-twitter-x', $output);
        self::assertStringNotContainsString('Instagram', $output);
        self::assertStringContainsString('aria-hidden="true"', $output);
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Test]
    public function socialMediaRendersProfileIdsAsCompleteUrls(): void
    {
        $output = $this->renderSocialMedia([
            'instagram' => '@example',
            'mastodon'  => '@example@church.social',
            'signal'    => 'example.123',
            'youtube'   => 'UC123456',
        ]);

        self::assertStringContainsString('href="https://www.instagram.com/example"', $output);
        self::assertStringContainsString('href="https://church.social/@example"', $output);
        self::assertStringContainsString('href="https://www.youtube.com/channel/UC123456"', $output);
        self::assertStringNotContainsString('Signal', $output);
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Test]
    public function socialMediaSiteSettingsPreserveConfiguredValues(): void
    {
        $settings = GeneralUtility::makeInstance(SiteSettingsFactory::class)->composeSettings(
            ['plugin.tx_frontendtemplates.settings.socialMedia.instagram' => '@example'],
            ['psbits/frontend-templates']
        );

        self::assertSame('@example', $settings->get('plugin.tx_frontendtemplates.settings.socialMedia.instagram'));
        self::assertSame('', $settings->get('plugin.tx_frontendtemplates.settings.socialMedia.facebook'));
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Test]
    public function theButtonIsRenderedAsAnExternalLink(): void
    {
        $viewHelper = new ButtonViewHelper(
            GeneralUtility::makeInstance(ExtensionInformation::class),
            $this->createViewService(),
        );

        $output = $this->renderViewHelper(
            $viewHelper,
            [
                'externalLink' => true,
                'href'         => 'https://github.com',
                'label'        => 'GitHub',
            ]
        );

        self::assertStringContainsString('<a', $output);
        self::assertStringContainsString('href="https://github.com"', $output);
        self::assertStringContainsString('rel="noopener noreferrer"', $output);
        self::assertStringContainsString('target="_blank"', $output);
        self::assertStringContainsString('GitHub', $output);
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Test]
    public function theButtonIsRenderedAsButtonElement(): void
    {
        $viewHelper = new ButtonViewHelper(
            GeneralUtility::makeInstance(ExtensionInformation::class),
            $this->createViewService(),
        );

        $output = $this->renderViewHelper($viewHelper, ['label' => 'Save']);

        self::assertStringContainsString('<button', $output);
        self::assertStringContainsString('type="button"', $output);
        self::assertStringContainsString('class="align-items-center btn d-flex"', $output);
        self::assertStringContainsString('Save', $output);
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    #[Test]
    public function theProgressBarIsRenderedFromItsTemplate(): void
    {
        $viewHelper = new ProgressBarViewHelper(
            GeneralUtility::makeInstance(ExtensionInformation::class),
            $this->createViewService(),
        );

        $output = $this->renderViewHelper($viewHelper, ['value' => 50]);

        self::assertStringContainsString('class="progress-bar bg-warning progress-bar-striped"', $output);
        self::assertStringContainsString('style="width: 50%"', $output);
        self::assertStringContainsString('aria-valuemax="100"', $output);
        self::assertStringContainsString('aria-valuenow="50"', $output);
    }

    private function bootstrapRequest(): void
    {
        $this->request = FrontendRequestFactory::createFrontendRequest('tx_frontendtemplates');

        $GLOBALS['TYPO3_REQUEST'] = $this->request;
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function createViewService(): ViewService
    {
        /*
         * The view service is a private container service that gets inlined when the container is compiled, so it
         * cannot be retrieved by id; its two dependencies are public and can be instantiated directly.
         */
        return new ViewService(
            GeneralUtility::makeInstance(TypoScriptProviderService::class),
            GeneralUtility::makeInstance(ViewFactoryInterface::class),
        );
    }

    /**
     * @param array<string, string> $socialMedia
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function renderSocialMedia(array $socialMedia): string
    {
        $request = $this->request->withAttribute(
            'normalizedParams',
            NormalizedParams::createFromRequest($this->request)
        );
        $GLOBALS['TYPO3_REQUEST'] = $request;
        $view                     = GeneralUtility::makeInstance(ViewFactoryInterface::class)->create(new ViewFactoryData(
            templatePathAndFilename: GeneralUtility::getFileAbsFileName(
                'EXT:frontend_templates/Resources/Private/Partials/Page/Navigation/SocialMedia.html'
            ),
            request: $request,
        ));
        $view->assign('socialMedia', $socialMedia);

        return $view->render();
    }

    /**
     * @param array<string, mixed> $arguments
     * @throws ContainerExceptionInterface
     * @throws NotFoundExceptionInterface
     */
    private function renderViewHelper(AbstractViewHelper $viewHelper, array $arguments): string
    {
        $context = GeneralUtility::makeInstance(RenderingContextFactory::class)
            ->create();

        /*
         * The request is exposed as a rendering context attribute; older Fluid versions
         * set it via setAttribute(), newer ones via set().
         */
        if (method_exists($context, 'set')) {
            $context->set(ServerRequestInterface::class, $this->request);
        } else {
            $context->setAttribute(ServerRequestInterface::class, $this->request);
        }

        $viewHelper->setRenderingContext($context);
        $viewHelper->initializeArguments();

        $defaults = [];

        foreach ($viewHelper->prepareArguments() as $name => $definition) {
            $defaults[$name] = $definition->getDefaultValue();
        }

        $viewHelper->setArguments($arguments + $defaults);
        $viewHelper->setRenderChildrenClosure(static fn() => null);

        return (string)$viewHelper->render();
    }
}
