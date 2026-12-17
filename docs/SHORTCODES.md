# LandTech Self Storage API — Shortcodes (Free)

This plugin displays WebSelfStorage facility data via shortcodes. **Reservation forms, multi-facility management, waiting lists, Gutenberg blocks, and API v4 feature toggles** are provided by [Self Storage API Premium](https://landtechwebdesigns.com/product/self-storage-api-premium/).

Configure **API key** and **Entity ID** under **LandTech Storage** in the WordPress admin before using these shortcodes.

---

## Public shortcodes

### `[landtech_self_storage]`

Primary shortcode: facility profile plus optional move-in inventory.

**Examples:**

```
[landtech_self_storage]
[landtech_self_storage show_location="true" show_units="true"]
```

| Attribute | Default | Description |
|-----------|---------|-------------|
| `show_location` | `true` | Address, phone, hours from GET location |
| `show_units` | `true` | Move-in / availability inventory |

---

### `[landtech_wss_movein]`

Move-in inventory only (use when units are disabled on the main shortcode).

**Example:**

```
[landtech_wss_movein]
```

---

### `[landtech_wss_location_sizes]`

Size-code / vacant-units table from location data (compare with move-in inventory).

**Example:**

```
[landtech_wss_location_sizes]
```

---

## Administrator-only debug shortcodes

**Do not publish on customer-facing pages.**

| Shortcode | Endpoint (typical) |
|-----------|-------------------|
| `[wss_api_location]` | Location JSON |
| `[wss_api_movein]` | Move-in inventory JSON |

Output runs only when **both** the logged-in viewer and the **post author** have `manage_options`, on admin-authored pages or drafts. Use for troubleshooting API responses—never in posts by Contributors or Authors.

---

## API path version (v3 / v4)

Production requests use **WebSelfStorage API v3** by default. When **Self Storage API Premium** is active, you can switch to **v4** under **SelfStorage → API v4 Features**, or define in `wp-config.php`:

```php
define( 'LANDTECH_SELFSTORAGE_WSS_API_VERSION', 'v4' );
```

**Test Connection** on **LandTech Storage** probes both GET `/v3/test` and GET `/v4/test` and reports whether v4 is live for your API key.

---

## Premium shortcodes and blocks

Premium adds `[selfstorage_units]`, `[selfstorage_unit_types]`, `[selfstorage_all_units]`, `[selfstorage_reservation]`, `[selfstorage_rental]`, `[selfstorage_waiting_list]`, and more — plus six **Self Storage API** Gutenberg blocks (Storage Units, Unit Types, All Units, Reservation Form, Rental Form, Waiting List) with per-page **API v4** overrides.

See Premium **SelfStorage → Documentation** (`BLOCKS.md`, `SHORTCODES.md`, `ADMIN_SETTINGS_GUIDE.md`) when the Premium plugin is installed.
