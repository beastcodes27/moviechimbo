<?php

namespace App\Support;

/**
 * Turns a video link pasted by an admin into something a page can play:
 * an embeddable player (YouTube, Vimeo, Google Drive) or a direct file for <video>.
 */
final class VideoSource
{
    private function __construct(
        public readonly string $type, // 'embed' (iframe) or 'file' (<video>)
        public readonly string $src,
    ) {}

    public static function file(string $src): self
    {
        return new self('file', $src);
    }

    public static function fromUrl(?string $url): ?self
    {
        if (! $url || ! preg_match('~^https?://~i', $url)) {
            return null;
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([\w-]{11})~i', $url, $m)) {
            return new self('embed', "https://www.youtube-nocookie.com/embed/{$m[1]}");
        }
        if (preg_match('~vimeo\.com/(?:video/)?(\d+)(?:/(\w+))?~i', $url, $m)) {
            // Unlisted Vimeo links carry a hash after the id: vimeo.com/123/abc
            $hash = isset($m[2]) ? "?h={$m[2]}" : '';

            return new self('embed', "https://player.vimeo.com/video/{$m[1]}{$hash}");
        }
        if (preg_match('~drive\.google\.com/(?:file/d/|open\?id=)([\w-]+)~i', $url, $m)) {
            return new self('embed', "https://drive.google.com/file/d/{$m[1]}/preview");
        }
        if (preg_match('~\.(mp4|webm|mov|m4v|ogv)$~i', (string) parse_url($url, PHP_URL_PATH))) {
            return new self('file', $url);
        }

        return null;
    }

    public function isEmbed(): bool
    {
        return $this->type === 'embed';
    }
}
