<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Templates.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendTemplates\Utility;

use InvalidArgumentException;

use function implode;
use function is_string;
use function str_replace;
use function strlen;
use function substr;
use function trim;

final class SepaPaymentUtility
{
    /**
     * @param array<string, mixed> $data
     * @return array{amount: string, bic: string, iban: string, recipient: string, reference: string}
     * @throws InvalidArgumentException
     */
    public static function normalize(array $data): array
    {
        $payment = [];

        foreach (['amount', 'bic', 'iban', 'recipient', 'reference'] as $field) {
            $value = $data[$field] ?? '';

            if (!is_string($value) || 1 === preg_match('/[\x00-\x1f\x7f]/', $value)) {
                throw new InvalidArgumentException('Invalid SEPA field: ' . $field, 1796200001);
            }

            $payment[$field] = trim($value);
        }

        $payment['iban'] = strtoupper(str_replace(' ', '', $payment['iban']));
        $payment['bic']  = strtoupper(str_replace(' ', '', $payment['bic']));

        if (!self::isValidIban($payment['iban'])) {
            throw new InvalidArgumentException('Invalid IBAN.', 1796200002);
        }

        if ('' !== $payment['bic'] && 1 !== preg_match('/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/', $payment['bic'])) {
            throw new InvalidArgumentException('Invalid BIC.', 1796200003);
        }

        if ('' === $payment['recipient'] || 70 < mb_strlen($payment['recipient'], 'UTF-8') || 140 < mb_strlen($payment['reference'], 'UTF-8')) {
            throw new InvalidArgumentException('Invalid recipient or payment reference.', 1796200004);
        }

        if ('' !== $payment['amount']) {
            $payment['amount'] = str_replace(',', '.', $payment['amount']);

            if (1 !== preg_match('/^\d{1,9}(\.\d{1,2})?$/', $payment['amount']) || 0 >= (float)$payment['amount']) {
                throw new InvalidArgumentException('Invalid EUR amount.', 1796200005);
            }

            $payment['amount'] = number_format((float)$payment['amount'], 2, '.', '');
        }

        if (331 < strlen(self::payload($payment))) {
            throw new InvalidArgumentException('The EPC payload exceeds 331 bytes.', 1796200006);
        }

        return $payment;
    }

    /**
     * @param array{amount: string, bic: string, iban: string, recipient: string, reference: string} $payment
     */
    public static function payload(array $payment): string
    {
        return implode("\n", [
            'BCD', '002', '1', 'SCT', $payment['bic'], $payment['recipient'], $payment['iban'],
            '' === $payment['amount'] ? '' : 'EUR' . $payment['amount'], '', '', $payment['reference'],
        ]);
    }

    private static function isValidIban(string $iban): bool
    {
        if (1 !== preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $iban)) {
            return false;
        }

        $rearranged = substr($iban, 4) . substr($iban, 0, 4);
        $remainder  = 0;

        foreach (str_split($rearranged) as $character) {
            $digits = ctype_digit($character) ? $character : (string)(ord($character) - 55);

            foreach (str_split($digits) as $digit) {
                $remainder = ($remainder * 10 + (int)$digit) % 97;
            }
        }

        return 1 === $remainder;
    }
}
