<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Templates.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendTemplates\Typolink;

use InvalidArgumentException;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Page\AssetCollector;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use TYPO3\CMS\Frontend\Typolink\AbstractTypolinkBuilder;
use TYPO3\CMS\Frontend\Typolink\LinkResult;
use TYPO3\CMS\Frontend\Typolink\LinkResultInterface;
use TYPO3\CMS\Frontend\Typolink\UnableToLinkException;

use function is_string;
use function str_replace;

final class ClipboardLinkBuilder extends AbstractTypolinkBuilder
{
    /**
     * @param array<string, mixed> $linkDetails
     * @param array<string, mixed> $conf
     * @throws InvalidArgumentException
     * @throws UnableToLinkException
     */
    public function build(array &$linkDetails, string $linkText, string $target, array $conf): LinkResultInterface
    {
        return $this->buildLink($linkDetails, $conf, $this->contentObjectRenderer->getRequest(), $linkText);
    }

    /**
     * This method is called directly by TYPO3 v14 and through build() by v13.
     * The unused configuration parameter is required by TYPO3's calling convention.
     *
     * @param array<string, mixed> $linkDetails
     * @param array<string, mixed> $configuration
     * @throws InvalidArgumentException
     * @throws UnableToLinkException
     */
    public function buildLink(array $linkDetails, array $configuration, ServerRequestInterface $request, string $linkText): LinkResultInterface
    {
        if (!isset($linkDetails['text']) || !is_string($linkDetails['text']) || '' === $linkDetails['text']) {
            throw new UnableToLinkException('Empty clipboard text.', 1796200010, null, $linkText);
        }

        $view = GeneralUtility::makeInstance(ViewFactoryInterface::class)->create(new ViewFactoryData(
            templatePathAndFilename: 'EXT:frontend_templates/Resources/Private/Templates/Link/CopyFeedback.html',
            request: $request,
        ));
        GeneralUtility::makeInstance(AssetCollector::class)->addJavaScript(
            'psbitsClipboardLinks',
            'EXT:frontend_templates/Resources/Public/JavaScript/clipboardLinks.js',
            ['type' => 'module'],
        );

        return (new LinkResult($linkDetails['type'], '#'))
            ->withLinkText($linkText)
            // Attribute line breaks would be treated as paragraphs by RTE encapsLines processing.
            ->withAttribute('data-psbits-copy-feedback', str_replace(["\r\n", "\r", "\n"], ' ', $view->render()))
            ->withAttribute('data-psbits-copy-text', $linkDetails['text'])
            ->withAttribute('role', 'button');
    }
}
