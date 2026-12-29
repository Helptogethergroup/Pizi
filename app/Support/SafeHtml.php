<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Cleans blog HTML before it is saved and before it is shown. Any owner can write and publish a blog
 * from the owner app, and the post is shown as HTML on pizi.in, so without this a post could carry a
 * script that runs for every visitor (and for the admin who opens it to edit).
 *
 * Kept: the formatting the editors make (headings, bold, lists, links, quotes, pictures, tables, a
 * YouTube/Vimeo video) and an SEO JSON-LD block. Dropped: scripts, styles, forms, frames from other
 * sites, event handlers (onclick=...), javascript: and other odd links, and CSS that loads anything.
 */
class SafeHtml
{
    /** Removed together with everything inside them. */
    private const DROP = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'form', 'input',
        'button', 'textarea', 'select', 'option', 'optgroup', 'meta', 'link', 'base', 'svg', 'math',
        'template', 'noscript', 'noembed', 'noframes', 'title', 'head', 'canvas', 'dialog', 'portal',
        'audio', 'video', 'source', 'track', 'xmp', 'plaintext', 'listing',
    ];

    /** Kept, with only the attributes listed (plus the common ones in GLOBAL_ATTRS). */
    private const TAGS = [
        'p' => [], 'br' => [], 'hr' => [], 'div' => [], 'span' => [], 'section' => [], 'article' => [],
        'header' => [], 'footer' => [], 'aside' => [], 'main' => [], 'nav' => [],
        'h1' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [], 'strike' => [],
        'del' => [], 'ins' => [], 'mark' => [], 'small' => [], 'sub' => [], 'sup' => [], 'abbr' => [],
        'cite' => [], 'code' => [], 'kbd' => [], 'pre' => [], 'address' => [],
        'blockquote' => ['cite'], 'q' => ['cite'], 'time' => ['datetime'],
        'ul' => [], 'ol' => ['start', 'type', 'reversed'], 'li' => ['value'], 'dl' => [], 'dt' => [], 'dd' => [],
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'figure' => [], 'figcaption' => [], 'picture' => [], 'details' => ['open'], 'summary' => [],
        'table' => [], 'caption' => [], 'thead' => [], 'tbody' => [], 'tfoot' => [], 'tr' => [],
        'th' => ['colspan', 'rowspan', 'scope'], 'td' => ['colspan', 'rowspan'], 'colgroup' => ['span'], 'col' => ['span'],
    ];

    private const GLOBAL_ATTRS = ['class', 'id', 'title', 'dir', 'lang', 'style'];

    private const CSS_PROPS = [
        'text-align', 'color', 'background-color', 'font-weight', 'font-style', 'font-size', 'line-height',
        'text-decoration', 'text-transform', 'vertical-align', 'list-style-type', 'white-space',
        'width', 'max-width', 'min-width', 'height', 'max-height', 'min-height',
        'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
        'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
        'border', 'border-top', 'border-right', 'border-bottom', 'border-left', 'border-color',
        'border-width', 'border-style', 'border-radius', 'border-collapse', 'display', 'float', 'clear',
    ];

    private const VIDEO_HOSTS = ['www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'player.vimeo.com'];

    public static function clean(?string $html): string
    {
        $html = (string) $html;
        if (trim($html) === '') {
            return '';
        }

        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="pizi-safe-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET | LIBXML_COMPACT
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = null;
        foreach ($dom->getElementsByTagName('div') as $div) {
            if ($div->getAttribute('id') === 'pizi-safe-root') {
                $root = $div;
                break;
            }
        }
        if (!$root) {
            return e(strip_tags($html));
        }

        self::cleanChildren($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return $out;
    }

    private static function cleanChildren(DOMNode $parent): void
    {
        // a copy, since the list changes while nodes are removed or unwrapped
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node->nodeType === XML_TEXT_NODE) {
                continue;
            }
            if (!$node instanceof DOMElement) {
                // comments, CDATA, processing instructions
                $parent->removeChild($node);
                continue;
            }

            $tag = strtolower($node->nodeName);

            if ($tag === 'script' && strtolower(trim($node->getAttribute('type'))) === 'application/ld+json') {
                self::keepJsonLd($node);
                continue;
            }
            if ($tag === 'iframe' && self::isVideo($node->getAttribute('src'))) {
                self::keepVideo($node);
                continue;
            }
            if (in_array($tag, self::DROP, true)) {
                $parent->removeChild($node);
                continue;
            }
            if (!array_key_exists($tag, self::TAGS)) {
                // an unknown tag: keep what is inside it, lose the tag
                self::cleanChildren($node);
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);
                continue;
            }

            self::cleanAttributes($node, $tag);
            self::cleanChildren($node);
        }
    }

    private static function cleanAttributes(DOMElement $el, string $tag): void
    {
        $allowed = array_merge(self::GLOBAL_ATTRS, self::TAGS[$tag]);

        foreach (iterator_to_array($el->attributes) as $attr) {
            $name = strtolower($attr->nodeName);
            $value = $attr->nodeValue;

            if (!in_array($name, $allowed, true)) {
                $el->removeAttribute($attr->nodeName);
                continue;
            }

            $keep = match ($name) {
                'href' => self::safeUrl($value, false),
                'src' => self::safeUrl($value, $tag === 'img'),
                'cite' => self::safeUrl($value, false),
                'style' => self::safeStyle($value),
                'id' => preg_match('/^[A-Za-z][A-Za-z0-9_:.-]{0,80}$/', $value) ? $value : null,
                'target' => in_array($value, ['_blank', '_self'], true) ? $value : null,
                'width', 'height', 'colspan', 'rowspan', 'span', 'start', 'value' => preg_match('/^\d{1,4}%?$/', trim($value)) ? trim($value) : null,
                default => $value,
            };

            if ($keep === null || $keep === '') {
                $el->removeAttribute($attr->nodeName);
            } elseif ($keep !== $value) {
                $el->setAttribute($attr->nodeName, $keep);
            }
        }

        if ($tag === 'a') {
            $rel = array_intersect(
                preg_split('/\s+/', strtolower($el->getAttribute('rel')), -1, PREG_SPLIT_NO_EMPTY),
                ['nofollow', 'noopener', 'noreferrer', 'ugc', 'sponsored']
            );
            if ($el->getAttribute('target') === '_blank') {
                $rel = array_merge($rel, ['noopener', 'noreferrer']);
            }
            $rel ? $el->setAttribute('rel', implode(' ', array_unique($rel))) : $el->removeAttribute('rel');
        }
    }

    /** http(s), mailto, tel, a page on this site or an anchor; a picture may also be an inline data image. */
    private static function safeUrl(string $url, bool $imageData): ?string
    {
        $url = trim($url);
        // browsers ignore these characters inside a scheme ("java\tscript:"), so ignore them here too
        $plain = strtolower(preg_replace('/[\x00-\x20\x7F]+/', '', $url));

        if ($imageData && preg_match('#^data:image/(png|jpe?g|gif|webp);base64,[a-z0-9+/=]+$#', $plain)) {
            return $url;
        }
        if (preg_match('#^(https?:|mailto:|tel:)#', $plain)) {
            return $url;
        }
        // no scheme at all: a relative link, /path, ?query or #anchor (a ":" before any / ? # means a scheme)
        if (!preg_match('#^[^/?\#]*:#', $plain)) {
            return str_starts_with($plain, '//') ? 'https:' . $url : $url;
        }

        return null;
    }

    private static function safeStyle(string $style): ?string
    {
        $kept = [];
        foreach (explode(';', $style) as $rule) {
            if (!str_contains($rule, ':')) {
                continue;
            }
            [$prop, $value] = array_map('trim', explode(':', $rule, 2));
            $prop = strtolower($prop);
            if (!in_array($prop, self::CSS_PROPS, true)) {
                continue;
            }
            // plain values only: no url(), expression(), escapes, quotes or comments
            if (!preg_match('/^[a-zA-Z0-9#%.,()\s\/+-]{1,120}$/', $value) || preg_match('/url|expression|image|var\(|attr\(/i', $value)) {
                continue;
            }
            $kept[] = $prop . ': ' . $value;
        }

        return $kept ? implode('; ', $kept) : null;
    }

    private static function isVideo(string $src): bool
    {
        $parts = parse_url(trim($src));

        return ($parts['scheme'] ?? '') === 'https' && in_array(strtolower($parts['host'] ?? ''), self::VIDEO_HOSTS, true);
    }

    private static function keepVideo(DOMElement $el): void
    {
        $src = trim($el->getAttribute('src'));
        $title = $el->getAttribute('title');
        foreach (iterator_to_array($el->attributes) as $attr) {
            $el->removeAttribute($attr->nodeName);
        }
        while ($el->firstChild) {
            $el->removeChild($el->firstChild);
        }
        $el->setAttribute('src', $src);
        $el->setAttribute('class', 'ql-video');
        $el->setAttribute('width', '560');
        $el->setAttribute('height', '315');
        $el->setAttribute('loading', 'lazy');
        $el->setAttribute('allowfullscreen', 'allowfullscreen');
        $el->setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
        $el->setAttribute('sandbox', 'allow-scripts allow-same-origin allow-presentation allow-popups');
        if ($title !== '') {
            $el->setAttribute('title', mb_substr($title, 0, 200));
        }
    }

    /** An SEO JSON-LD block stays only if it is real JSON, written back so it cannot close its own tag. */
    private static function keepJsonLd(DOMElement $el): void
    {
        $data = json_decode($el->textContent, true);
        if (!is_array($data)) {
            $el->parentNode->removeChild($el);

            return;
        }
        $json = json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $clean = $el->ownerDocument->createElement('script');
        $clean->setAttribute('type', 'application/ld+json');
        $clean->appendChild($el->ownerDocument->createTextNode($json));
        $el->parentNode->replaceChild($clean, $el);
    }
}
