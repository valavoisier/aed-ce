<?php

namespace App\Tests\Video;

use App\Enum\VideoOrientation;
use App\Enum\VideoProvider;
use App\Video\VideoEmbedResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class VideoEmbedResolverTest extends TestCase
{
    #[DataProvider('youtubeUrls')]
    public function testResolvesYouTube(string $url, string $expected): void
    {
        $embed = (new VideoEmbedResolver())->resolve($url);

        self::assertNotNull($embed);
        self::assertSame(VideoProvider::YouTube, $embed->provider);
        self::assertSame($expected, $embed->embedUrl);
    }

    /** @return iterable<string, array{string, string}> */
    public static function youtubeUrls(): iterable
    {
        yield 'embed (existant)' => ['https://www.youtube.com/embed/abc', 'https://www.youtube.com/embed/abc'];
        yield 'embed avec paramètres' => ['https://www.youtube.com/embed/abc?start=10', 'https://www.youtube.com/embed/abc?start=10'];
        yield 'watch' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=5', 'https://www.youtube.com/embed/dQw4w9WgXcQ'];
        yield 'youtu.be' => ['https://youtu.be/dQw4w9WgXcQ?si=x', 'https://www.youtube.com/embed/dQw4w9WgXcQ'];
        yield 'shorts' => ['https://www.youtube.com/shorts/dQw4w9WgXcQ', 'https://www.youtube.com/embed/dQw4w9WgXcQ'];
    }

    #[DataProvider('facebookUrls')]
    public function testResolvesFacebook(string $url, string $expectedHref): void
    {
        $embed = (new VideoEmbedResolver())->resolve($url);

        self::assertNotNull($embed);
        self::assertSame(VideoProvider::Facebook, $embed->provider);
        self::assertSame('https://www.facebook.com/plugins/video.php?href='.rawurlencode($expectedHref).'&show_text=false&height=600', $embed->embedUrl);
        self::assertSame(600, $embed->height);
        self::assertSame($expectedHref, $embed->sourceUrl);
    }

    /** @return iterable<string, array{string, string}> */
    public static function facebookUrls(): iterable
    {
        yield 'page videos' => ['https://www.facebook.com/aed/videos/123456789/', 'https://www.facebook.com/aed/videos/123456789/'];
        yield 'watch' => ['https://fr-fr.facebook.com/watch/?v=123', 'https://fr-fr.facebook.com/watch/?v=123'];
        yield 'reel' => ['https://www.facebook.com/reel/123456', 'https://www.facebook.com/reel/123456'];
        yield 'share' => ['https://www.facebook.com/share/v/AbC123/', 'https://www.facebook.com/share/v/AbC123/'];
        yield 'fb.watch' => ['https://fb.watch/AbC123/', 'https://fb.watch/AbC123/'];
        yield 'code iframe' => [
            'https://www.facebook.com/plugins/video.php?href=https%3A%2F%2Fwww.facebook.com%2Faed%2Fvideos%2F123%2F&show_text=false&width=560',
            'https://www.facebook.com/aed/videos/123/',
        ];
    }

    #[DataProvider('orientations')]
    public function testDetectsOrientation(string $url, VideoOrientation $expected): void
    {
        $embed = (new VideoEmbedResolver())->resolve($url);

        self::assertNotNull($embed);
        self::assertSame($expected, $embed->orientation);
    }

    /** @return iterable<string, array{string, VideoOrientation}> */
    public static function orientations(): iterable
    {
        yield 'reel' => ['https://www.facebook.com/reel/123456', VideoOrientation::Portrait];
        yield 'reels' => ['https://www.facebook.com/reels/123456/', VideoOrientation::Portrait];
        yield 'share reel' => ['https://www.facebook.com/share/r/AbC123/', VideoOrientation::Portrait];
        yield 'code iframe d\'un reel' => ['https://www.facebook.com/plugins/video.php?href=https%3A%2F%2Fwww.facebook.com%2Freel%2F123%2F', VideoOrientation::Portrait];
        yield 'page videos' => ['https://www.facebook.com/aed/videos/123456789/', VideoOrientation::Landscape];
        yield 'share video' => ['https://www.facebook.com/share/v/AbC123/', VideoOrientation::Landscape];
        yield 'fb.watch' => ['https://fb.watch/AbC123/', VideoOrientation::Landscape];
        yield 'youtube' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', VideoOrientation::Landscape];
        yield 'youtube shorts' => ['https://www.youtube.com/shorts/dQw4w9WgXcQ', VideoOrientation::Landscape];
    }

    #[DataProvider('invalidUrls')]
    public function testRejectsUnsupportedUrls(string $url): void
    {
        self::assertNull((new VideoEmbedResolver())->resolve($url));
    }

    /** @return iterable<string, array{string}> */
    public static function invalidUrls(): iterable
    {
        yield 'http' => ['http://www.youtube.com/embed/abc'];
        yield 'autre fournisseur' => ['https://vimeo.com/123'];
        yield 'faux domaine' => ['https://www.youtube.com.evil.test/embed/abc'];
        yield 'chaîne vide' => [''];
        yield 'youtube sans vidéo' => ['https://www.youtube.com/@aed'];
        yield 'page facebook' => ['https://www.facebook.com/aed'];
        yield 'plugin vers une page' => ['https://www.facebook.com/plugins/video.php?href=https%3A%2F%2Fevil.test%2Fx'];
    }
}
