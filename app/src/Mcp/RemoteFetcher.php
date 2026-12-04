<?php

namespace App\Mcp;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Lädt Webseiten und Bilder von fremden Servern (für den MCP-Import).
 *
 * Nur http(s) und nur öffentliche Adressen (keine internen IPs, auch nicht über Weiterleitungen),
 * mit Zeit- und Größenlimit.
 */
class RemoteFetcher
{
    private const USER_AGENT = 'Mozilla/5.0 (compatible; CreativeLighthouseImport/1.0)';
    private const MAX_REDIRECTS = 5;

    /**
     * @return array{body: string, type: string, url: string}
     */
    public static function fetch(string $url, int $maxBytes): array
    {
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            self::assertPublicUrl($url);

            $context = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'header' => 'User-Agent: ' . self::USER_AGENT . "\r\nAccept: */*\r\nAccept-Language: de,en;q=0.8\r\n",
                    'timeout' => 20,
                    'follow_location' => 0,
                    'ignore_errors' => true,
                ],
            ]);
            $handle = @fopen($url, 'rb', false, $context);
            if (!$handle) {
                throw new McpToolException('Konnte ' . $url . ' nicht laden (Server nicht erreichbar).');
            }
            $headers = stream_get_meta_data($handle)['wrapper_data'] ?? [];
            $body = (string) stream_get_contents($handle, $maxBytes + 1);
            fclose($handle);

            $status = 0;
            $location = null;
            $type = '';
            foreach ((array) $headers as $line) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', (string) $line, $m)) {
                    $status = (int) $m[1];
                } elseif (stripos((string) $line, 'Location:') === 0) {
                    $location = trim(substr((string) $line, 9));
                } elseif (stripos((string) $line, 'Content-Type:') === 0) {
                    $type = strtolower(trim(substr((string) $line, 13)));
                }
            }

            if ($status >= 300 && $status < 400 && $location) {
                $url = self::absolute($location, $url);
                continue;
            }
            if ($status >= 400 || $status === 0) {
                throw new McpToolException('Konnte ' . $url . ' nicht laden (HTTP ' . $status . ').');
            }
            if (strlen($body) > $maxBytes) {
                throw new McpToolException('Datei ist zu groß (mehr als ' . round($maxBytes / 1048576) . ' MB): ' . $url);
            }
            return ['body' => $body, 'type' => $type, 'url' => $url];
        }
        throw new McpToolException('Zu viele Weiterleitungen: ' . $url);
    }

    public static function assertPublicUrl(string $url): void
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new McpToolException('Nur http(s)-Adressen sind erlaubt: ' . $url);
        }
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if (!$ips) {
            throw new McpToolException('Unbekannter Host: ' . $host);
        }
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new McpToolException('Interne Adressen sind nicht erlaubt: ' . $host);
            }
        }
    }

    /** Relative Adresse (src, href) gegen die Seitenadresse auflösen */
    public static function absolute(string $ref, string $base): string
    {
        $ref = trim(html_entity_decode($ref, ENT_QUOTES | ENT_HTML5));
        if ($ref === '' || preg_match('#^[a-z][a-z0-9+.-]*:#i', $ref)) {
            return $ref;
        }
        $b = parse_url($base);
        $origin = ($b['scheme'] ?? 'https') . '://' . ($b['host'] ?? '') . (isset($b['port']) ? ':' . $b['port'] : '');
        if (str_starts_with($ref, '//')) {
            return ($b['scheme'] ?? 'https') . ':' . $ref;
        }
        if (str_starts_with($ref, '#')) {
            return $base;
        }
        if (str_starts_with($ref, '?')) {
            return $origin . ($b['path'] ?? '/') . $ref;
        }
        $path = str_starts_with($ref, '/') ? $ref : preg_replace('#/[^/]*$#', '/', $b['path'] ?? '/') . $ref;

        // ./ und ../ auflösen
        $query = '';
        if (($q = strpos($path, '?')) !== false) {
            $query = substr($path, $q);
            $path = substr($path, 0, $q);
        }
        $out = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                array_pop($out);
            } elseif ($segment !== '.') {
                $out[] = $segment;
            }
        }
        return $origin . '/' . ltrim(implode('/', $out), '/') . $query;
    }

    /**
     * Webseite lesen: Titel, Meta-/Open-Graph-Daten, strukturierte Daten (JSON-LD),
     * Fließtext, Bilder und Links derselben Website.
     */
    public static function readPage(string $url, int $maxChars = 20000): array
    {
        $res = self::fetch($url, 6 * 1048576);
        $html = $res['body'];
        $url = $res['url'];
        if ($res['type'] && !str_contains($res['type'], 'html') && !str_contains($res['type'], 'xml')) {
            throw new McpToolException('Keine HTML-Seite (' . $res['type'] . '): ' . $url);
        }

        // Zeichensatz auf UTF-8 bringen
        $charset = preg_match('/charset=([\w-]+)/i', $res['type'], $m) ? $m[1]
            : (preg_match('/<meta[^>]+charset=["\']?([\w-]+)/i', $html, $m) ? $m[1] : 'UTF-8');
        if (strtoupper($charset) !== 'UTF-8') {
            $html = (string) @mb_convert_encoding($html, 'UTF-8', $charset);
        }

        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $xp = new DOMXPath($dom);

        $meta = [];
        foreach ($xp->query('//meta[@content]') ?: [] as $el) {
            /** @var DOMElement $el */
            $key = $el->getAttribute('property') ?: $el->getAttribute('name');
            if ($key && preg_match('/^(description|author|keywords|og:|twitter:|article:|event:)/i', $key)) {
                $meta[$key] = trim($el->getAttribute('content'));
            }
        }

        $jsonLd = [];
        foreach ($xp->query('//script[@type="application/ld+json"]') ?: [] as $el) {
            $data = json_decode(trim($el->textContent), true);
            if ($data !== null) {
                $jsonLd[] = $data;
            }
        }

        $images = [];
        $addImage = function (string $src, string $alt = '') use (&$images, $url) {
            $src = self::absolute($src, $url);
            if (!preg_match('#^https?://#', $src) || preg_match('/\.svg(\?|$)/i', $src) || isset($images[$src])) {
                return;
            }
            $images[$src] = array_filter(['url' => $src, 'alt' => trim($alt)]);
        };
        foreach (['og:image', 'og:image:url', 'twitter:image'] as $key) {
            if (!empty($meta[$key])) {
                $addImage($meta[$key], 'Vorschaubild der Seite (' . $key . ')');
            }
        }
        foreach ($xp->query('//img | //source[@srcset]') ?: [] as $el) {
            /** @var DOMElement $el */
            // Größte Variante aus srcset bevorzugen, sonst src bzw. Lazy-Load-Attribute
            $best = '';
            $srcset = $el->getAttribute('srcset') ?: $el->getAttribute('data-srcset');
            if ($srcset) {
                $max = -1;
                foreach (explode(',', $srcset) as $candidate) {
                    $bits = preg_split('/\s+/', trim($candidate));
                    $w = isset($bits[1]) ? (int) $bits[1] : 0;
                    if ($bits[0] && $w >= $max) {
                        $max = $w;
                        $best = $bits[0];
                    }
                }
            }
            $src = $best ?: ($el->getAttribute('data-src') ?: $el->getAttribute('data-lazy-src') ?: $el->getAttribute('src'));
            if ($src && !str_starts_with($src, 'data:')) {
                $alt = $el->getAttribute('alt');
                if (!$alt && $el->parentNode instanceof DOMElement) {
                    $img = $el->parentNode->getElementsByTagName('img')->item(0);
                    $alt = $img ? $img->getAttribute('alt') : '';
                }
                $addImage($src, $alt);
            }
        }
        foreach ($xp->query('//*[contains(@style, "url(")]') ?: [] as $el) {
            /** @var DOMElement $el */
            if (preg_match_all('/url\(\s*[\'"]?([^\'")]+)/i', $el->getAttribute('style'), $m)) {
                foreach ($m[1] as $src) {
                    $addImage($src, 'Hintergrundbild');
                }
            }
        }

        $host = parse_url($url, PHP_URL_HOST);
        $links = [];
        foreach ($xp->query('//a[@href]') ?: [] as $el) {
            /** @var DOMElement $el */
            $href = self::absolute($el->getAttribute('href'), $url);
            $text = trim(preg_replace('/\s+/', ' ', $el->textContent) ?? '');
            if (!preg_match('#^https?://#', $href) || isset($links[$href]) || $href === $url) {
                continue;
            }
            $links[$href] = ['url' => $href, 'text' => mb_substr($text, 0, 120), 'external' => parse_url($href, PHP_URL_HOST) !== $host];
            if (count($links) >= 200) {
                break;
            }
        }

        // Fließtext: Navigation, Fuß, Skripte usw. weglassen, bevorzugt <main>/<article>
        foreach ($xp->query('//script | //style | //noscript | //svg | //nav | //footer | //header | //form | //iframe | //template') ?: [] as $el) {
            $el->parentNode?->removeChild($el);
        }
        $root = $xp->query('//main')->item(0) ?? $xp->query('//article')->item(0) ?? $dom->getElementsByTagName('body')->item(0);
        $text = $root ? self::textOf($root) : '';
        $truncated = mb_strlen($text) > $maxChars;

        $videos = [];
        if (preg_match_all('#https?://(?:www\.)?(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/|(?:player\.)?vimeo\.com/(?:video/)?)[\w-]+#i', $html, $m)) {
            $videos = array_values(array_unique($m[0]));
        }

        return array_filter([
            'url' => $url,
            'title' => trim($xp->query('//title')->item(0)?->textContent ?? ''),
            'meta' => $meta,
            'structured_data' => $jsonLd,
            'text' => $truncated ? mb_substr($text, 0, $maxChars) . ' …' : $text,
            'text_truncated' => $truncated,
            'images' => array_slice(array_values($images), 0, 80),
            'videos' => $videos,
            'links' => array_values($links),
        ], fn($v) => $v !== [] && $v !== '' && $v !== false);
    }

    /** Text mit Absätzen und Überschriften-Markierung (## ) – reicht, um Inhalte sinnvoll zu übernehmen */
    private static function textOf(\DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                $inner = self::textOf($child);
                if (preg_match('/^h[1-6]$/', $tag)) {
                    $out .= "\n\n" . str_repeat('#', (int) $tag[1]) . ' ' . trim($inner) . "\n";
                } elseif (in_array($tag, ['p', 'div', 'section', 'article', 'ul', 'ol', 'table', 'tr', 'blockquote', 'figure', 'dl'], true)) {
                    $out .= "\n" . $inner . "\n";
                } elseif ($tag === 'li') {
                    $out .= "\n- " . trim($inner);
                } elseif ($tag === 'br') {
                    $out .= "\n";
                } else {
                    $out .= $inner;
                }
            } elseif ($child->nodeType === XML_TEXT_NODE) {
                $out .= preg_replace('/\s+/', ' ', $child->textContent);
            }
        }
        return trim(preg_replace("/[ \t]*\n[ \t]*/", "\n", preg_replace("/\n{3,}/", "\n\n", $out) ?? '') ?? '');
    }
}
