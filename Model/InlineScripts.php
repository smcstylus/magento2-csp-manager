<?php
/**
 * SMCstylus_CspManager – Inline scripts of a page.
 *
 * Lists the inline scripts a browser would run, each with the CSP hash of its
 * code. The hash is what the policy allows, so a script is trusted for what it
 * contains, never for where it sits in the page: code injected into a page
 * has another hash and stays blocked. If this parser and the browser ever read
 * a script differently, the hashes differ and the script is blocked - the
 * mistake can only block, never allow.
 *
 * Left out: scripts with a src (their host is what the policy checks), data
 * blocks a browser never runs (x-magento-init, templates, JSON) and scripts
 * that already carry a nonce from the code that wrote them.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Model;

class InlineScripts
{
    /** Script types a browser executes; no type at all means JavaScript too. */
    private const EXECUTABLE_TYPES = ['', 'text/javascript', 'application/javascript', 'module'];

    /**
     * @param string $html
     * @return array<string, string> code by its base64 SHA-256 hash, in page order
     */
    public function find(string $html): array
    {
        // A linear walk from tag to tag: a regular expression over a checkout page, whose
        // configuration block alone is about a megabyte, runs out of backtracking and finds nothing.
        $scripts = [];
        $offset = 0;
        while (($start = stripos($html, '<script', $offset)) !== false) {
            $tagEnd = strpos($html, '>', $start);
            if ($tagEnd === false) {
                break;
            }
            $offset = $tagEnd + 1;
            $name = substr($html, $start + 7, 1);
            if ($name !== '' && !ctype_space($name) && $name !== '>' && $name !== '/') {
                continue; // <scripts>, <script-x>: another element
            }
            $close = stripos($html, '</script', $offset);
            if ($close === false) {
                break;
            }
            $attributes = substr($html, $start + 7, $tagEnd - $start - 7);
            // The browser turns CRLF and CR into LF before it parses - and hashes - the code.
            $code = str_replace(["\r\n", "\r"], "\n", substr($html, $offset, $close - $offset));
            $offset = $close + 8;
            if (trim($code) === '' || !$this->isInline($attributes)) {
                continue;
            }
            $scripts[$this->hash($code)] = $code;
        }

        return $scripts;
    }

    /**
     * The hash a browser computes for this code, base64, as CSP writes it after "sha256-".
     */
    public function hash(string $code): string
    {
        return base64_encode(hash('sha256', $code, true));
    }

    /**
     * Whether a script tag with these attributes runs code written in the page.
     */
    private function isInline(string $attributes): bool
    {
        if (preg_match('#\s(?:src|nonce)\s*=#i', $attributes)) {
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
