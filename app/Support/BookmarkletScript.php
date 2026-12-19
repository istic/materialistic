<?php

namespace App\Support;

/**
 * Builds the "add campaign" bookmarklet: static code plus the JSON-encoded create-page URL.
 * It reads only canonical/og:* metadata from the page the user is on and navigates to our
 * own create page; no external requests, no eval. See .documentation/adding-campaigns.md.
 */
class BookmarkletScript
{
    private const BODY = '(function(){var d=document;'
        ."var m=function(s){var e=d.querySelector(s);return e?(e.getAttribute('content')||''):''};"
        ."var c=d.querySelector('link[rel=\"canonical\"]');"
        .'var u=(c&&c.href)||location.href;'
        ."var n=m('meta[property=\"og:title\"]')||d.title;"
        ."var p=m('meta[property=\"og:image\"]');"
        .'location.href=%s+\'?\'+new URLSearchParams({url:u.slice(0,2048),name:n.slice(0,255),photo:p.slice(0,2048)});'
        .'})();';

    public static function for(string $createUrl): string
    {
        // JSON string literal, safe inside HTML and a JS string. Browsers percent-decode javascript:
        // URLs before running them, so "%" is written as a unicode escape to survive that step.
        $literal = str_replace(
            '%',
            '\\'.'u0025',
            json_encode($createUrl, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR),
        );

        return 'javascript:'.sprintf(self::BODY, $literal);
    }
}
