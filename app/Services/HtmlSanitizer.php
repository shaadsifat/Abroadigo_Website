<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Allow-list HTML cleaner for rich text (Quill output). Keeps only the tags the
 * editor toolbar can produce: H2, H3, bold, italic, link, lists, quote, image
 * from the media library, and — in articles — tables, callout boxes and YouTube
 * embeds (youtube.com/embed only). Everything else is unwrapped (text kept) or dropped.
 */
final class HtmlSanitizer
{
    private const KEEP = ['p', 'h2', 'h3', 'strong', 'em', 'a', 'ul', 'ol', 'li', 'blockquote', 'br', 'img', 'table', 'thead', 'tbody', 'tr', 'td', 'th', 'iframe'];
    private const CALLOUTS = ['tip', 'note', 'warn'];
    private const RENAME = ['b' => 'strong', 'i' => 'em', 'h1' => 'h2', 'h4' => 'h3', 'h5' => 'h3', 'h6' => 'h3', 'div' => 'p'];
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'template', 'noscript', 'link', 'meta'];

    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '' || $html === '<p><br></p>') {
            return '';
        }
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementById('__root');
        if (!$root) {
            return '';
        }
        self::walk($root, $doc);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }
        // Remove empty paragraphs Quill leaves behind, collapse whitespace between blocks.
        $out = preg_replace('#<p>(\s|&nbsp;|<br>)*</p>#u', '', $out) ?? '';
        return trim($out);
    }

    private static function walk(\DOMNode $node, \DOMDocument $doc): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof \DOMComment || $child instanceof \DOMProcessingInstruction) {
                $node->removeChild($child);
                continue;
            }
            if (!$child instanceof \DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if ($tag === 'iframe' && self::youtube((string) $child->getAttribute('src')) !== null) {
                self::attributes($child, 'iframe');
                continue;
            }
            if (in_array($tag, self::DROP, true) || ($tag === 'span' && str_contains((string) $child->getAttribute('class'), 'ql-ui'))) {
                $node->removeChild($child);
                continue;
            }
            if (isset(self::RENAME[$tag])) {
                $child = self::rename($child, self::RENAME[$tag], $doc);
                $tag = self::RENAME[$tag];
            }
            self::walk($child, $doc);

            if (!in_array($tag, self::KEEP, true)) {
                // Unwrap: keep the text, lose the tag (span, font, u, s, …)
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            self::attributes($child, $tag);
            if ($tag === 'img' && !$child->hasAttribute('src')) {
                $node->removeChild($child);
            } elseif ($tag === 'a' && !$child->hasAttribute('href')) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
            }
        }
    }

    private static function attributes(\DOMElement $el, string $tag): void
    {
        $keep = [];
        if ($tag === 'a') {
            $href = trim((string) $el->getAttribute('href'));
            if (self::safeHref($href)) {
                $keep['href'] = $href;
                if (preg_match('#^https?://#i', $href) && !self::isOwn($href)) {
                    $keep['target'] = '_blank';
                    $keep['rel'] = 'noopener';
                }
            }
        } elseif ($tag === 'iframe') {
            $keep = ['class' => 'ql-video', 'src' => 'https://www.youtube.com/embed/' . self::youtube((string) $el->getAttribute('src')), 'frameborder' => '0', 'allowfullscreen' => 'true'];
        } elseif ($tag === 'p' && preg_match('/ql-callout-(' . implode('|', self::CALLOUTS) . ')/', (string) $el->getAttribute('class'), $cm)) {
            $keep['class'] = 'ql-callout-' . $cm[1];
        } elseif ($tag === 'img') {
            $src = trim((string) $el->getAttribute('src'));
            if (preg_match('#^/media/[0-9]{4}/[0-9]{2}/[a-z0-9_\-]+\.(avif|webp|png|jpg)$#i', $src)) {
                $keep['src'] = $src;
                $keep['alt'] = mb_substr(trim((string) $el->getAttribute('alt')), 0, 160);
                if (ctype_digit((string) $el->getAttribute('data-media-id'))) {
                    $keep['data-media-id'] = $el->getAttribute('data-media-id');
                }
                $keep['loading'] = 'lazy';
                $keep['decoding'] = 'async';
            }
        }
        foreach (iterator_to_array($el->attributes) as $attr) {
            $el->removeAttribute($attr->nodeName);
        }
        foreach ($keep as $k => $v) {
            $el->setAttribute($k, $v);
        }
    }

    /** The video id of a YouTube embed / watch / short link, or null. */
    public static function youtube(string $src): ?string
    {
        return preg_match('#^https://(?:www\.)?(?:youtube(?:-nocookie)?\.com/(?:embed/|watch\?v=)|youtu\.be/)([A-Za-z0-9_-]{6,20})#', $src, $m) ? $m[1] : null;
    }

    /** http(s), site-relative paths and #anchors only. Never tel:, javascript:, data:. */
    public static function safeHref(string $href): bool
    {
        return (bool) preg_match('#^(https?://[^\s"<>]+|/(?!/)[^\s"<>]*|\#[a-z0-9\-_]+|mailto:[^\s"<>@]+@[^\s"<>]+)$#i', $href);
    }

    private static function isOwn(string $href): bool
    {
        $host = parse_url($href, PHP_URL_HOST);
        $own = parse_url((string) setting('general.base_url', config('app.url')), PHP_URL_HOST);
        return $host && $own && strcasecmp($host, $own) === 0;
    }

    private static function rename(\DOMElement $el, string $to, \DOMDocument $doc): \DOMElement
    {
        $new = $doc->createElement($to);
        while ($el->firstChild) {
            $new->appendChild($el->firstChild);
        }
        foreach (iterator_to_array($el->attributes) as $attr) {
            $new->setAttribute($attr->nodeName, $attr->nodeValue);
        }
        $el->parentNode->replaceChild($new, $el);
        return $new;
    }

    public static function words(string $html): int
    {
        $text = trim(html_entity_decode(strip_tags(str_replace(['</p>', '</li>', '</h2>', '</h3>', '<br>'], ' ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        return $text === '' ? 0 : count(preg_split('/\s+/u', $text) ?: []);
    }
}
