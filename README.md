# LandTech Self Storage API (Free)

**WordPress.org:** https://wordpress.org/plugins/landtech-self-storage-api/  
**Version:** 1.0.6  
**License:** GPLv2 or later

Foundation plugin for the WebSelfStorage API (U-Haul Self-Storage Affiliate Network). Displays facility profile and move-in inventory via shortcodes.

## Documentation

| File | Contents |
|------|----------|
| [readme.txt](readme.txt) | WordPress.org plugin readme (installation, FAQ, changelog) |
| [docs/SHORTCODES.md](docs/SHORTCODES.md) | Free shortcodes, v3/v4 API path, Premium pointer |

## Quick start

1. **LandTech Storage** → enter API key and Entity ID → **Save** → **Test Connection**.
2. Add `[landtech_self_storage]` to a page.
3. For reservations, multi-facility, **Gutenberg blocks**, and **API v4 Features**, install [Self Storage API Premium](https://landtechwebdesigns.com/product/self-storage-api-premium/) (requires this free plugin).

## API version

Default production path is **v3**. **Test Connection** reports whether **v4** is live. With Premium, switch paths under **SelfStorage → API v4 Features** or `LANDTECH_SELFSTORAGE_WSS_API_VERSION` in `wp-config.php`.

## Premium

Premium adds `[selfstorage_*]` shortcodes, six **Self Storage API** Gutenberg blocks (including **Unit Types** in Premium 1.4.4+), waiting lists, analytics, and full admin documentation under **SelfStorage → Documentation**.
