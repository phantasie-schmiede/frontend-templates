<?php

declare(strict_types=1);

/*
 * This file is part of PSBits Frontend Templates.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace PSBits\FrontendTemplates\Tests\Unit\ViewHelpers\Uri;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PSBits\FrontendTemplates\ViewHelpers\Uri\SocialMediaViewHelper;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

class SocialMediaViewHelperTest extends UnitTestCase
{
    /**
     * @return array<string, array{string, string|null, string}>
     */
    public static function profiles(): array
    {
        return [
            'bluesky'                     => ['bluesky', 'example.bsky.social', 'https://bsky.app/profile/example.bsky.social'],
            'discord invitation'          => ['discord', 'inviteCode', 'https://discord.gg/inviteCode'],
            'empty'                       => ['instagram', '', ''],
            'facebook'                    => ['facebook', 'example', 'https://www.facebook.com/example'],
            'github'                      => ['github', 'example', 'https://github.com/example'],
            'http URL'                    => ['facebook', 'http://example.org/profile', 'http://example.org/profile'],
            'https URL'                   => ['instagram', ' https://example.org/profile?x=1&y=2 ', 'https://example.org/profile?x=1&y=2'],
            'instagram handle'            => ['instagram', '@example', 'https://www.instagram.com/example'],
            'linkedin'                    => ['linkedin', 'example', 'https://www.linkedin.com/in/example'],
            'mastodon handle'             => ['mastodon', '@example@church.social', 'https://church.social/@example'],
            'mastodon missing instance'   => ['mastodon', '@example', ''],
            'mastodon without leading at' => ['mastodon', 'example@church.social', 'https://church.social/@example'],
            'missing'                     => ['instagram', null, ''],
            'only at'                     => ['instagram', '@', ''],
            'pinterest'                   => ['pinterest', 'example', 'https://www.pinterest.com/example'],
            'reddit'                      => ['reddit', 'example', 'https://www.reddit.com/user/example'],
            'signal sharing URL'          => ['signal', 'https://signal.me/#eu/example', 'https://signal.me/#eu/example'],
            'signal username'             => ['signal', 'example.123', ''],
            'snapchat'                    => ['snapchat', 'example', 'https://www.snapchat.com/add/example'],
            'telegram'                    => ['telegram', '@example', 'https://t.me/example'],
            'threads'                     => ['threads', '@example', 'https://www.threads.net/@example'],
            'tiktok'                      => ['tiktok', '@example', 'https://www.tiktok.com/@example'],
            'twitch'                      => ['twitch', 'example', 'https://www.twitch.tv/example'],
            'unknown platform'            => ['unknown', 'example', ''],
            'uppercase scheme'            => ['x', 'HTTPS://example.org/profile', 'HTTPS://example.org/profile'],
            'URL encoding'                => ['instagram', 'example?foo=bar', 'https://www.instagram.com/example%3Ffoo%3Dbar'],
            'whatsapp'                    => ['whatsapp', '+49 (123) 456-789', 'https://wa.me/49123456789'],
            'whatsapp invalid'            => ['whatsapp', 'channelName', ''],
            'whitespace'                  => ['instagram', '   ', ''],
            'x'                           => ['x', '@example', 'https://x.com/example'],
            'youtube channel'             => ['youtube', 'UC123456', 'https://www.youtube.com/channel/UC123456'],
            'youtube handle'              => ['youtube', '@example', 'https://www.youtube.com/@example'],
            'youtube name'                => ['youtube', 'example', 'https://www.youtube.com/@example'],
        ];
    }

    #[DataProvider('profiles')]
    #[Test]
    public function resolvesProfile(string $platform, ?string $profile, string $expected): void
    {
        $subject = new SocialMediaViewHelper();
        $subject->initializeArguments();
        $subject->setArguments(['platform' => $platform, 'profile' => $profile]);

        self::assertSame($expected, $subject->render());
    }
}
