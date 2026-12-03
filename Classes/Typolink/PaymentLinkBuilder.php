<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Templates.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendTemplates\Typolink;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Exception\InvalidArgumentException as QrInvalidArgumentException;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Error;
use InvalidArgumentException;
use JsonException;
use PSBits\FrontendTemplates\Data\ExtensionInformation;
use PSBits\FrontendTemplates\Service\ClipboardAssetService;
use PSBits\FrontendTemplates\Service\ViewService;
use PSBits\FrontendTemplates\Utility\SepaPaymentUtility;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;
use ReflectionException;
use RuntimeException;
use TYPO3\CMS\Core\Page\AssetCollector;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Configuration\Exception\NoServerRequestGivenException;
use TYPO3\CMS\Frontend\Typolink\AbstractTypolinkBuilder;
use TYPO3\CMS\Frontend\Typolink\LinkResult;
use TYPO3\CMS\Frontend\Typolink\LinkResultInterface;
use TYPO3\CMS\Frontend\Typolink\UnableToLinkException;

use function implode;
use function str_replace;

final class PaymentLinkBuilder extends AbstractTypolinkBuilder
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
     * @throws QrInvalidArgumentException
     * @throws ReflectionException
     * @throws RuntimeException
     * @throws UnableToLinkException
     */
    public function buildLink(array $linkDetails, array $configuration, ServerRequestInterface $request, string $linkText): LinkResultInterface
    {
        GeneralUtility::makeInstance(ClipboardAssetService::class)->register($request);
        $result = (new LinkResult($linkDetails['type'], '#'))
            ->withLinkText($linkText)
            ->withAttribute('role', 'button');

        try {
            $payment = SepaPaymentUtility::normalize($linkDetails);
        } catch (InvalidArgumentException $exception) {
            throw new UnableToLinkException($exception->getMessage(), 1796200011, $exception, $linkText);
        }

        $renderer = new ImageRenderer(new RendererStyle(320, 16), new SvgImageBackEnd());
        $qrCode   = (new Writer($renderer))->writeString(SepaPaymentUtility::payload($payment), 'UTF-8', ErrorCorrectionLevel::M());
        $dialog   = $this->render('PaymentDialog', $request, [
            'formattedIban' => implode(' ', str_split($payment['iban'], 4)),
            'payment'       => $payment,
            'qrCode'        => 'data:image/svg+xml;base64,' . base64_encode($qrCode),
        ]);
        $result = $result->withAttribute('aria-haspopup', 'dialog')->withAttribute('data-psbits-payment-dialog', $dialog);

        GeneralUtility::makeInstance(AssetCollector::class)->addJavaScript(
            'psbitsPaymentLinks',
            'EXT:frontend_templates/Resources/Public/JavaScript/paymentLinks.js',
            ['type' => 'module'],
        );

        return $result;
    }

    /**
     * @param array<string, mixed> $variables
     * @throws ContainerExceptionInterface
     * @throws Error
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws NoServerRequestGivenException // t3:14
     * @throws ReflectionException
     * @throws RuntimeException
     */
    private function render(string $name, ServerRequestInterface $request, array $variables = []): string
    {
        $view = GeneralUtility::makeInstance(ViewService::class)->createStandaloneView(
            GeneralUtility::makeInstance(ExtensionInformation::class),
            $request,
            'Link/' . $name,
        );
        $view->assignMultiple($variables);

        // Attribute line breaks would be treated as paragraphs by RTE encapsLines processing.
        return str_replace(["\r\n", "\r", "\n"], ' ', $view->render());
    }
}
