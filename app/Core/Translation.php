<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Optional Google Cloud Translation Basic provider.
 * Only texts from the server-rendered public page are eligible. The browser
 * never supplies arbitrary text, the API key, the endpoint or the target language.
 */
final class Translation
{
    private const ROOT = __DIR__ . '/../../';

    public static function enabled(): bool
    {
        return trim((string) getenv('PM_GOOGLE_TRANSLATE_API_KEY')) !== ''
            && class_exists(\DOMDocument::class) && function_exists('curl_init');
    }

    public static function requested(): bool
    {
        return ($_GET['pm_translation'] ?? null) === '1';
    }

    private static function normalized(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    private static function allowed(\DOMElement $element): bool
    {
        for ($node = $element; $node instanceof \DOMElement; $node = $node->parentNode) {
            if (in_array(strtolower($node->tagName), ['script','style','noscript','template','textarea'], true)
                || $node->getAttribute('translate') === 'no' || $node->hasAttribute('data-no-translate')
                || in_array($node->getAttribute('id'), ['typing-text','mobile-menu-btn'], true)
                || preg_match('/(?:^|\s)(?:counter|swiper-notification|swiper-pagination)(?:\s|$)/', $node->getAttribute('class'))) {
                return false;
            }
        }
        return true;
    }

    private static function sources(string $html): array
    {
        $doc = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        try {
            // Parse a copy, never serialize or replace the original page markup.
            $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $xpath = new \DOMXPath($doc);
        $out = [];
        $add = static function (string $text) use (&$out): void {
            $text = self::normalized($text);
            if (strlen($text) <= 4000 && preg_match('/\p{L}/u', $text)
                && !preg_match('~^(?:https?://|www\.|[^\s@]+@[^\s@]+\.[^\s@]+$)~i', $text)) {
                $out[$text] = true;
            }
        };
        foreach ($xpath->query('//text()') ?: [] as $node) {
            if ($node->parentNode instanceof \DOMElement && self::allowed($node->parentNode)) {
                $add((string) $node->nodeValue);
            }
        }
        foreach ($xpath->query('//*[@title or @aria-label or @placeholder or @alt or @data-title or @data-type or @data-desc] | //meta[@name="description" or @property="og:title" or @property="og:description"]') ?: [] as $node) {
            if (!$node instanceof \DOMElement || !self::allowed($node)) continue;
            $attributes = $node->tagName === 'meta' ? ['content'] : ['title','aria-label','placeholder','alt','data-title','data-type','data-desc'];
            foreach ($attributes as $attribute) {
                if ($attribute === 'data-title' && preg_match('/(?:^|\s)portfolio-item(?:\s|$)/', $node->getAttribute('class'))) continue;
                if ($node->hasAttribute($attribute)) $add($node->getAttribute($attribute));
            }
        }
        return array_keys($out);
    }

    private static function request(array $strings): array
    {
        if (!$strings) return [];
        $curl = curl_init('https://translation.googleapis.com/language/translate/v2');
        if ($curl === false) return [];
        $payload = json_encode(['q' => array_values($strings), 'source' => 'pt', 'target' => 'en', 'format' => 'text'], JSON_UNESCAPED_UNICODE);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Goog-Api-Key: ' . trim((string) getenv('PM_GOOGLE_TRANSLATE_API_KEY'))],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $raw = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
        if ($status !== 200 || !is_string($raw)) return [];
        $entries = json_decode($raw, true)['data']['translations'] ?? [];
        if (!is_array($entries) || count($entries) !== count($strings)) return [];
        $result = [];
        foreach (array_values($strings) as $i => $source) {
            $value = $entries[$i]['translatedText'] ?? null;
            if (is_string($value) && trim($value) !== '') {
                $result[$source] = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }
        return $result;
    }

    public static function forPage(string $html): array
    {
        if (!self::enabled()) return [];
        $dictionary = json_decode((string) file_get_contents(self::ROOT . 'public/assets/i18n/en.json'), true);
        if (!is_array($dictionary)) return [];
        $sources = array_values(array_filter(self::sources($html), static fn($s) => !array_key_exists($s, $dictionary)));
        if (!$sources) return [];

        // Persistent cache and one global lock avoid concurrent duplicate usage.
        $path = self::ROOT . 'storage/data/translation-cache-en.json';
        $lock = @fopen($path . '.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            if (is_resource($lock)) fclose($lock);
            return [];
        }
        try {
            $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : [];
            if (!is_array($data)) $data = [];
            $cache = is_array($data['translations'] ?? null) ? $data['translations'] : [];
            $retryAfter = (int) ($data['retry_after'] ?? 0);
            $missing = array_values(array_filter($sources, static fn($s) => !array_key_exists($s, $cache)));
            $batch = [];
            $bytes = 0;
            foreach ($missing as $text) {
                if (count($batch) >= 100 || count($cache) + count($batch) >= 5000 || $bytes + strlen($text) > 20000) break;
                $batch[] = $text;
                $bytes += strlen($text);
            }
            if ($batch && time() >= $retryAfter) {
                $translated = self::request($batch);
                if ($translated) $cache = array_replace($cache, $translated);
                else $retryAfter = time() + 120;
                $newData = json_encode(['translations' => $cache, 'retry_after' => $retryAfter], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
                if (is_string($newData)) {
                    $temporary = $path . '.tmp';
                    if (@file_put_contents($temporary, $newData) !== false) @rename($temporary, $path);
                }
            }
            return array_intersect_key($cache, array_fill_keys($sources, true));
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
