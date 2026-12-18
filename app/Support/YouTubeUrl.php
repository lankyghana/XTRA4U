<?php

namespace App\Support;

/**
 * Strict, offline parser for YouTube video links.
 *
 * It never fetches anything and never returns text taken from the input other than the 11-character video ID,
 * which must match a fixed alphabet. Everything the application renders (embed URL, thumbnail, "open on YouTube"
 * link) is rebuilt from that ID, so a manipulated link cannot steer the embed anywhere else.
 *
 * Accepted (http/https, no credentials, no port):
 *   youtube.com | www.youtube.com | m.youtube.com : /watch?v=ID, /shorts/ID, /embed/ID
 *   youtube-nocookie.com | www.youtube-nocookie.com : /embed/ID
 *   youtu.be | www.youtu.be                        : /ID
 * A playlist-only link (no video ID) is rejected; /watch?v=ID&list=... is accepted and the list is ignored.
 */
final class YouTubeUrl
{
    public const ID_PATTERN = '/\A[A-Za-z0-9_-]{11}\z/';

    private const WATCH_HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com'];

    private const EMBED_ONLY_HOSTS = ['youtube-nocookie.com', 'www.youtube-nocookie.com'];

    private const SHORT_HOSTS = ['youtu.be', 'www.youtu.be'];

    /** 11 characters, so it matches the ID alphabet, but it is YouTube's playlist player, not a video. */
    private const RESERVED_IDS = ['videoseries'];

    /** The video ID for a supported YouTube link, or null when the input is not exactly that. */
    public static function extractVideoId(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $input = trim($input);

        // Bound the work and refuse anything that is not one plain URL: whitespace/control characters,
        // markup (pasted iframe HTML), and backslashes (a classic host-confusion trick).
        if ($input === '' || strlen($input) > 2048
            || preg_match('/[\x00-\x20\x7f<>"\'`\\\\]/', $input) === 1) {
            return null;
        }

        $parts = parse_url($input);
        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return null;
        }

        if (! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return null;
        }

        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return null;
        }

        $host = strtolower($parts['host']);
        $segments = array_values(array_filter(explode('/', (string) ($parts['path'] ?? '')), fn ($s) => $s !== ''));

        if (in_array($host, self::SHORT_HOSTS, true)) {
            $id = count($segments) === 1 ? $segments[0] : null;
        } elseif (in_array($host, self::EMBED_ONLY_HOSTS, true)) {
            $id = count($segments) === 2 && $segments[0] === 'embed' ? $segments[1] : null;
        } elseif (in_array($host, self::WATCH_HOSTS, true)) {
            $id = self::idFromWatchHostPath($segments, (string) ($parts['query'] ?? ''));
        } else {
            return null;
        }

        return self::isValidId($id) ? $id : null;
    }

    public static function isValidId(mixed $id): bool
    {
        return is_string($id)
            && preg_match(self::ID_PATTERN, $id) === 1
            && ! in_array(strtolower($id), self::RESERVED_IDS, true);
    }

    /** Privacy-enhanced embed URL, built only from a validated ID. */
    public static function embedUrl(string $videoId): ?string
    {
        return self::isValidId($videoId) ? 'https://www.youtube-nocookie.com/embed/'.$videoId : null;
    }

    public static function thumbnailUrl(string $videoId): ?string
    {
        return self::isValidId($videoId) ? 'https://i.ytimg.com/vi/'.$videoId.'/hqdefault.jpg' : null;
    }

    /** Canonical link we store and show for "open on YouTube". */
    public static function watchUrl(string $videoId): ?string
    {
        return self::isValidId($videoId) ? 'https://www.youtube.com/watch?v='.$videoId : null;
    }

    /** @param  list<string>  $segments */
    private static function idFromWatchHostPath(array $segments, string $query): ?string
    {
        if ($segments === ['watch']) {
            parse_str($query, $params);
            $v = $params['v'] ?? null;

            return is_string($v) ? $v : null;
        }

        if (count($segments) === 2 && in_array($segments[0], ['shorts', 'embed'], true)) {
            return $segments[1];
        }

        return null;
    }
}
