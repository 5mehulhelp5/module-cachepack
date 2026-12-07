# Cachepack

Faster server-built storefront pages for a Magento 2 or Mage-OS shop.

**Status: experimental.** Read "Limits" before use.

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

1. **It learns.** After a page was built a few times, the module knows what that page always asks.
2. **It fetches in one go.** The cache entries and settings the page needs are read at the start.
3. **It remembers only what is the same for everyone.** A database answer is kept, for at most one
   hour, only after different visitors got the identical answer. Carts, customers, orders and
   stock are never remembered.
4. **It forgets when something changes.** A save in the admin, a reindex or a cache refresh sends
   the same signal Magento uses to clean its page cache. The module follows that signal.

The module adds no database table and changes no core file. It does nothing until it is switched
on, and if anything goes wrong inside it, the page is built the normal way.

## What it brings

Server time of a page that PHP builds, for a signed-in customer, measured on a shop in production
mode:

| Page | Without | With |
|---|---|---|
| Home | 231 ms | 145 ms |
| Category | 376 ms | 225 ms |
| Product | 380 ms | 205 ms |
| Search | 390 ms | 246 ms |
| Cart | 287 ms | 191 ms |
| Checkout | 322 ms | 242 ms |

The gain depends on the theme and the extensions: with a different set the same pages gained
between 9 and 49%. Pages that come from the page cache are not affected.

## Requirements

- Mage-OS 3.5 to 4.x, or Magento 2.4.9
- PHP 8.2 to 8.5 with the `igbinary` extension, running as PHP-FPM
- The default cache on Redis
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

- It is as fresh as the page cache in front of the shop, not fresher. An extension that shows
  fast-changing data of its own on a cached page, without telling Magento when that data changes,
  can leave an old answer in place for up to one hour.
- The admin, the API, form posts and the command line are never touched.
- Developer mode is not supported: the module stays passive there.

## More

- [RESEARCH.md](https://github.com/Storeframe/module-cachepack/blob/main/RESEARCH.md): the road
  to this module. Worker mode and why it was dropped, a faster PHP and the compile step, what
  Magento itself started and left unfinished, the small ideas measured one by one, how the pack
  works in detail, and the faults found while proving it.

Licence: OSL-3.0, see `LICENSE.txt`.
