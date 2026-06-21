<?php

namespace App\Support;

/**
 * Splits an AI message into human-readable prose and a structured chart spec.
 *
 * The model is asked to append a ```chart JSON block, but it is not perfectly
 * consistent — it may use ```json, no language tag, an escaped ("...") form, or
 * even no fences at all. Parsing this on the client in several places led to raw
 * JSON leaking into the chat text and the PDF export. This is the single source
 * of truth: the API returns clean `content` plus a structured `chart`, and every
 * surface (chat, resumed chat, PDF) consumes those instead of re-parsing.
 */
class AiChartExtractor
{
    /**
     * @return array{text: string, chart: array<string, mixed>|null}
     */
    public static function split(?string $content): array
    {
        $content ??= '';
        $span = self::locate($content);

        if ($span === null) {
            return ['text' => self::tidy($content), 'chart' => null];
        }

        $chart = json_decode($span['json'], true);
        $text = substr($content, 0, $span['start']).substr($content, $span['end']);

        return [
            'text' => self::tidy($text),
            'chart' => is_array($chart) ? $chart : null,
        ];
    }

    /** Clean prose only (chart block removed). */
    public static function clean(?string $content): string
    {
        return self::split($content)['text'];
    }

    /** Structured chart spec, or null. */
    public static function extract(?string $content): ?array
    {
        return self::split($content)['chart'];
    }

    /**
     * Locate the chart JSON inside the content.
     *
     * @return array{start: int, end: int, json: string}|null
     */
    private static function locate(string $content): ?array
    {
        // 1. Fenced block: ```chart / ```json / ``` … ``` (also escaped ("…") form)
        if (preg_match_all('/```[ \t]*(?:chart|json)?[ \t]*\r?\n?([\s\S]*?)```/i',
            $content, $matches, PREG_OFFSET_CAPTURE)) {
            foreach ($matches[0] as $i => $full) {
                $inner = trim($matches[1][$i][0]);
                if (preg_match('/^\("([\s\S]*)"\)$/', $inner, $mm)) {
                    $inner = stripcslashes($mm[1]);
                }
                if (self::looksLikeChart($inner)) {
                    return [
                        'start' => $full[1],
                        'end' => $full[1] + strlen($full[0]),
                        'json' => $inner,
                    ];
                }
            }
        }

        // 2. Unfenced balanced {...} object that is a chart spec.
        $offset = strpos($content, '{');
        while ($offset !== false) {
            $end = self::matchBrace($content, $offset);
            if ($end !== null) {
                $json = substr($content, $offset, $end - $offset);
                if (self::looksLikeChart($json)) {
                    return ['start' => $offset, 'end' => $end, 'json' => $json];
                }
            }
            $offset = strpos($content, '{', $offset + 1);
        }

        return null;
    }

    /** True when the string decodes to a chart spec (a "type" plus series keys). */
    private static function looksLikeChart(string $json): bool
    {
        if (! str_starts_with(ltrim($json), '{')) {
            return false;
        }
        $d = json_decode($json, true);

        return is_array($d)
            && isset($d['type'])
            // Either a server-computed spec ("x"/"agg") or baked values.
            && (isset($d['x']) || isset($d['agg'])
                || isset($d['labels']) || isset($d['data']) || isset($d['datasets']));
    }

    /** Index just past the brace that closes the one at $start, or null. */
    private static function matchBrace(string $s, int $start): ?int
    {
        $depth = 0;
        $len = strlen($s);
        for ($i = $start; $i < $len; $i++) {
            $c = $s[$i];
            if ($c === '{') {
                $depth++;
            } elseif ($c === '}') {
                $depth--;
                if ($depth === 0) {
                    return $i + 1;
                }
            }
        }

        return null;
    }

    /** Drop stray fences/backticks left behind and collapse blank lines. */
    private static function tidy(string $text): string
    {
        $text = preg_replace('/```[ \t]*(?:chart|json)?[ \t]*/i', '', $text);
        $text = str_replace('```', '', $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text);

        return trim($text);
    }
}
