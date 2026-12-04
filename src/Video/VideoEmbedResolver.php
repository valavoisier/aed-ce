<?php

namespace App\Video;

use App\Enum\VideoOrientation;
use App\Enum\VideoProvider;

/**
 * Détecte le fournisseur (YouTube ou Facebook) d'une URL de vidéo
 * et en déduit l'URL d'intégration (iframe).
 */
final class VideoEmbedResolver
{
    private const YOUTUBE_HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'];
    private const YOUTUBE_SHORT_HOSTS = ['youtu.be', 'www.youtu.be'];
    // facebook.com, www./m./web./mbasic. et les sous-domaines de langue (fr-fr.facebook.com)
    private const FACEBOOK_HOST_PATTERN = '/^(?:(?:www|m|web|mbasic|[a-z]{2}-[a-z]{2})\.)?facebook\.com$/';
    private const FACEBOOK_SHORT_HOSTS = ['fb.watch'];

    // Le lecteur Facebook dimensionne la vidéo selon le paramètre "height" (et non selon l'iframe) :
    // la même valeur doit être appliquée à l'iframe pour que la vidéo, portrait ou paysage, soit
    // affichée en entier (bandes noires) sans recadrage.
    private const FACEBOOK_PLAYER_HEIGHT = 600;

    private const YOUTUBE_ID = '[A-Za-z0-9_-]+';

    public function resolve(string $url): ?VideoEmbed
    {
        $url = trim($url);
        $parts = parse_url($url);

        if (false === $parts || 'https' !== strtolower($parts['scheme'] ?? '') || !isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $host = strtolower($parts['host']);
        $path = $parts['path'] ?? '';
        $rawQuery = $parts['query'] ?? '';
        parse_str($rawQuery, $query);

        if (\in_array($host, self::YOUTUBE_HOSTS, true)) {
            return $this->resolveYouTube($host, $path, $query, $rawQuery);
        }

        if (\in_array($host, self::YOUTUBE_SHORT_HOSTS, true)) {
            return $this->youTubeFromId(trim($path, '/'));
        }

        if (1 === preg_match(self::FACEBOOK_HOST_PATTERN, $host)) {
            return $this->resolveFacebook($path, $query, $url);
        }

        if (\in_array($host, self::FACEBOOK_SHORT_HOSTS, true) && 1 === preg_match('#^/[A-Za-z0-9_-]+/?$#', $path)) {
            return $this->facebookEmbed('https://fb.watch'.$path);
        }

        return null;
    }

    /**
     * @param array<string, mixed> $query
     */
    private function resolveYouTube(string $host, string $path, array $query, string $rawQuery): ?VideoEmbed
    {
        // Les URLs d'intégration déjà enregistrées (/embed/...) sont conservées telles quelles.
        if (1 === preg_match('#^/embed/'.self::YOUTUBE_ID.'/?$#', $path)) {
            return new VideoEmbed(VideoProvider::YouTube, 'https://'.$host.$path.('' !== $rawQuery ? '?'.$rawQuery : ''));
        }

        if (1 === preg_match('#^/(?:shorts|live|v)/('.self::YOUTUBE_ID.')/?$#', $path, $matches)) {
            return $this->youTubeFromId($matches[1]);
        }

        if ('/watch' === rtrim($path, '/') && isset($query['v']) && \is_string($query['v'])) {
            return $this->youTubeFromId($query['v']);
        }

        return null;
    }

    private function youTubeFromId(string $id): ?VideoEmbed
    {
        if (1 !== preg_match('#^'.self::YOUTUBE_ID.'$#', $id)) {
            return null;
        }

        return new VideoEmbed(VideoProvider::YouTube, 'https://www.youtube.com/embed/'.$id);
    }

    /**
     * @param array<string, mixed> $query
     */
    private function resolveFacebook(string $path, array $query, string $url): ?VideoEmbed
    {
        $path = '/'.trim($path, '/');

        // URL d'intégration déjà fournie (src du code iframe Facebook).
        if ('/plugins/video.php' === $path) {
            $href = $query['href'] ?? null;

            if (!\is_string($href) || '/plugins/video.php' === rtrim((string) parse_url($href, \PHP_URL_PATH), '/')) {
                return null;
            }

            $inner = $this->resolve($href);

            return VideoProvider::Facebook === $inner?->provider ? $inner : null;
        }

        $isVideo = 1 === preg_match('#^/(?:[^/]+/)?videos/#', $path)
            || 1 === preg_match('#^/reels?/[^/]+#', $path)
            || 1 === preg_match('#^/share/[vr]/[^/]+#', $path)
            || ('/watch' === $path && isset($query['v']))
            || ('/video.php' === $path && (isset($query['v']) || isset($query['id'])));

        if (!$isVideo) {
            return null;
        }

        // Les Reels sont verticaux ; l'orientation des autres vidéos Facebook n'est pas déductible de l'URL.
        $isReel = 1 === preg_match('#^/(?:reels?|share/r)/[^/]+#', $path);

        // Le fragment est inutile pour Facebook.
        return $this->facebookEmbed(explode('#', $url, 2)[0], $isReel ? VideoOrientation::Portrait : VideoOrientation::Landscape);
    }

    private function facebookEmbed(string $videoUrl, VideoOrientation $orientation = VideoOrientation::Landscape): VideoEmbed
    {
        return new VideoEmbed(
            VideoProvider::Facebook,
            'https://www.facebook.com/plugins/video.php?'.http_build_query([
                'href' => $videoUrl,
                'show_text' => 'false',
                'height' => self::FACEBOOK_PLAYER_HEIGHT,
            ], '', '&', \PHP_QUERY_RFC3986),
            self::FACEBOOK_PLAYER_HEIGHT,
            $orientation,
            $videoUrl,
        );
    }
}
