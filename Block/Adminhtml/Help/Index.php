<?php
/**
 * SMCstylus_CspManager – Help page block.
 *
 * The manual. Content only: the shared template in SMCstylus_MainCore turns
 * these sections into the page.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-csp-manager
 */

declare(strict_types=1);

namespace SMCstylus\CspManager\Block\Adminhtml\Help;

use SMCstylus\MainCore\Block\Adminhtml\AbstractHelp;

class Index extends AbstractHelp
{
    /**
     * @inheritdoc
     */
    public function getModuleSystemName(): string
    {
        return 'SMCstylus_CspManager';
    }

    /**
     * @inheritdoc
     */
    public function getIconClass(): string
    {
        return 'ri-shield-keyhole-line';
    }

    /**
     * @inheritdoc
     */
    public function getConfigUrl(): ?string
    {
        return $this->getUrl('adminhtml/system_config/edit', ['section' => 'smc_csp_manager']);
    }

    /**
     * @inheritdoc
     */
    public function getAboutUrl(): ?string
    {
        return $this->getUrl('smccspmanager/about/index');
    }

    /**
     * @inheritdoc
     */
    public function getDocSections(): array
    {
        return [
            [
                'id' => 'why',
                'title' => (string)__('What CSP is and why scripts go missing'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Magento sends a Content Security Policy header with every page: for each kind of resource (scripts, styles, images, connections, frames, fonts...) it lists the hosts the browser may load from. Anything else the browser refuses. When the policy blocks instead of only reporting, a tag manager can load a cookie banner, an ad pixel or a chat widget that never runs, with nothing on the page to show it, only an error in the browser console.')],
                    ['type' => 'p', 'text' => (string)__('Modules declare the hosts they need in etc/csp_whitelist.xml. Hosts a shop adds itself often end up in some other module\'s file, where that module\'s next update removes them. CSP Manager keeps them in the database instead, as services you tick and edit in the admin.')],
                ],
            ],
            [
                'id' => 'services',
                'title' => (string)__('Services'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('SMCstylus Tools > CSP Manager > Services lists the library: tags and analytics, cookie consent, advertising pixels, reviews, chat, payments, Romanian couriers, maps and fonts, CDNs, captcha, email marketing, search. Each service holds the hosts its vendor documents, each with the directives it is needed in, and a link to the vendor\'s page.')],
                    ['type' => 'ul', 'items' => [
                        (string)__('Enable or disable services from the grid, one by one or in bulk.'),
                        (string)__('Edit a service to change its hosts: one line per host, followed by the directives it is allowed in, e.g. "*.example.com script-src img-src connect-src".'),
                        (string)__('Limit a service to some store views (a Romanian payment processor on the Romanian store only), and choose the storefront, the admin or both.'),
                        (string)__('Add Custom Service for anything the library does not have, such as your own tracking subdomain.'),
                    ]],
                    ['type' => 'note', 'text' => (string)__('Hosts are only ever added to directives the policy already has. A directive Magento does not set restricts nothing, and adding one with these hosts alone would block everything else; so the module can never make the policy stricter.')],
                ],
            ],
            [
                'id' => 'library',
                'title' => (string)__('Library updates'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('The library ships with the module and is read again on every setup:upgrade. New services appear disabled. A service you never edited takes the library\'s new hosts by itself. A service you edited keeps your hosts and shows "Library Update: Available"; its edit page lists the library\'s hosts, and "Apply the Library Update" takes them. "Restore the Library Hosts" undoes your edits at any time.')],
                ],
            ],
            [
                'id' => 'reports',
                'title' => (string)__('Blocked by CSP'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('When collecting is on, the storefront policy asks browsers to report what it blocks to this store (smccspmanager/report/index). Each report becomes one row per directive, blocked host and store view, with a count and the last page it happened on. Select rows and choose Allow to add the hosts, each in its directive, to the custom service "Allowed from reports".')],
                    ['type' => 'ul', 'items' => [
                        (string)__('Inline code, eval and browser extensions are not recorded: they are not hosts to allow.'),
                        (string)__('Query strings are cut from every URL, so no visitor data is stored.'),
                        (string)__('Bodies over 1 MB are ignored; reports repeated in one batch become one row with their count, and only so many rows are recorded per minute (setting).'),
                        (string)__('A daily cron job deletes rows not seen within the retention period.'),
                        (string)__('A report URI set in Magento\'s own CSP settings wins; the module then adds none.'),
                    ]],
                    ['type' => 'warn', 'text' => (string)__('Allow only hosts you recognise. A blocked host can also be a script injected into the store, which is exactly what the policy is for.')],
                ],
            ],
            [
                'id' => 'inline',
                'title' => (string)__('Inline scripts on strict pages'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Magento\'s checkout has no \'unsafe-inline\' in script-src since 2.4.6-p4 (PCI DSS 4.0), so the browser runs only the inline scripts the header names. Scripts written by Magento carry a nonce; the theme\'s and other modules\' scripts do not, and are blocked. With the setting Inline Scripts on "Approved Scripts, by Hash" (the default), such a page lists its unknown inline scripts under SMCstylus Tools > CSP Manager > Inline Scripts, with their code and the page they came from. Approve the ones you recognise: the header then names the hash of their code on every page that contains them.')],
                    ['type' => 'ul', 'items' => [
                        (string)__('The hash covers the exact code: change one character in the template and the script is listed again, waiting.'),
                        (string)__('Pages that allow \'unsafe-inline\' are not touched; hashes there would turn \'unsafe-inline\' off in the browser.'),
                        (string)__('Scripts still waiting after the retention period are deleted by the daily cron job; approved ones stay.'),
                        (string)__('"Every Inline Script, with a Nonce" needs no list: every inline script of the page runs. It also runs a script injected into the page, so keep it for scripts whose code changes on every request.'),
                    ]],
                    ['type' => 'warn', 'text' => (string)__('Approve only code you recognise from your theme and modules. A script you do not know may have been injected into the store; approving it lets it run.')],
                ],
            ],
            [
                'id' => 'import',
                'title' => (string)__('Importing a csp_whitelist.xml'),
                'blocks' => [
                    ['type' => 'code', 'text' => "php bin/magento smc:csp:import Vendor_Module --dry-run\nphp bin/magento smc:csp:import Vendor_Module"],
                    ['type' => 'p', 'text' => (string)__('The import reads the module\'s etc/csp_whitelist.xml, enables every library service whose hosts are all listed there, and puts the remaining hosts into one custom service, "Imported from <module>". The file is not changed; once the import is checked, it can go back to the module\'s original.')],
                ],
            ],
            [
                'id' => 'apply',
                'title' => (string)__('When a change takes effect'),
                'blocks' => [
                    ['type' => 'p', 'text' => (string)__('Saving a service clears the module\'s own cache at once. Pages already in the full page cache (or Varnish) still carry the old policy header, so Magento marks the page cache as invalid: flush it from System > Cache Management.')],
                ],
            ],
            [
                'id' => 'trouble',
                'title' => (string)__('Troubleshooting'),
                'blocks' => [
                    ['type' => 'table', 'head' => [(string)__('Symptom'), (string)__('Cause and fix')], 'rows' => [
                        [(string)__('A host is enabled but still blocked'), (string)__('The page comes from the page cache with the old header: flush it. Otherwise check the directive: a script loaded by another script may also need connect-src or img-src for its requests.')],
                        [(string)__('Nothing appears under Blocked by CSP'), (string)__('Collecting is off, Magento\'s CSP settings already name a report URI, or the browser has nothing to report.')],
                        [(string)__('The checkout shows an empty error page (ERR_INVALID_RESPONSE)'), (string)__('The CSP header passed about 8 KB, which Apache refuses from PHP-FPM. Keep "Leave Out Hosts Already Covered" on and disable the services the store no longer uses.')],
                        [(string)__('Google requests to google.ro, google.fr... are blocked'), (string)__('Google beacons to the country domain of the visitor. Add the domains of the countries you sell to, in img-src and connect-src.')],
                    ]],
                ],
            ],
        ];
    }
}
