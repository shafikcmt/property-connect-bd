<?php

declare(strict_types=1);

namespace App\Support;

/** Turns a YouTube or Vimeo page link into the matching player URL. Anything else is refused, so only those two hosts are ever framed. */
final class VideoEmbed
{
    /** @return array{provider: string, src: string}|null */
    public static function from(?string $url): ?array
    {
        if (! $url || ! preg_match('~^https://(?:www\.|m\.)?(youtube\.com|youtu\.be|vimeo\.com)/~i', $url)) {
            return null;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);

        if (str_ends_with($host, 'youtu.be')) {
            $id = trim($path, '/');
        } elseif (str_ends_with($host, 'youtube.com')) {
            $id = (string) ($q['v'] ?? (preg_match('~^/(?:embed|shorts|live)/([\w-]{11})~', $path, $m) ? $m[1] : ''));
        } else {
            return preg_match('~/(\d{6,12})(?:/([0-9a-f]{8,12}))?/?$~', $path, $m)
                ? ['provider' => 'Vimeo', 'src' => 'https://player.vimeo.com/video/'.$m[1].(isset($m[2]) ? '?h='.$m[2].'&autoplay=1' : '?autoplay=1')]
                : null;
        }

        return preg_match('~^[\w-]{11}$~', $id) ? ['provider' => 'YouTube', 'src' => 'https://www.youtube-nocookie.com/embed/'.$id.'?autoplay=1&rel=0'] : null;
    }
}
