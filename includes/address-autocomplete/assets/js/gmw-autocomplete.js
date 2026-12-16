/** Contained public entry for GMW's existing autocomplete handlers. */
import { GMWAddressAutocomplete, isGMWAutocompletePending, isGMWAutocompleteSelecting } from './gmw-adapter.js';
import { loadGMWGooglePlaces } from './google-places-loader.js';

const requests = new WeakMap();

/**
 * Bind after Google readiness, discarding superseded/detached input requests.
 *
 * @param {HTMLInputElement} input Existing address input.
 * @param {Object} options Existing filtered Google widget options.
 * @returns {Promise<GMWAddressAutocomplete|null>} Bound adapter or superseded request.
 */
export async function create(input, options) {
	const request = {};
	requests.set(input, request);
	await loadGMWGooglePlaces();

	if (!input.isConnected || requests.get(input) !== request) {
		return null;
	}

	return new GMWAddressAutocomplete(input, options);
}

export { GMWAddressAutocomplete, isGMWAutocompletePending as isPending, isGMWAutocompleteSelecting as isSelecting };
