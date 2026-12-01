<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Templates.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendTemplates\Enum;

use Error;
use Exception;
use PSBits\Foundation\Utility\LocalizationUtility;
use Psr\Container\ContainerExceptionInterface;

enum AiStatus: string
{
    case Created  = 'created';
    case Modified = 'modified';
    case None     = 'none';

    public const string FRONTEND_LL = 'LLL:EXT:frontend_templates/Resources/Private/Language/Frontend/Enum/aiStatus.xlf:';

    /**
     * @throws ContainerExceptionInterface
     * @throws Error
     * @throws Exception
     */
    public function getLabel(): string
    {
        return LocalizationUtility::translate(self::FRONTEND_LL . $this->value) ?? '';
    }
}
