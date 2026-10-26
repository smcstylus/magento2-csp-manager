<?php
/**
 * SMCstylus_CspManager – Inline script nonce.
 *
 * Gives every inline script of a page the request's CSP nonce, so a policy
 * without 'unsafe-inline' - Magento's checkout since 2.4.6-p4 (PCI DSS 4.0)
 * - runs the theme's and the modules' inline scripts instead of blocking
 * them. A nonce already in the page is replaced: a page served from the full
 * page cache carries the nonce of the request that built it, and the header
 * now carries a new one.
 *
 * Scripts with a src are left alone (their host is what the policy checks),
 * and so are the data blocks a browser never runs: x-magento-init,
 * x-magento-template, JSON and the like.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Model;

class InlineScriptNonce
{
    /** Script types a browser executes; no type at all means JavaScript too. */
    private const EXECUTABLE_TYPES = ['', 'text/javascript', 'application/javascript', 'module'];

    /**
     * @param string $html
     * @param string $nonce the value for the nonce attribute (base64, as Magento renders it)
     * @return string
     */
    public function apply(string $html, string $nonce): string
    {
        if ($nonce === '' || stripos($html, '<script') === false) {
            return $html;
        }

        $attribute = ' nonce="' . htmlspecialchars($nonce, ENT_QUOTES) . '"';

        $result = preg_replace_callback(
            '#<script\b([^>]*)>#i',
            function (array $match) use ($attribute): string {
                $attributes = $match[1];
                if (!$this->isInline($attributes)) {
                    return $match[0];
                }

                $withoutNonce = preg_replace('#\snonce\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $attributes);

                return '<script' . $attribute . $withoutNonce . '>';
            },
            $html
        );

        // A backtracking limit hit returns null: leave the page as it was rather than empty it.
        return $result ?? $html;
    }

    /**
     * Whether a script tag with these attributes runs code written in the page.
     */
    private function isInline(string $attributes): bool
    {
        if (preg_match('#\ssrc\s*=#i', $attributes)) {
            return false;
        }

        $type = '';
        if (preg_match('#\stype\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))#i', $attributes, $match)) {
            // Magento's escaper writes the slash as &#x2F;: text&#x2F;javascript.
            $type = strtolower(trim(html_entity_decode($match[1] . ($match[2] ?? '') . ($match[3] ?? ''), ENT_QUOTES | ENT_HTML5)));
        }

        return in_array($type, self::EXECUTABLE_TYPES, true);
    }
}
