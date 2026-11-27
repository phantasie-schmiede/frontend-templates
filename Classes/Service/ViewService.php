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
use PSBits\Foundation\Data\ExtensionInformationInterface;
use PSBits\Foundation\Service\TypoScriptProviderService;
use PSBits\Foundation\Utility\Configuration\FilePathUtility;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionException;
use RuntimeException;
use TYPO3\CMS\Core\Context\Exception\AspectNotFoundException;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use TYPO3\CMS\Core\View\ViewInterface;
use TYPO3\CMS\Extbase\Configuration\ConfigurationManagerInterface;
use TYPO3\CMS\Extbase\Configuration\Exception\NoServerRequestGivenException;

use function str_contains;

readonly class ViewService
{
    public function __construct(
        protected TypoScriptProviderService $typoScriptProviderService,
        protected ViewFactoryInterface      $viewFactory,
    ) {
    }

    /**
     * @throws AspectNotFoundException
     * @throws ContainerExceptionInterface
     * @throws Error
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws NoServerRequestGivenException
     * @throws ReflectionException
     * @throws RuntimeException
     */
    public function createStandaloneView(
        ExtensionInformationInterface $extensionInformation,
        ServerRequestInterface        $request,
        string                        $templateIdentifier,
    ): ViewInterface {
        if (!str_contains($templateIdentifier, '.')) {
            $templateIdentifier .= '.html';
        }

        $viewSettings    = $this->getViewSettings($extensionInformation);
        $viewFactoryData = new ViewFactoryData(
            partialRootPaths       : $viewSettings['partialRootPaths'],
            layoutRootPaths        : $viewSettings['layoutRootPaths'],
            templatePathAndFilename: $viewSettings['templateRootPaths'][0] . $templateIdentifier,
            request                : $request,
        );

        return $this->viewFactory->create($viewFactoryData);
    }

    /**
     * @return array{
     *     layoutRootPaths: array<int, string>,
     *     partialRootPaths: array<int, string>,
     *     templateRootPaths: array<int, string>
      * }
      * @throws AspectNotFoundException
      * @throws ContainerExceptionInterface
      * @throws Error
      * @throws InvalidArgumentException
      * @throws JsonException
      * @throws NoServerRequestGivenException
      * @throws ReflectionException
      * @throws RuntimeException
     */
    private function getViewSettings(ExtensionInformationInterface $extensionInformation): array
    {
        /** @var array<string, mixed> $viewSettings */
        $viewSettings = $this->typoScriptProviderService->get(
            'view',
            ConfigurationManagerInterface::CONFIGURATION_TYPE_FRAMEWORK,
            $extensionInformation->getExtensionName(),
        );
        $viewSettings['layoutRootPaths']   ??= [];
        $viewSettings['partialRootPaths']  ??= [];
        $viewSettings['templateRootPaths'] ??= [];

        // Add default paths as fallback.
        array_unshift(
            $viewSettings['layoutRootPaths'],
            FilePathUtility::getPrivateResourcePath($extensionInformation) . 'Layouts/'
        );
        array_unshift(
            $viewSettings['partialRootPaths'],
            FilePathUtility::getPrivateResourcePath($extensionInformation) . 'Partials/'
        );
        array_unshift(
            $viewSettings['templateRootPaths'],
            FilePathUtility::getPrivateResourcePath($extensionInformation) . 'Templates/'
        );

        return $viewSettings;
    }
}
