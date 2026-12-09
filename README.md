<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="media/readme/logo-light.svg">
  <img src="media/readme/logo.svg" alt="SMCstylus" width="72">
</picture>

# CSP Manager

**The third-party services your store uses, allowed in Magento's Content Security Policy from the admin — and a list of what the policy blocks.**

[![Magento](https://img.shields.io/badge/Magento-2.4.6%20–%202.4.6--p15-EE672F?logo=magento&logoColor=white)](#requirements)
[![PHP](https://img.shields.io/badge/PHP-8.1%20–%208.5-777BB4?logo=php&logoColor=white)](#requirements)
[![License: MIT](https://img.shields.io/badge/License-MIT-2ea44f)](LICENSE)
![Languages](https://img.shields.io/badge/i18n-en%20·%20ro%20·%20fr%20·%20de%20·%20it-0a7bbb)

[Why](#why) · [What it does](#what-it-does) · [Requirements](#requirements) · [Install](#install) · [Documentation](https://github.com/smcstylus/magento2-csp-manager#readme)

<br>

<a href="media/readme/services-grid.png"><img src="media/readme/services-grid.png" alt="The CSP Services grid in the Magento admin: library services with status, category, hosts, store views, source and edit state" width="900"></a>

<sub>The services library: tick a service to allow its hosts in the Content Security Policy.</sub>

</div>

---

## Why

When Magento's policy blocks instead of only reporting, every host a tag manager, a pixel, a
cookie banner or a chat widget loads from has to be allowed. Shops usually add those hosts to
some module's `csp_whitelist.xml`, where the next update of that module removes them — and a
blocked script fails silently: the cookie banner never shows, conversions are not counted, and
only the browser console tells.

## What it does

<table>
<tr>
<td width="33%" valign="top">

### 📚 A library of services
About 80 known services — Google, Meta, TikTok, Microsoft, cookie consent platforms, reviews,
chat, payments, Romanian couriers, maps, fonts, CDNs, captcha, email marketing, search — with
the hosts and directives their vendors document.

</td>
<td width="33%" valign="top">

### ✏️ Tick and edit
Enable a service, change its hosts, limit it to some store views or to the admin. Custom
services for the rest. Library updates never overwrite your edits.

</td>
<td width="33%" valign="top">

### 🚨 Blocked by CSP
Browsers report what the policy blocks; the list shows each host with a count and the page,
and **Allow** adds it in one click.

</td>
</tr>
<tr>
<td valign="top">

### 🛡️ Never stricter
Hosts are only added to directives the policy already has: the module cannot block anything
Magento allows.

</td>
<td valign="top">

### 📥 Import
`bin/magento smc:csp:import <Module>` moves the hosts you added to another module's
`csp_whitelist.xml` into services.

</td>
<td valign="top">

### 🔒 Privacy
Reports keep host, directive and page without query strings; inline code, eval and browser
extensions are ignored; a per-minute cap and a retention period keep the table small.

</td>
</tr>
<tr>
<td valign="top">

### 🔑 Approved inline scripts
On a strict page — Magento's checkout has no `'unsafe-inline'` — the theme's inline scripts
are listed for approval and allowed by the hash of their code; injected code stays blocked.
A nonce mode is there for scripts that change on every request.

</td>
<td valign="top">

### 📏 Short headers
Hosts a wildcard of the same directive already allows (`www.paypal.com` next to
`*.paypal.com`) are left out. Same policy, shorter header: Apache fails with an empty page
past about 8 KB, and the checkout carries the longest one.

</td>
<td valign="top">

</td>
</tr>
</table>

**Edit a service**

<a href="media/readme/service-edit.png"><img src="media/readme/service-edit.png" alt="The service edit form: status, allowed hosts with their directives, and where the service applies" width="900"></a>

<sub>One host per line followed by the directives it is allowed in; store views and areas limit where it applies.</sub>

**Blocked by CSP**

<a href="media/readme/blocked-by-csp.png"><img src="media/readme/blocked-by-csp.png" alt="The Blocked by CSP list: host, directive, number of reports, last blocked URL and page" width="900"></a>

<sub>What browsers reported as blocked: each host with its count and page, ready to allow (demo data).</sub>

## Requirements

- Magento Open Source / Adobe Commerce 2.4.6 or later, with `Magento_Csp`
- PHP 8.1 – 8.5
- [SMCstylus_MainCore](https://github.com/smcstylus/magento2-main-core) 1.30.5 or later

## Install

```bash
composer require smcstylus/module-csp-manager
bin/magento module:enable SMCstylus_CspManager
bin/magento setup:upgrade
bin/magento setup:di:compile   # production mode
bin/magento cache:flush
```

**Update:** `composer update smcstylus/module-csp-manager`, then `bin/magento setup:upgrade`, `setup:di:compile` (production mode) and `cache:flush`.

Then **SMCstylus Tools → CSP Manager → Services**: tick the services you use. If your own hosts
live in another module's whitelist, import them first:

```bash
bin/magento smc:csp:import Vendor_Module --dry-run
bin/magento smc:csp:import Vendor_Module
```

Whether the policy blocks or only reports stays Magento's setting (**Stores → Configuration →
Security → Content Security Policy**). Flush the page cache after changing services: cached
pages carry the old policy header.

## Links

- Repository: <https://github.com/smcstylus/magento2-csp-manager>
- Changelog: [CHANGELOG.md](CHANGELOG.md)
- Issues: <https://github.com/smcstylus/magento2-csp-manager/issues>
- Packagist: <https://packagist.org/packages/smcstylus/module-csp-manager>

## License

MIT. See [LICENSE](LICENSE).

Vendor names belong to their owners; the library only lists the hosts their documentation names.

© Mihai-Călin SIMION · smcstylus@gmail.com · [www.smcstylus.com](https://www.smcstylus.com) · [github.com/smcstylus](https://github.com/smcstylus)
