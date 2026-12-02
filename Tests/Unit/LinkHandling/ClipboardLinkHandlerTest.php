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
use PSBits\FrontendTemplates\LinkHandling\ClipboardLinkHandler;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class ClipboardLinkHandlerTest extends UnitTestCase
{
    #[Test]
    public function clipboardTextRoundTripsWithoutChangingWhitespaceOrSpecialCharacters(): void
    {
        $handler = new ClipboardLinkHandler();
        $text    = "  Grüße & <text> \"quoted\" + €\nSecond line  ";
        $url     = $handler->asString(['text' => $text, 'type' => 'psbitsClipboard']);
        parse_str(parse_url($url, PHP_URL_QUERY), $parameters);

        self::assertSame(['text' => $text], $handler->resolveHandlerData($parameters));
        self::assertStringStartsWith('t3://psbitsClipboard?', $url);
        self::assertStringNotContainsString(' ', $url);
    }

    #[Test]
    public function ignoresUnknownAndNonScalarFields(): void
    {
        self::assertSame(['text' => 'Copy me'], (new ClipboardLinkHandler())->resolveHandlerData([
            'recipient' => 'Parish',
            'text'      => 'Copy me',
            'unknown'   => 'ignored',
        ]));
        self::assertSame([], (new ClipboardLinkHandler())->resolveHandlerData(['text' => ['invalid']]));
    }
}
