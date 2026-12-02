<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Templates.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendTemplates\Tests\Unit\LinkHandling;

use PHPUnit\Framework\Attributes\Test;
use PSBits\FrontendTemplates\LinkHandling\PaymentLinkHandler;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class PaymentLinkHandlerTest extends UnitTestCase
{
    #[Test]
    public function ignoresClipboardUnknownAndNonScalarFields(): void
    {
        self::assertSame(['recipient' => 'Parish'], (new PaymentLinkHandler())->resolveHandlerData([
            'iban'      => ['invalid'],
            'recipient' => 'Parish',
            'text'      => 'ignored',
            'unknown'   => 'ignored',
        ]));
    }

    #[Test]
    public function paymentFieldsRoundTripWithoutChangingTheirValues(): void
    {
        $handler = new PaymentLinkHandler();
        $data    = ['amount' => '12.50', 'bic' => '', 'iban' => 'DE89370400440532013000', 'recipient' => 'Parish & friends', 'reference' => 'Grüße + thanks'];
        $url     = $handler->asString($data);
        parse_str(parse_url($url, PHP_URL_QUERY), $parameters);

        self::assertSame($data, $handler->resolveHandlerData($parameters));
        self::assertStringStartsWith('t3://psbitsPayment?', $url);
        self::assertStringNotContainsString(' ', $url);
    }
}
