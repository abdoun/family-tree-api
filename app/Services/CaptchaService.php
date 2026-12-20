<?php

namespace App\Services;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CaptchaService
{
    private const TTL_SECONDS = 300;

    private const MAX_ATTEMPTS = 5;

    private const CODE_LENGTH = 5;

    /** Characters without visually ambiguous ones (0/O, 1/I/L). */
    private const CHARS = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * Create a new challenge.
     *
     * The plain code is returned for tests only; the API response exposes
     * just the id and the image.
     *
     * @return array{id: string, image: string, code: string}
     */
    public function generate(): array
    {
        $code = $this->randomCode();
        $id = (string) Str::uuid();

        $this->cache()->put($this->key($id), [
            'hash' => hash('sha256', $code),
            'attempts' => 0,
        ], self::TTL_SECONDS);

        return [
            'id' => $id,
            'image' => $this->image($code),
            'code' => $code,
        ];
    }

    /**
     * Check an answer. A correct answer consumes the challenge; a wrong one
     * counts as an attempt and discards the challenge after too many.
     */
    public function verify(?string $id, ?string $answer): bool
    {
        if (! $id || ! $answer) {
            return false;
        }

        $cache = $this->cache();
        $key = $this->key($id);
        $payload = $cache->get($key);

        if (! is_array($payload)) {
            return false;
        }

        if (! hash_equals((string) $payload['hash'], hash('sha256', strtoupper(trim($answer))))) {
            $payload['attempts'] = (int) $payload['attempts'] + 1;

            if ($payload['attempts'] >= self::MAX_ATTEMPTS) {
                $cache->forget($key);
            } else {
                $cache->put($key, $payload, self::TTL_SECONDS);
            }

            return false;
        }

        $cache->forget($key);

        return true;
    }

    private function cache(): Repository
    {
        // Challenges must survive between requests; the file store always does.
        return Cache::store('file');
    }

    private function key(string $id): string
    {
        return 'captcha:'.$id;
    }

    private function randomCode(): string
    {
        $code = '';
        $max = strlen(self::CHARS) - 1;

        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $code .= self::CHARS[random_int(0, $max)];
        }

        return $code;
    }

    /**
     * Render the challenge as an inline SVG data URI.
     */
    private function image(string $code): string
    {
        $width = 180;
        $height = 56;
        $parts = [];

        $parts[] = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d">',
            $width,
            $height,
            $width,
            $height,
        );
        $parts[] = sprintf('<rect width="%d" height="%d" fill="#fafaf9"/>', $width, $height);

        for ($i = 0; $i < 6; $i++) {
            $parts[] = sprintf(
                '<path d="M %d %d C %d %d, %d %d, %d %d" fill="none" stroke="%s" stroke-width="1"/>',
                random_int(0, $width),
                random_int(0, $height),
                random_int(0, $width),
                random_int(0, $height),
                random_int(0, $width),
                random_int(0, $height),
                random_int(0, $width),
                random_int(0, $height),
                $this->randomColor(140, 200),
            );
        }

        $slot = $width / (self::CODE_LENGTH + 1);

        foreach (str_split($code) as $i => $char) {
            $x = (int) round($slot * ($i + 0.9) + $slot / 2);
            $y = (int) round($height / 2 + random_int(-5, 5));

            $parts[] = sprintf(
                '<text x="%d" y="%d" font-family="DejaVu Sans, Verdana, sans-serif" font-size="%d" fill="%s" text-anchor="middle" dominant-baseline="middle" transform="rotate(%d %d %d)">%s</text>',
                $x,
                $y,
                random_int(22, 28),
                $this->randomColor(20, 120),
                random_int(-25, 25),
                $x,
                $y,
                $char,
            );
        }

        for ($i = 0; $i < 30; $i++) {
            $parts[] = sprintf(
                '<circle cx="%d" cy="%d" r="%.1f" fill="%s" opacity="0.5"/>',
                random_int(0, $width),
                random_int(0, $height),
                random_int(5, 15) / 10,
                $this->randomColor(120, 200),
            );
        }

        $parts[] = '</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode(implode('', $parts));
    }

    private function randomColor(int $min, int $max): string
    {
        return sprintf(
            '#%02x%02x%02x',
            random_int($min, $max),
            random_int($min, $max),
            random_int($min, $max),
        );
    }
}
