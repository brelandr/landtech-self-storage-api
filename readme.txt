=== Self Storage API ===
Contributors: brelandr
Tags: self-storage, u-haul, api, storage, facilities
Requires at least: 5.0
Tested up to: 6.9
Stable tag: 1.0.0
Requires PHP: 7.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Integrate with the WebSelfStorage API to display storage facility info and available units on your WordPress site.

== Description ==

Self Storage API is a free WordPress plugin that integrates with the U-Haul Self-Storage Affiliate Network (WebSelfStorage API) to display storage facility information and available units on your WordPress site. Perfect for U-Haul self storage facility website owners who want to showcase their facility and available storage units.

= Features =

* **API Integration**: Connect to WebSelfStorage API v3 to retrieve facility data
* **Location Display**: Show facility information including address, phone, and hours of operation
* **Available Units**: Display available storage units with pricing and specifications
* **Easy Configuration**: Simple admin interface to configure your API key and Entity ID
* **Responsive Design**: Mobile-friendly display of facility information and units
* **Shortcode Support**: Use `[self_storage_api]` shortcode to display facility information anywhere on your site

= Premium Version =

For advanced features like reservation forms, multi-facility support, waiting lists, analytics, and more, check out [Self Storage API Premium](https://landtechwebdesigns.com/product/self-storage-api-premium/).

= Installation =

1. Upload the plugin files to the `/wp-content/plugins/self-storage-api` directory, or install the plugin through the WordPress plugins screen directly
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Go to Self Storage API > Settings and enter your WebSelfStorage API key and Entity ID
4. Use the `[self_storage_api]` shortcode on any page or post to display your facility information

= Frequently Asked Questions =

= How do I get an API key? =

You can obtain your API key from your U-Haul Self-Storage Affiliate Network account. Contact U-Haul for more information about accessing the WebSelfStorage API.

= What is an Entity ID? =

The Entity ID is a unique identifier for your storage facility. It's typically a 6-digit number (e.g., 019109). If you're unsure of your Entity ID, you can leave it blank and the plugin will attempt to retrieve it from the API.

= Can I use this with multiple facilities? =

The free version supports a single facility. For multi-facility support, please check out [Self Storage API Premium](https://landtechwebdesigns.com/product/self-storage-api-premium/).

= What API version does this use? =

The plugin uses WebSelfStorage API v3 (API version 2.7).

= How do I display facility information on my site? =

Use the `[self_storage_api]` shortcode on any page or post. You can customize what's displayed using the shortcode attributes:
* `show_location="true"` - Display facility location information (default: true)
* `show_units="true"` - Display available units (default: true)

Example: `[self_storage_api show_location="true" show_units="true"]`

= Changelog =

= 1.0.0 =
* Initial release
* Basic API integration with WebSelfStorage API v3
* Location information display
* Available units display
* Admin settings page for API configuration
* Shortcode support for displaying facility information

== Upgrade Notice ==

= 1.0.0 =
Initial release of Self Storage API plugin. Get started by configuring your API key in the WordPress admin.

== Screenshots ==

1. Admin Settings Page - Configure your API key and Entity ID
2. Facility Information Display - Shows location details, address, phone, and hours
3. Available Units Display - Grid layout showing available storage units with pricing

