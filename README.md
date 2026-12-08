# Cachepack

Profile-guided prefetching for uncached page performance on Magento 2 and Mage-OS, storefront and admin: cart, checkout, account, signed-in customers, first visits and the admin panel. Learns what each page type needs and loads it in one trip, instead of hundreds of small cache and database calls. Works with Luma and Hyvä.

**Status: experimental.** Read "Limits" before use. The storefront part is released. The admin part is in development and not in a release yet.

## The problem

A shop is fast when a page comes ready-made from the page cache. It is slow when the server has to
build the page: the cart, the checkout, account pages, every page of a signed-in customer, and the
first visit after the cache was cleaned.

To build one page, Magento asks its cache and its database some hundreds of small questions, one
after the other. Most of them are the same on every request: which settings, which attributes,
which store, which menu.

## What the module does

Cachepack learns, per kind of page, which of those questions always come and always get the same
answer. On the next request it fetches them in one trip instead of hundreds.

The technical name is **profile-guided prefetching**, and its goal is uncached page performance:
the pages no page cache can serve. It is the idea behind profile-guided
optimization in compilers (watch real runs, then optimize for what really happens), applied to data
instead of code. The profile is not written by hand and not built in: the module learns it live
from real traffic, corrects it on every request and drops it when Magento cleans its cache. A wrong
or missing profile costs speed, never correctness: the page fetches what is missing the normal way.

1. **It learns.** After a page was built a few times, the module knows what that page always asks.
2. **It fetches in one go.** The cache entries and settings the page needs are read at the start.
3. **It remembers only what is the same for everyone, and only what Magento reports changes for.**
   A database answer is kept, for at most one hour, only after different visitors got the
   identical answer, and only from tables whose changes Magento signals: products, categories,
   attributes, content and stores. Carts, customers, orders, stock, tax rates, currency rates and
   any extension's own tables are always read fresh.
4. **It forgets when something changes.** A save in the admin, a reindex or a cache refresh sends
   the same signal Magento uses to clean its page cache and to purge Varnish. The module follows
   that signal, and a page that was being built while the signal came writes nothing back.

The module adds no database table and changes no core file. It does nothing until it is switched
on, and if anything goes wrong inside it, the page is built the normal way.

## What it brings

Server time of a page that PHP builds, for a signed-in customer, measured on a shop in production
mode:

| Page | Without | With |
|---|---|---|
| Home | 153 ms | 112 ms |
| Category | 535 ms | 226 ms |
| Product | 252 ms | 175 ms |
| Search | 332 ms | 265 ms |
| Cart | 153 ms | 133 ms |
| Account | 127 ms | 113 ms |

The gain depends on the page, the theme and the extensions. Pages that come from the page cache
are not affected.

## Requirements

- Mage-OS 3.5 to 4.1, or Magento 2.4.9
- PHP 8.3 to 8.5 with the `igbinary` extension, running as PHP-FPM
- The default cache on Redis, with a memory limit and an eviction policy set
- Production mode
- Varnish as the page cache for the full effect

Where a requirement is not met, the module stays passive.

## Install

```
composer require storeframe/module-cachepack
bin/magento setup:upgrade
bin/magento cachepack:status
bin/magento cachepack:on
```

Nothing changes after installation: the module is off until `cachepack:on`. It works from the next
request.

## Commands

| Command | What it does |
|---|---|
| `bin/magento cachepack:status` | says whether the module is on and whether it can work on this shop |
| `bin/magento cachepack:on` | switches it on (creates the switch file `var/cachepack/enabled`) |
| `bin/magento cachepack:off` | switches it off and cleans everything the module remembered |

## Check mode

Before trusting it on a shop, create the file `var/cachepack/verify` next to the switch file. Every
answer is then also read the normal way and compared; a difference is written to
`var/log/cachepack.log` and the real answer is used. Browse as a guest and as a customer, change a
price, a stock value, a content block and a setting in the admin, and read the log.

## Limits

- It is as fresh as the page cache in front of the shop, not fresher.
- An extension that writes straight into Magento's own product, category, attribute or content
  tables, without the cache clean Magento does for such a change, can leave an old answer in place
  for up to one hour. The page cache has the same blind spot.
- The admin, the API, form posts and the command line are never touched.
- An address with a query string (filters, paging, search) gets the answers shared by its page type
  only, not answers of its own. "Not found" pages are not sped up.
- The module replaces two core classes by preference (the database adapter and the system
  configuration type). If another extension replaces the same class, one of the two loses without
  an error. `cachepack:status` shows whether each hook is in place.
- It reaches into parts of Magento's cache adapter that are not public API, so it is tied to the
  framework releases named in `composer.json`.
- Developer mode is not supported: the module stays passive there.

## More

- [RESEARCH.md](https://github.com/Storeframe/module-cachepack/blob/main/RESEARCH.md): the road
  to this module. Worker mode and why it was dropped, a faster PHP and the compile step, what
  Magento itself started and left unfinished, the small ideas measured one by one, how the pack
  works in detail, and the faults found while proving it.

Licence: OSL-3.0, see `LICENSE.txt`.

Architected by **Laurentius Judhianto** at [StoreFrame](https://www.storeframe.io).
