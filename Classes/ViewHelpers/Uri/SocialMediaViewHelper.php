<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Templates.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendTemplates\ViewHelpers\Uri;

use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

use function ltrim;
use function preg_match;
use function preg_replace;
use function rawurlencode;
use function str_starts_with;
use function trim;

class SocialMediaViewHelper extends AbstractViewHelper
{
    public function initializeArguments(): void
    {
        parent::initializeArguments();
        $this->registerArgument('platform', 'string', 'Social media platform identifier.', true);
        $this->registerArgument('profile', 'string', 'Complete HTTP(S) URL or platform-specific profile ID.', false, '');
    }

    public function render(): string
    {
        $platform = $this->arguments['platform'];
        $profile  = trim($this->arguments['profile'] ?? '');

        if ('' === $profile || 1 === preg_match('~^https?://~i', $profile)) {
            return $profile;
        }

        if ('mastodon' === $platform) {
            if (1 !== preg_match('~^@?([^@/\s]+)@([a-z0-9.-]+\.[a-z]{2,})$~i', $profile, $parts)) {
                return '';
            }

            return 'https://' . $parts[2] . '/@' . rawurlencode($parts[1]);
        }

        if ('whatsapp' === $platform) {
            if (1 !== preg_match('~^\+?[0-9 ()-]+$~', $profile)) {
                return '';
            }

            $number = preg_replace('~\D~', '', $profile) ?? '';

            return '' !== $number ? 'https://wa.me/' . $number : '';
        }

        $profile = trim(ltrim($profile, '@'), '/');

        if ('' === $profile) {
            return '';
        }

        $prefix = match ($platform) {
            'bluesky'   => 'https://bsky.app/profile/',
            'discord'   => 'https://discord.gg/',
            'facebook'  => 'https://www.facebook.com/',
            'github'    => 'https://github.com/',
            'instagram' => 'https://www.instagram.com/',
            'linkedin'  => 'https://www.linkedin.com/in/',
            'pinterest' => 'https://www.pinterest.com/',
            'reddit'    => 'https://www.reddit.com/user/',
            'snapchat'  => 'https://www.snapchat.com/add/',
            'telegram'  => 'https://t.me/',
            'threads'   => 'https://www.threads.net/@',
            'tiktok'    => 'https://www.tiktok.com/@',
            'twitch'    => 'https://www.twitch.tv/',
            'x'         => 'https://x.com/',
            'youtube'   => str_starts_with($profile, 'UC') ? 'https://www.youtube.com/channel/' : 'https://www.youtube.com/@',
            default     => '',
        };

        return '' !== $prefix ? $prefix . rawurlencode($profile) : '';
    }
}
