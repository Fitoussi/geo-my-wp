# GEO my WP address autocomplete

GEO my WP uses Google Places API (New) for address autocomplete on new installations.
Existing sites keep the original Google widget when they upgrade. To switch an
existing site, enable Places API (New) in the Google Cloud project, allow it in
the browser key restrictions, and uncheck **Use Legacy Places API** in GEO my WP.

The search field and Location Form continue to use their existing selection
handlers and hooks. In New mode, the adapter exposes the selected place through
`getPlace()` and the Google `place_changed` event. In Legacy mode, Google
provides the widget and its dropdown styling.

## Build and test

From the plugin root, install the locked dependencies with `npm ci`. Run
`npm run build:autocomplete` after editing the autocomplete source or either
of its callers. This rebuilds the autocomplete JS and CSS and the minified
search and Location Form scripts.

Run the JavaScript tests with
`node --experimental-vm-modules --test tools/address-autocomplete.test.mjs`.
Run `php tools/places-api-setting.test.php` to test the settings and upgrade
behavior without a WordPress installation.
