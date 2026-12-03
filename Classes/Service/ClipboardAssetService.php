<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Templates.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendTemplates\Service;

use Error;
use InvalidArgumentException;
use JsonException;
use PSBits\FrontendTemplates\Data\ExtensionInformation;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionException;
use RuntimeException;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\Exception\NoServerRequestGivenException;

final class ClipboardAssetService implements SingletonInterface
{
    private bool $registered = false;

    /**
     * @throws ContainerExceptionInterface
     * @throws Error
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws NoServerRequestGivenException // t3:14
     * @throws ReflectionException
     * @throws RuntimeException
     */
    public function register(ServerRequestInterface $request): void
    {
        if ($this->registered) {
            return;
        }

        $view = GeneralUtility::makeInstance(ViewService::class)->createStandaloneView(
            GeneralUtility::makeInstance(ExtensionInformation::class),
            $request,
            'Link/CopyError',
        );
        // Render outside RTE processing, whose sanitizer removes template contents.
        GeneralUtility::makeInstance(PageRenderer::class)->addFooterData($view->render());
        $this->registered = true;
    }
}
