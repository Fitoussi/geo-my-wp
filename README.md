# <img src="assets/images/geo-my-wp-full-color.svg" width="280" alt="GEO my WP">

[![WordPress compatibility](https://img.shields.io/wordpress/plugin/tested/geo-my-wp)](https://wordpress.org/plugins/geo-my-wp/)
[![Minimum PHP version](https://img.shields.io/wordpress/plugin/required-php/geo-my-wp)](https://wordpress.org/plugins/geo-my-wp/)
[![License GPLv3](https://img.shields.io/badge/license-GPLv3-2855d9)](https://www.gnu.org/licenses/gpl-3.0.html)
[![Latest WordPress.org release](https://img.shields.io/wordpress/plugin/v/geo-my-wp?label=release&color=2855d9)](https://wordpress.org/plugins/geo-my-wp/#developers)

**A directory builder, store locator and geolocation plugin for WordPress.**

GEO my WP lets you build searchable directories from existing WordPress posts, pages, custom post types and BuddyPress profiles. Visitors can enter an address or use their current location to find nearby places and people on a map.

First released in 2012 as WordPress Places Locator, GEO my WP has grown into a modular plugin with a collection of free and commercial extensions.

[Website](https://geomywp.com/) · [Download](https://wordpress.org/plugins/geo-my-wp/) · [Documentation](https://geomywp.com/docs/) · [Live demos](https://demo.geomywp.com/) · [Extensions](https://geomywp.com/extensions/)

[![Posts Locator search filters and map showing five locations within 25 miles of Waimea, Hawaii, with the Waimea listing open](.github/images/posts-locator.jpg)](https://demo.geomywp.com/posts-locator-proximity-search-form/)

*The [Posts Locator demo](https://demo.geomywp.com/posts-locator-proximity-search-form/) uses GEO my WP with the [Premium Settings extension](https://geomywp.com/extensions/premium-settings/).*

## Features

- Save locations for posts, pages and custom post types.
- Search by address and distance in miles or kilometers.
- Display results on interactive maps using Google Maps or Leaflet.
- Suggest addresses as visitors type and convert between addresses and coordinates.
- Let BuddyPress members save their location and find other members nearby.
- Customize search forms, results and map templates.
- Let visitors use their browser to share their current location.
- Extend the plugin with WordPress actions and filters.

## Getting started

1. Install and activate [GEO my WP](https://wordpress.org/plugins/geo-my-wp/) from the WordPress plugin directory.
2. Enable Posts Locator for WordPress content or BuddyPress Members Locator for member profiles.
3. Configure your [map and geocoding providers](https://geomywp.com/docs/maps-geocoding-providers/).
4. Save locations for a few posts or members.
5. Create a search form, add its shortcode to a page and try searching near a saved location.

See the [Getting Started guide](https://geomywp.com/docs/install-and-configure-geo-my-wp/) for detailed instructions.

## Architecture

The shared core handles location storage, geocoding, search forms and maps. Individual components define how to search different types of content and display the results.

| Directory | Purpose |
| --- | --- |
| [`includes/`](includes/) | Core classes, location storage, geocoding and search |
| [`includes/admin/`](includes/admin/) | Administration pages, settings and form builder |
| [`includes/location-form/`](includes/location-form/) | Shared interface for adding and editing locations |
| [`includes/address-autocomplete/`](includes/address-autocomplete/) | Google Places autocomplete implementation |
| [`plugins/`](plugins/) | Built-in components and integrations |
| [`assets/`](assets/) | Shared JavaScript, stylesheets and images |
| [`tools/`](tools/) | Development tools, coding standards and regression tests |

## Inside the code

### Proximity search

GEO my WP stores locations in dedicated database tables. Posts Locator extends `WP_Query` to join posts with their locations, calculate distances and filter results by radius. A single query can find stores in a given category within 10 miles of a visitor and list the closest ones first.

[Explore the proximity query](plugins/posts-locator/includes/class-gmw-wp-query.php)

### Modular search forms

The shared form core prepares the search, runs hooks and processes the results. Each component supplies its own query logic. To follow a search from submission to results, start with `GMW_Form_Core::search_query()` and then look at how Posts Locator implements `get_query_args()` and `parse_search_query()`.

[Form core](includes/class-gmw-form-core.php) · [Posts Locator implementation](plugins/posts-locator/includes/class-gmw-posts-locator-form.php)

### Address autocomplete

New installations use Google Places API (New) for Google address autocomplete. Existing installations keep the original Google widget and its styling when they upgrade. An adapter lets both implementations use the same selection handlers and hooks in search forms and the location editor.

[Implementation and setup](includes/address-autocomplete/README.md) · [JavaScript tests](tools/address-autocomplete.test.mjs)

## Development

GEO my WP requires WordPress 5.6 or later and PHP 7.4 or later. Developers use Composer for PHP code quality tools and Node.js with npm to build the autocomplete assets.

### Coding standards

The project uses WordPress Coding Standards and PHPCompatibility. See the [development tools guide](tools/README.md) for installation, coding checks and build instructions.

### Testing

Run these checks from the repository root to test Google Places settings, upgrade behavior and autocomplete interactions without a running WordPress site.

```sh
php tools/places-api-setting.test.php
node --experimental-vm-modules --test tools/address-autocomplete.test.mjs
```

## Extending GEO my WP

Use actions, filters and [custom templates](plugins/posts-locator/templates/) to extend GEO my WP without modifying its core files.

[Official extensions](https://geomywp.com/extensions/) add features such as AJAX search, multiple locations per listing, advanced filtering and additional directory integrations.

## Contributing

Bug reports, suggestions and pull requests are welcome. When reporting a bug, include your WordPress, PHP and GEO my WP versions, the steps to reproduce it and what you expected to happen.

- [Report an issue](https://github.com/Fitoussi/geo-my-wp/issues)
- [WordPress.org support forum](https://wordpress.org/support/plugin/geo-my-wp/)
- [Commercial support](https://geomywp.com/support/)

## License

GEO my WP is distributed under the [GNU General Public License v3.0](https://www.gnu.org/licenses/gpl-3.0.html).
