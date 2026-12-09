# Changelog

All notable changes to this module are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [1.3.1] - 2026-12-09

### Changed

- Author identity and contact details (name Mihai-Călin SIMION, smcstylus@gmail.com, www.smcstylus.com); single author.

## [1.3.0] - 2026-11-14

### Added

- Admin: a tab bar at the top of every page of the module, with the same entries as its menu and in the same order (also on its Settings page in Stores > Configuration). The current page is marked, and an admin only sees the tabs of the pages their role may open.
- Requires SMCstylus_MainCore 1.30.5 or later (the tab bar, with the page buttons on the same row).

### Changed

- Admin menu: "Configuration" is now "Settings", like in the other SMCstylus modules.

## [1.2.0] - 2026-10-28

### Added

- Inline Scripts (SMCstylus Tools > CSP Manager > Inline Scripts): on storefront pages whose
  script-src has no 'unsafe-inline' - Magento's checkout, since 2.4.6-p4 (PCI DSS 4.0) - the
  inline scripts without a nonce are listed with their code and page; approved ones are allowed
  by the SHA-256 hash of their code. The theme's and other modules' scripts run, and code
  injected into a page, which has another hash, stays blocked. Works with the full page cache;
  pages that allow 'unsafe-inline' are left as they are. A few new scripts are recorded per
  minute at most; those still waiting after the report retention period are deleted daily.
- Help: inline scripts on strict pages, and the empty checkout error page.

### Changed

- The setting "Add the Nonce to Inline Scripts" becomes "Inline Scripts", with three choices:
  Approved Scripts, by Hash (the default, recommended); Every Inline Script, with a Nonce
  (1.1.0's behaviour: no list to keep, but a script injected into the page runs too); Off.

## [1.1.0] - 2026-10-28

### Added

- Inline script nonce (Stores > Configuration > CSP Manager > General, on by default): every
  inline script of a storefront page gets the request's CSP nonce right before Magento writes
  the header, so a policy without 'unsafe-inline' - the checkout's, since Magento 2.4.6-p4 -
  runs the theme's and the modules' inline scripts instead of blocking them. A nonce already in
  the page is replaced, so pages served from the full page cache match the header too. Scripts
  with a src and data blocks (x-magento-init, templates, JSON) are left alone.
- Leave out hosts already covered (on by default): a source that another source of the same
  directive already allows - `www.paypal.com` next to `*.paypal.com`, `https://*.x.com` next to
  `*.x.com` - is dropped from the final policy. The policy allows the same, the header gets
  shorter: Apache answers with an empty 500 when a header line from PHP-FPM passes about 8 KB,
  and the checkout, which carries the most hosts, is the first page to hit it. On a real store
  the checkout header went from 7.9 KB to 5.3 KB.

## [1.0.1] - 2026-10-26

### Changed

- Stores > Configuration: the section label no longer repeats "SMCstylus" (the SMCstylus tab already says it).

## [1.0.0] - 2026-10-20

### Added

- First public release, under the MIT licence.
- Services added to Magento's Content Security Policy from the admin, through a policy
  collector next to Magento's own: a library of about 80 known services (tags and analytics,
  cookie consent, advertising pixels, ad fraud protection, reviews, chat, payments, Romanian
  couriers, maps and fonts, CDNs, captcha, email marketing, search), each with the hosts and
  directives its vendor documents and a link to that documentation.
- Every service can be enabled, edited (one host per line, followed by its directives),
  limited to some store views and to the storefront, the admin or both. Custom services for
  anything the library lacks.
- Library updates on every `setup:upgrade`: new services appear disabled, unedited ones take
  the new hosts, edited ones keep theirs and show "update available" with the library's list.
- Hosts are only added to directives the policy already has, so the module cannot make the
  policy stricter than Magento's.
- Blocked by CSP: browsers report what the storefront policy blocks (only when no report URI
  is configured in Magento), to a path on the host the page came from, so no cross-origin
  request is needed. A Reporting API batch of any size becomes one row per directive, host and
  store view with a count; query strings cut, inline code, eval and extensions ignored, a
  per-minute cap and a retention period cleaned by cron. Allow adds the selected hosts to the
  service "Allowed from reports".
- `bin/magento smc:csp:import <Module> [--dry-run]`: moves the hosts a shop added to some
  module's `csp_whitelist.xml` into services.
- About page with the status on the store, Help page, texts in English, Romanian, French,
  German and Italian.
