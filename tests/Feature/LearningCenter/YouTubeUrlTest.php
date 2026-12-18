<?php

namespace Tests\Feature\LearningCenter;

use App\Support\YouTubeUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class YouTubeUrlTest extends TestCase
{
    #[DataProvider('accepted')]
    public function test_supported_links_yield_the_video_id(string $url): void
    {
        $this->assertSame('dQw4w9WgXcQ', YouTubeUrl::extractVideoId($url));
    }

    public static function accepted(): array
    {
        return [
            'watch' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
            'watch no www' => ['https://youtube.com/watch?v=dQw4w9WgXcQ'],
            'watch mobile' => ['https://m.youtube.com/watch?v=dQw4w9WgXcQ'],
            'watch with extras' => ['https://www.youtube.com/watch?feature=share&v=dQw4w9WgXcQ&t=42s'],
            'watch with playlist but a video id' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&list=PL1234567890'],
            'short link' => ['https://youtu.be/dQw4w9WgXcQ'],
            'short link with time' => ['https://youtu.be/dQw4w9WgXcQ?t=10'],
            'shorts' => ['https://www.youtube.com/shorts/dQw4w9WgXcQ'],
            'embed' => ['https://www.youtube.com/embed/dQw4w9WgXcQ'],
            'nocookie embed' => ['https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
            'http scheme' => ['http://www.youtube.com/watch?v=dQw4w9WgXcQ'],
            'upper-case host' => ['https://WWW.YOUTUBE.COM/watch?v=dQw4w9WgXcQ'],
            'surrounding whitespace' => ["  https://youtu.be/dQw4w9WgXcQ \n"],
            'trailing slash' => ['https://youtu.be/dQw4w9WgXcQ/'],
        ];
    }

    #[DataProvider('rejected')]
    public function test_everything_else_is_rejected(?string $url): void
    {
        $this->assertNull(YouTubeUrl::extractVideoId($url));
    }

    public static function rejected(): array
    {
        return [
            'null' => [null],
            'empty' => [''],
            'plain text' => ['not a url'],
            'bare id' => ['dQw4w9WgXcQ'],
            'other site' => ['https://vimeo.com/123456789'],
            'other site, youtube in query' => ['https://evil.example/watch?v=dQw4w9WgXcQ&u=youtube.com'],
            'other site, youtube in path' => ['https://evil.example/https://www.youtube.com/watch?v=dQw4w9WgXcQ'],
            'lookalike suffix' => ['https://youtube.com.evil.example/watch?v=dQw4w9WgXcQ'],
            'lookalike prefix' => ['https://evilyoutube.com/watch?v=dQw4w9WgXcQ'],
            'unlisted subdomain' => ['https://studio.youtube.com/watch?v=dQw4w9WgXcQ'],
            'userinfo trick' => ['https://www.youtube.com@evil.example/watch?v=dQw4w9WgXcQ'],
            'userinfo on youtube' => ['https://user:pw@www.youtube.com/watch?v=dQw4w9WgXcQ'],
            'backslash trick' => ['https://evil.example\\@www.youtube.com/watch?v=dQw4w9WgXcQ'],
            'custom port' => ['https://www.youtube.com:8443/watch?v=dQw4w9WgXcQ'],
            'javascript scheme' => ['javascript:alert(1)//youtube.com/watch?v=dQw4w9WgXcQ'],
            'data scheme' => ['data:text/html,<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ">'],
            'ftp scheme' => ['ftp://www.youtube.com/watch?v=dQw4w9WgXcQ'],
            'scheme-relative' => ['//www.youtube.com/watch?v=dQw4w9WgXcQ'],
            'iframe html' => ['<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ"></iframe>'],
            'iframe html with other src' => ['<iframe src="https://evil.example/x"></iframe>'],
            'playlist only' => ['https://www.youtube.com/playlist?list=PL1234567890abcdef'],
            'watch without v' => ['https://www.youtube.com/watch?list=PL1234567890abcdef'],
            'embed videoseries (11 chars but a playlist)' => ['https://www.youtube.com/embed/videoseries?list=PL1234567890abcdef'],
            'channel' => ['https://www.youtube.com/@xtra4u'],
            'home page' => ['https://www.youtube.com/'],
            'id too short' => ['https://www.youtube.com/watch?v=abc'],
            'id too long' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQQ'],
            'id with bad chars' => ['https://www.youtube.com/watch?v=dQw4w9Wg"cQ'],
            'id with path traversal' => ['https://www.youtube.com/embed/..%2F..%2Fevil'],
            'v as array' => ['https://www.youtube.com/watch?v[]=dQw4w9WgXcQ'],
            'extra path segments' => ['https://www.youtube.com/embed/dQw4w9WgXcQ/extra'],
            'short link extra segment' => ['https://youtu.be/dQw4w9WgXcQ/extra'],
            'nocookie but not embed' => ['https://www.youtube-nocookie.com/watch?v=dQw4w9WgXcQ'],
            'embedded whitespace' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ <script>'],
            'too long' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&x='.str_repeat('a', 2100)],
        ];
    }

    public function test_urls_are_rebuilt_only_from_a_valid_id(): void
    {
        $this->assertSame('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', YouTubeUrl::embedUrl('dQw4w9WgXcQ'));
        $this->assertSame('https://i.ytimg.com/vi/dQw4w9WgXcQ/hqdefault.jpg', YouTubeUrl::thumbnailUrl('dQw4w9WgXcQ'));
        $this->assertSame('https://www.youtube.com/watch?v=dQw4w9WgXcQ', YouTubeUrl::watchUrl('dQw4w9WgXcQ'));

        foreach (['', 'short', 'dQw4w9WgXcQ"onload=x', '../../evil/xx', 'videoseries'] as $bad) {
            $this->assertNull(YouTubeUrl::embedUrl($bad), $bad);
            $this->assertNull(YouTubeUrl::thumbnailUrl($bad), $bad);
            $this->assertNull(YouTubeUrl::watchUrl($bad), $bad);
        }
    }
}
