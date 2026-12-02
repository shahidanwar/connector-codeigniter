<?php

declare(strict_types=1);

namespace LivingWeb\CodeIgniter\Support;

/**
 * Splits HTML into connector-contract sections and gives headings the
 * stable ids those sections are anchored to.
 *
 * Run `withHeadingIds()` over the HTML you render on the page and
 * `fromHtml()` over the same HTML when building the document, and the
 * anchors sent to the core match what the visitor sees. Mirrors the Laravel
 * package and the WordPress plugin so a section id means the same thing on
 * every platform.
 */
final class Sections
{
    /**
     * Add an `id` to every h1-h6 that lacks one, derived from the heading
     * text. Existing ids (Gutenberg's "HTML anchor", a theme's own) are kept
     * and never duplicated. Idempotent.
     */
    public static function withHeadingIds(string $html): string
    {
        $taken = [];
        if (preg_match_all('/\bid=["\']([^"\']+)["\']/i', $html, $m) > 0) {
            foreach ($m[1] as $id) {
                $taken[$id] = true;
            }
        }

        $result = preg_replace_callback(
            '/<h([1-6])\b([^>]*)>(.*?)<\/h\1>/is',
            static function (array $m) use (&$taken): string {
                if (preg_match('/\bid=["\'][^"\']*["\']/i', $m[2]) === 1) {
                    return $m[0];
                }

                $base = self::slug(self::text($m[3]));
                $id = $base === '' ? 'section' : $base;
                $n = 1;
                while (isset($taken[$id])) {
                    $n++;
                    $id = "{$base}-{$n}";
                }
                $taken[$id] = true;

                return "<h{$m[1]} id=\"{$id}\"{$m[2]}>{$m[3]}</h{$m[1]}>";
            },
            $html
        );

        return is_string($result) ? $result : $html;
    }

    /**
     * Split HTML at its headings. Each heading starts a section whose id is
     * the heading's id attribute (call `withHeadingIds()` first so there
     * always is one). Text before the first heading becomes "intro".
     *
     * @return array<int, array{id: string, heading: ?string, level: ?int, anchor: ?string, text: string}>
     */
    public static function fromHtml(string $html): array
    {
        $html = self::withHeadingIds($html);
        $parts = preg_split('/(<h([1-6])\b[^>]*>.*?<\/h\2>)/is', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

        if ($parts === false) {
            return self::single($html);
        }

        $sections = [];
        $seen = [];

        $flush = static function (?array $heading, string $body) use (&$sections, &$seen): void {
            $text = self::text($body);
            if ($text === '' && $heading === null) {
                return;
            }
            $base = $heading['id'] ?? 'intro';
            $id = $base === '' ? 'section' : $base;
            $n = ($seen[$id] ?? 0) + 1;
            $seen[$id] = $n;
            $id = $n > 1 ? "{$id}-{$n}" : $id;

            $sections[] = [
                'id' => self::validId($id),
                'heading' => $heading['text'] ?? null,
                'level' => $heading['level'] ?? null,
                'anchor' => isset($heading['id']) ? '#'.$heading['id'] : null,
                'text' => $text === '' ? ($heading['text'] ?? '') : $text,
            ];
        };

        $pending = null;
        $body = '';
        $count = count($parts);
        for ($i = 0; $i < $count; $i++) {
            $chunk = $parts[$i];
            if (preg_match('/^<h([1-6])\b([^>]*)>(.*?)<\/h\1>$/is', $chunk, $m) === 1) {
                $flush($pending, $body);
                $body = '';
                $id = preg_match('/\bid=["\']([^"\']+)["\']/i', $m[2], $idm) === 1 ? $idm[1] : null;
                $pending = ['text' => self::text($m[3]), 'level' => (int) $m[1], 'id' => $id];
                $i++; // skip the captured level group
            } else {
                $body .= $chunk;
            }
        }
        $flush($pending, $body);

        return $sections === [] ? self::single($html) : self::clamp($sections);
    }

    /** @return array<int, array{id: string, heading: ?string, level: ?int, anchor: ?string, text: string}> */
    public static function single(string $html, string $id = 'body'): array
    {
        $text = self::text($html);

        return $text === '' ? [] : self::clamp([['id' => $id, 'heading' => null, 'level' => null, 'anchor' => null, 'text' => $text]]);
    }

    public static function text(string $html): string
    {
        // Drop script/style bodies, then tags, then collapse whitespace.
        $html = (string) preg_replace('/<(script|style|template)\b[^>]*>.*?<\/\1>/is', ' ', $html);
        $text = html_entity_decode(strip_tags(str_replace(['<br', '</p', '</li', '</tr', '</div'], [' <br', ' </p', ' </li', ' </tr', ' </div'], $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    public static function slug(string $text): string
    {
        $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', self::ascii($text)), '-'));

        return substr($slug, 0, 100);
    }

    /** Section ids must match ^[A-Za-z0-9._:-]{1,120}$ in the contract. */
    private static function validId(string $id): string
    {
        $id = (string) preg_replace('/[^A-Za-z0-9._:-]+/', '-', $id);
        $id = trim(substr($id, 0, 120), '-');

        return $id === '' ? 'section' : $id;
    }

    /**
     * Keep every section under the contract's 20000-character limit by
     * splitting long ones at paragraph boundaries, and cap the count at 500.
     *
     * @param  array<int, array{id: string, heading: ?string, level: ?int, anchor: ?string, text: string}>  $sections
     * @return array<int, array{id: string, heading: ?string, level: ?int, anchor: ?string, text: string}>
     */
    private static function clamp(array $sections): array
    {
        $out = [];
        foreach ($sections as $section) {
            if (mb_strlen($section['text']) <= 20000) {
                $out[] = $section;

                continue;
            }
            $chunks = mb_str_split($section['text'], 19000);
            foreach ($chunks as $i => $chunk) {
                $part = $section;
                $part['text'] = $chunk;
                if ($i > 0) {
                    $part['id'] = $section['id'].'.'.($i + 1);
                }
                $out[] = $part;
            }
        }

        return array_slice($out, 0, 500);
    }

    private static function ascii(string $text): string
    {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);

        return is_string($converted) ? $converted : $text;
    }
}
