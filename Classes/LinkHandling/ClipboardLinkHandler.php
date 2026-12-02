<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Templates.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendTemplates\LinkHandling;

use TYPO3\CMS\Core\LinkHandling\LinkHandlingInterface;

use function http_build_query;
use function is_string;

final class ClipboardLinkHandler implements LinkHandlingInterface
{
    /** @param array<string, mixed> $parameters */
    public function asString(array $parameters): string
    {
        return 't3://psbitsClipboard?' . http_build_query($this->resolveHandlerData($parameters), '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public function resolveHandlerData(array $data): array
    {
        return isset($data['text']) && is_string($data['text']) ? ['text' => $data['text']] : [];
    }
}
