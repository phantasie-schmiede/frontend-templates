<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Templates.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendTemplates\Backend\LinkHandler;

use InvalidArgumentException;
use PSBits\FrontendTemplates\LinkHandling\ClipboardLinkHandler as CoreClipboardLinkHandler;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Controller\AbstractLinkBrowserController;
use TYPO3\CMS\Backend\LinkHandler\LinkHandlerInterface;
use TYPO3\CMS\Backend\LinkHandler\LinkHandlerViewProviderInterface;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewInterface;

final class ClipboardLinkHandler implements LinkHandlerInterface, LinkHandlerViewProviderInterface
{
    private const string IDENTIFIER = 'psbitsClipboard';

    /** @var array<string, string> */
    private array         $linkData = [];
    private ViewInterface $view;

    /** @param array<string, mixed> $linkParts */
    public function canHandleLink(array $linkParts): bool
    {
        if (self::IDENTIFIER !== ($linkParts['url']['type'] ?? '')) {
            return false;
        }

        $this->linkData = (new CoreClipboardLinkHandler())->resolveHandlerData($linkParts['url']);

        return true;
    }

    public function createView(BackendViewFactory $backendViewFactory, ServerRequestInterface $request): ViewInterface
    {
        return $backendViewFactory->create($request, ['typo3/cms-backend', 'psbits/frontend-templates']);
    }

    public function formatCurrentUrl(): string
    {
        return (new CoreClipboardLinkHandler())->asString($this->linkData);
    }

    public function getBodyTagAttributes(): array
    {
        return [];
    }

    /** @return list<string> */
    public function getLinkAttributes(): array
    {
        return ['title', 'class'];
    }

    public function getView(): ViewInterface
    {
        return $this->view;
    }

    /** @param array<string, mixed> $configuration */
    public function initialize(AbstractLinkBrowserController $linkBrowser, $identifier, array $configuration): void
    {
    }

    public function isUpdateSupported(): bool
    {
        return false;
    }

    public function modifyLinkAttributes(array $fieldDefinitions): array
    {
        return $fieldDefinitions;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function render(ServerRequestInterface $request): string
    {
        GeneralUtility::makeInstance(PageRenderer::class)->loadJavaScriptModule('@psbits/frontend-templates/Backend/clipboard-link-handler.js');
        $this->view->assignMultiple([
            'identifier' => self::IDENTIFIER,
            'values'     => $this->linkData,
        ]);

        return $this->view->render('LinkBrowser/Clipboard');
    }

    public function setView(ViewInterface $view): self
    {
        $this->view = $view;

        return $this;
    }
}
