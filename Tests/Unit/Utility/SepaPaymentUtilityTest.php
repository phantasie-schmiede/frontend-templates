<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Templates.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendTemplates\Tests\Unit\Utility;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PSBits\FrontendTemplates\Utility\SepaPaymentUtility;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

use function str_repeat;

class SepaPaymentUtilityTest extends UnitTestCase
{
    public static function invalidPayments(): array
    {
        return [
            'amount precision'        => [['amount' => '12.345']],
            'array injection'         => [['iban' => ['DE89370400440532013000']]],
            'checksum'                => [['iban' => 'DE89370400440532013001']],
            'control character'       => [['reference' => "Donation\nInjected line"]],
            'empty recipient'         => [['recipient' => '']],
            'invalid BIC'             => [['bic' => 'INVALID']],
            'negative amount'         => [['amount' => '-1']],
            'oversized UTF-8 payload' => [['recipient' => str_repeat('€', 70), 'reference' => str_repeat('€', 140)]],
            'reference length'        => [['reference' => str_repeat('x', 141)]],
            'zero amount'             => [['amount' => '0']],
        ];
    }

    #[Test]
    public function normalizesPaymentAndBuildsAnEpcPayload(): void
    {
        $payment = SepaPaymentUtility::normalize([
            'amount'    => '12,5',
            'bic'       => 'cobadeffxxx',
            'iban'      => 'de89 3704 0044 0532 0130 00',
            'recipient' => ' Parish ',
            'reference' => 'Donation & thanks',
        ]);

        self::assertSame('12.50', $payment['amount']);
        self::assertSame("BCD\n002\n1\nSCT\nCOBADEFFXXX\nParish\nDE89370400440532013000\nEUR12.50\n\n\nDonation & thanks", SepaPaymentUtility::payload($payment));
    }

    #[Test]
    public function optionalFieldsRemainEmpty(): void
    {
        $payment = SepaPaymentUtility::normalize(['iban' => 'DE89370400440532013000', 'recipient' => 'Parish']);

        self::assertSame('', $payment['amount']);
        self::assertSame("BCD\n002\n1\nSCT\n\nParish\nDE89370400440532013000\n\n\n\n", SepaPaymentUtility::payload($payment));
    }

    #[DataProvider('invalidPayments')]
    #[Test]
    public function rejectsInvalidPayments(array $overrides): void
    {
        $this->expectException(InvalidArgumentException::class);
        SepaPaymentUtility::normalize($overrides + ['iban' => 'DE89370400440532013000', 'recipient' => 'Parish']);
    }
}
