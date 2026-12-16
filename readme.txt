=== GEO my WP – Directory Builder & Store Locator ===
Contributors: ninjew, oddlylogical
Donate link: https://www.paypal.me/fitoussi
Tags: directory, store locator, geolocation, proximity search, buddypress
Requires at least: 5.6
Tested up to: 7.2
BuddyPress: 11.3.1
Stable tag: 4.5.5.8
Requires PHP: 7.4
License: GPLv3
License URI: http://www.gnu.org/licenses/gpl-3.0.html

Build searchable directories, store locators and BuddyPress member searches with location filters, maps and proximity search.

== Description ==

Build a business directory, store locator or member directory with GEO my WP. Add locations to WordPress content, search by address and distance, and show results with an optional map.

Use existing posts, pages, custom post types or BuddyPress profiles. Free components include Posts Locator, BuddyPress Members Locator, basic mashup maps, Single Location and Current Location.

[Getting started](https://geomywp.com/docs/install-and-configure-geo-my-wp/) | [Documentation](https://geomywp.com/docs/) | [Live demos](https://demo.geomywp.com/)

= What can you build? =

* **Store locators:** help visitors find nearby shops, branches or service points.
* **Business directories:** search businesses or professionals by location and category.
* **Property, event and resource directories:** add nearby search to your existing content types.
* **BuddyPress member directories:** help community members find people nearby.

GEO my WP works with custom post types registered by your themes and plugins, so you can add location search to content you already manage.

= Free directory and store-locator features =

With Posts Locator, you can:

* Save addresses and coordinates for enabled post types.
* Let visitors search near an address, city or postcode.
* Configure distance searches in miles or kilometers.
* Add category and taxonomy dropdowns for a selected post type.
* Display matching results, distances and an optional map.
* Show saved locations on a basic standalone mashup map.

= BuddyPress member search =

BuddyPress Members Locator lets members save a location in their profile Location tab. Build a standalone search with address, distance, supported xProfile filters, results and an optional map.

= Search forms, maps and location displays =

Create forms with separate controls, results, templates, pagination and maps. Embed forms or supported components with shortcodes, including in compatible page builders.

Save locations using an address, coordinates or map marker, and enable Google Maps address autocomplete for address suggestions.

Single Location shortcodes/widgets display one location. Current Location tools let visitors choose a location or use browser detection to find nearby results.

Use your existing theme; customize templates, styles, actions and filters.

= Map and geocoding choices =

Choose Google Maps or Leaflet-based options with Nominatim or LocationIQ to suit your project. The [provider setup guide](https://geomywp.com/docs/maps-geocoding-providers/) explains configuration and available features; service details appear below.

= Optional paid extensions =

Extend your directory with tools for your project:

* **Premium Settings:** post title/content keyword search, custom-field filters, supported role/user-meta filters and further results/map controls.
* **AJAX Forms:** update search results without a full page reload.
* **Global Maps:** build dedicated maps for browsing saved locations.
* **Multiple Locations:** save multiple places for a supported record.
* **WordPress Users Locator:** create proximity searches for WordPress users.
* **Members Directory Geolocation:** add location search to BuddyPress's existing Members Directory.
* **BuddyPress Groups Locator:** give groups locations and proximity search.
* **BuddyPress Xprofile Geolocation:** connect supported xProfile address fields with locations.
* **PeepSo Geolocation:** add location features to a PeepSo community.
* **Meta Fields Geolocation:** connect supported stored address fields with locations.
* **Nearby Locations:** display places near a reference location.
* **Filter Locations:** apply location inclusion/exclusion rules.
* **Radius Per Location:** assign individual location radii.
* **IP Address Locator:** estimate visitor location from an IP address.

Explore [extensions](https://geomywp.com/extensions/) and [plans](https://geomywp.com/pricing/) for your project.

= Help and documentation =

Get free-plugin help in the [WordPress.org forum](https://wordpress.org/support/plugin/geo-my-wp/); use [GEO my WP support](https://geomywp.com/support/) for extensions.

== Installation ==

1. Search for GEO my WP under Plugins > Add New Plugin, then install and activate it.
2. Enable Posts Locator or BuddyPress Members Locator as appropriate.
3. Choose your map/geocoding provider and follow its setup instructions.
4. Save locations for a few sample listings or members.
5. Create a form, configure its search/results settings, and embed its shortcode on a page.
6. Test a search near a saved location.

Follow the [setup guide](https://geomywp.com/docs/install-and-configure-geo-my-wp/).

== Frequently Asked Questions ==

= Can I build a store locator for free? =

Yes. Posts Locator includes location entry, address/distance searches, category filters, results and maps. Paid extensions add keyword/custom-field filters, AJAX search and multiple locations.

= How can I add frontend listing submissions? =

Pair GEO my WP with a compatible frontend submission solution to combine listing creation and editing with location search.

= Where can I display a BuddyPress member search? =

Embed the free standalone member search on your chosen page, or enhance BuddyPress's existing directory with the paid Members Directory Geolocation extension.

= How is proximity distance calculated? =

Search distances measure straight-line proximity between coordinates. Use a directions link for a road route.

= What should I check when testing a search? =

Check publication status, enabled post type, saved coordinates, search center, units, radius and filters. See [documentation](https://geomywp.com/docs/).

= Where should I report a security issue? =

Send security reports privately through [Patchstack](https://patchstack.com/database/vdp/9e5fbd79-8b88-47fb-bfb0-42f2ad100695).

== External services and location data ==

Map/geocoding requests can send addresses, search text, coordinates, map areas and API credentials to your provider. Browser requests expose network information.

* **Google Maps Platform:** supplies configured maps, autocomplete and geocoding. With address suggestions enabled, Google receives text as the visitor types. Relevant APIs/keys and Google's charges apply. [Terms](https://cloud.google.com/maps-platform/terms) | [Privacy](https://policies.google.com/privacy).
* **OpenStreetMap/Nominatim:** address/coordinate lookups use public Nominatim, which may receive the configured contact email for server requests; the default map layer requests OpenStreetMap tiles. Public Nominatim permits an absolute maximum of one request per second per application, prohibits autocomplete/heavy use, and requires identification/attribution. Tiles have separate usage requirements. [Nominatim policy](https://operations.osmfoundation.org/policies/nominatim/) | [Tile policy](https://operations.osmfoundation.org/policies/tiles/) | [Privacy](https://osmfoundation.org/wiki/Privacy_Policy).
* **LocationIQ:** address/coordinate lookups and map tiles use the configured access token. Its account limits, attribution requirements and charges apply. [Terms](https://locationiq.com/tos) | [Privacy](https://locationiq.com/privacy).
* GEO my WP retrieves the extension catalog and icons from geomywp.com. License and update requests for premium extensions can include the site URL, product details and license key. [Terms](https://geomywp.com/terms-and-conditions/) and [privacy policy](https://geomywp.com/privacy-policy/).

Locations are stored in your site database. Current Location tools can remember locations in browser cookies. Browser location detection uses visitor permission and a secure context, normally HTTPS. Choose appropriate public address output for your community.

Usage tracking is disabled in GEO my WP 4.5.5.8.

== Screenshots ==

1. GEO my WP Core Extensions
2. Settings Page - General Settings Tab
3. Settings Page - Posts Locator Tab
4. Form Builder - Page Load Results Tab 1
5. Form Builder - Page Load Results Tab 2
6. Form Builder - Search Form Tab 1
7. Form Builder - Search Form Tab 2
8. Form Builder - Search Form Tab 3
9. Form Builder - Form Submission Tab
10. Form Builder - Search Results Tab 1
11. Form Builder - Search Results Tab 2
12. Form Builder - Results Map Tab.
13. Location form ( Location Tab ) - Edit Post Page
14. Location form ( Address Tab ) - Edit Post Page 2
15. Location form - BuddyPress Member Profile Page
16. Posts Locator Search Form 1
17. Posts Locator Search Form 2
18. Posts Locator Search Form - Address Autocomplete
19. Current Location Shortcode Without Location
20. Current Location Shortcode With Location
21. Single Location Shortcode

== Changelog ==

= 4.5.5.8 =

**Security**
* Restricted which actions can run through frontend and admin requests. Added permission and request checks for forms and administrative tools. Thanks to 217game for reporting the access control issue through Patchstack.
* Limited the information shared in System Info reports and kept the Google server key and Nominatim contact email out of browser settings.
* Earlier versions may have exposed API keys in System Info reports. After updating, rotate your server-side Google Maps API key and any other provider API keys saved in GEO my WP.
* Hardened location-form template selection. Thanks to Pham Cong Lap (Clapboiz) of HPT VN for reporting through Patchstack.
* Sanitized address and location-field shortcode HTML output while preserving supported formatting. Thanks to KAIS0ps for reporting through Patchstack.

**Privacy**
* Disabled usage tracking and removed the opt-in prompt.

**Appearance**
* Updated the GEO my WP logo in admin headers and the symbol in the WordPress menu.

**Address autocomplete**
* Added Google Places API (New) support for search fields and location forms. New installations use it by default. Existing sites keep the original Google autocomplete widget and its styling when they update.
* To switch an existing site, enable Places API (New) in your Google Cloud project and allow it in your browser key restrictions. Then uncheck “Use Legacy Places API” in GEO my WP settings.
* Prevented searches and saves from using an incomplete address while Google retrieves a selected place. If you click too soon, wait for the address to finish loading and try again.
* Prevented repeated selections from requesting the same place twice while it loads. Older responses no longer overwrite a newer choice.

**Fixes**
* Corrected the parent and status columns in location CSV exports. Export a new file if you need those values from an earlier export.
* Fixed incorrect success messages for invalid or incomplete General Data imports.
* Fixed a PHP warning when applying predefined taxonomy filters to multiple post types. Thanks to @rad0dev for contributing this fix.
* Corrected location cache invalidation when deleting and recreating a location.
* Updated LocationIQ forward and reverse geocoding to supported endpoints.
* Removed unused Select2 loading from location forms to prevent conflicts with other post-editor fields, and corrected the bundled Select2 asset version.
* Fixed a PHP error in Posts Locator when a search URL specifies a single post type.
* Fixed a PHP warning on the Extensions page when an installed extension has no description available.

Earlier release history is preserved in changelog.txt included with the plugin.

== Upgrade Notice ==

= 4.5.5.8 =
Security update for frontend and admin actions, diagnostic reports, location form templates and shortcode output. Update as soon as possible. After updating, rotate your server-side Google Maps API key and any other provider API keys saved in GEO my WP.

= 4.5.5.7 =
Security update for info-window access, display settings and usage tracking. Requires PHP 7.4 or newer. Update as soon as possible.

= 4.5.5.5 =
Security update addressing a PHP object injection vulnerability. Update as soon as possible.

= 3.0 =
This is a major release. You should not update before reading this post http://geomywp.com/geo-my-wp-3-0-beta-7/ before updating.
