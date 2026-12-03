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
use PSBits\FrontendTemplates\Data\ExtensionInformation;
use PSBits\FrontendTemplates\Service\ViewService;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionException;
use RuntimeException;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\Exception\NoServerRequestGivenException;
use TYPO3\CMS\Frontend\Typolink\LinkResult;

use function str_replace;

final class ClipboardLinkResult extends LinkResult
{
    public function __construct(string $type, string $url, private readonly ServerRequestInterface $request)
    {
        parent::__construct($type, $url);
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws Error
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws NoServerRequestGivenException // t3:14
     * @throws ReflectionException
     * @throws RuntimeException
     */
    public function getHtml(): string
    {
        $view = GeneralUtility::makeInstance(ViewService::class)->createStandaloneView(
            GeneralUtility::makeInstance(ExtensionInformation::class),
            $this->request,
            'Link/Clipboard',
        );
        $view->assignMultiple([
            'linkText' => $this->getLinkText(),
            'text'     => $this->getAttribute('data-psbits-copy-text'),
        ]);

        // Keep the inline control intact when RTE paragraph wrapping processes the result.
        return str_replace(["\r\n", "\r", "\n"], ' ', $view->render());
    }
}
