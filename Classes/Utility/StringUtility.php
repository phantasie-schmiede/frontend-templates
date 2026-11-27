<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Templates.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendTemplates\Utility;

use Error;
use Exception;
use InvalidArgumentException;
use JsonException;
use PSBits\Foundation\Utility\LocalizationUtility;
use Psr\Container\ContainerExceptionInterface;
use ReflectionException;
use TYPO3\CMS\Core\Context\Exception\AspectNotFoundException;

use function implode;

class StringUtility
{
    public const string LL = 'LLL:EXT:frontend_templates/Resources/Private/Language/Utility/stringUtility.xlf:';

    /**
     * @param string[] $items
     * @throws AspectNotFoundException
      * @throws ContainerExceptionInterface
      * @throws Error
      * @throws Exception
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws ReflectionException
     */
    public static function createEnumeration(array $items): string
    {
        $separator   = LocalizationUtility::translate(self::LL . 'separator');
        $conjunction = ' ' . LocalizationUtility::translate(self::LL . 'conjunction') . ' ';
        $result      = (string)array_shift($items);

        // Returns empty string on empty array or first item of an array with only one item
        if (empty($items)) {
            return $result;
        }

        $lastItem = array_pop($items);

        // Returns the last item of an array with only two items
        if (empty($items)) {
            $result .= $conjunction;
        } else {
            $result .= $separator . implode($separator, $items) . $conjunction;
        }

        return $result . $lastItem;
    }
}
