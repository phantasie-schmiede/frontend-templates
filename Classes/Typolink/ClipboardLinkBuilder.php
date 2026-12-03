<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Templates.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendTemplates\Typolink;

use Error;
use InvalidArgumentException;
use JsonException;
use PSBits\FrontendTemplates\Service\ClipboardAssetService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionException;
use RuntimeException;
use TYPO3\CMS\Core\Page\AssetCollector;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\Exception\NoServerRequestGivenException;
use TYPO3\CMS\Frontend\Typolink\AbstractTypolinkBuilder;
use TYPO3\CMS\Frontend\Typolink\LinkResultInterface;
use TYPO3\CMS\Frontend\Typolink\UnableToLinkException;

use function is_string;

final class ClipboardLinkBuilder extends AbstractTypolinkBuilder
{
    /**
     * @param array<string, mixed> $linkDetails
     * @param array<string, mixed> $conf
     * @throws ContainerExceptionInterface
     * @throws Error
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws NoServerRequestGivenException // t3:14
     * @throws ReflectionException
     * @throws RuntimeException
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
     * @throws ContainerExceptionInterface
     * @throws Error
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws NoServerRequestGivenException // t3:14
     * @throws ReflectionException
     * @throws RuntimeException
     * @throws UnableToLinkException
     */
    public function buildLink(array $linkDetails, array $configuration, ServerRequestInterface $request, string $linkText): LinkResultInterface
    {
        if (!isset($linkDetails['text']) || !is_string($linkDetails['text']) || '' === $linkDetails['text']) {
            throw new UnableToLinkException('Empty clipboard text.', 1796200010, null, $linkText);
        }

        GeneralUtility::makeInstance(ClipboardAssetService::class)->register($request);
        GeneralUtility::makeInstance(AssetCollector::class)->addJavaScript(
            'psbitsClipboardLinks',
            'EXT:frontend_templates/Resources/Public/JavaScript/clipboardLinks.js',
            ['type' => 'module'],
        );

        return (new ClipboardLinkResult($linkDetails['type'], '#', $request))
            ->withLinkText($linkText)
            ->withAttribute('data-psbits-copy-text', $linkDetails['text'])
            ->withAttribute('role', 'button');
    }
}
