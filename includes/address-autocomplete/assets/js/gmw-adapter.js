/**
 * GEO my WP bridge for the contained Places autocomplete service.
 *
 * Preserve the widget constructor, getPlace() and Google event interface used
 * by both existing GMW handlers. Their option filters and selection callbacks
 * remain owned by GMW, so hook arguments and field-update order stay unchanged.
 *
 * @author Eyal Fitoussi
 * @date November 30, 2026
 */

import { AddressAutocomplete } from './address-autocomplete.js';

const bindings = new WeakMap();

/**
 * Keep Location Form Enter from confirming while suggestions/details are active.
 *
 * @param {HTMLInputElement} input Current Location Form address input.
 * @returns {boolean} Whether autocomplete owns the current selection.
 */
export function isGMWAutocompleteSelecting(input) {
	const instance = bindings.get(input);
	return Boolean(instance && (instance.gmwPendingSelections > 0 || (
		instance.container?.style.display !== 'none' && instance.container?.querySelector('li')
	)));
}
const defaultFields = ['address_component', 'formatted_address', 'geometry'];
const fieldNames = {
	address_component: ['addressComponents'],
	address_components: ['addressComponents'],
	adr_address: ['adrFormatAddress'],
	formatted_address: ['formattedAddress'],
	geometry: ['location', 'viewport'],
	name: ['displayName'],
	place_id: ['id'],
	plus_code: ['plusCode'],
	types: ['types'],
};

/**
 * Normalize an option list without modifying the caller's filtered options.
 *
 * @param {string|string[]|undefined} value Existing option value.
 * @returns {string[]} Nonempty option values.
 */
function optionList(value) {
	const values = Array.isArray(value) ? value : String(value || '').split(',');
	return [...new Set(values.map(item => String(item).trim()).filter(Boolean))];
}

/**
 * Translate existing widget options into a Places API (New) request.
 *
 * The Google script's existing GMW language/region settings are used rather
 * than the extracted service's en-US/us defaults. Widget-only options never
 * leak into an autocomplete request. Keep only one bounds mode active.
 *
 * @param {Object} options Options after the existing GMW filter.
 * @param {Object} general Existing GMW general settings.
 * @returns {Object} Autocomplete request options.
 */
export function buildGMWAutocompleteOptions(options = {}, general = {}) {
	const request = {
		includedRegionCodes: optionList(options.componentRestrictions?.country),
		includedPrimaryTypes: optionList(options.types),
		language: options.language || general.language_code || undefined,
		region: options.region || general.country_code || undefined,
		locationBias: options.bounds && !options.strictBounds ? options.bounds : null,
		locationRestriction: options.bounds && options.strictBounds ? options.bounds : null,
	};

	return request;
}

/**
 * Translate the existing widget field mask, including its address_component alias.
 *
 * formattedAddress is needed by the shared service to commit the input label.
 * Additional fields already using New API names are retained for custom filters.
 *
 * @param {string[]} fields Filtered legacy widget fields.
 * @returns {string[]} Place.fetchFields() names.
 */
export function buildGMWPlaceFields(fields = defaultFields) {
	const translated = optionList(fields).flatMap(field => fieldNames[field] || [field]);
	return [...new Set(['formattedAddress', ...translated])];
}

/**
 * Expose the PlaceResult property names consumed by GMW and its extensions.
 *
 * Native LatLng/viewport references are retained, including zero coordinates.
 * Complete legacy results keep their original metadata. Remove only the
 * extracted legacy provider's private prediction/adapter references.
 *
 * @param {Object} place Fetched New Place or compatible legacy Place.
 * @returns {Object} Legacy-shaped PlaceResult.
 */
export function normalizeGMWPlace(place) {
	const legacy = place.formatted_address !== undefined || place.address_components !== undefined;
	const result = legacy ? { ...place } : {};
	const names = {
		id: 'place_id',
		formattedAddress: 'formatted_address',
		displayName: 'name',
		adrFormatAddress: 'adr_address',
		types: 'types',
	};

	delete result.prediction;
	delete result.adapter;

	for (const [modern, original] of Object.entries(names)) {
		if (result[original] === undefined && place[modern] !== undefined) {
			result[original] = place[modern];
		}

		if (modern !== original) {
			delete result[modern];
		}
	}

	if (!result.address_components && Array.isArray(place.addressComponents)) {
		result.address_components = place.addressComponents.map(component => ({
			long_name: component.longText || '',
			short_name: component.shortText || '',
			types: component.types || [],
		}));
	}

	if (!result.geometry && place.location) {
		result.geometry = { location: place.location };

		if (place.viewport) {
			result.geometry.viewport = place.viewport;
		}
	}

	if (!result.plus_code && place.plusCode) {
		result.plus_code = {};

		if (place.plusCode.globalCode !== undefined) {
			result.plus_code.global_code = place.plusCode.globalCode;
		}

		if (place.plusCode.compoundCode !== undefined) {
			result.plus_code.compound_code = place.plusCode.compoundCode;
		}
	}

	delete result.addressComponents;
	delete result.location;
	delete result.viewport;
	delete result.plusCode;

	return result;
}

/**
 * Widget-compatible GMW adapter; Google must already be loaded by GMW.
 *
 * This is not a full MVCObject replacement. It preserves the constructor,
 * selection event and option setters used by the current autocomplete paths.
 *
 * @extends AddressAutocomplete
 */
export class GMWAddressAutocomplete extends AddressAutocomplete {
	/**
	 * Attach one autocomplete instance to the existing physical input.
	 *
	 * @param {HTMLInputElement} input Existing address input.
	 * @param {Object} options Already-filtered widget options.
	 */
	constructor(input, options = {}) {
		bindings.get(input)?.destroy();

		super({
			inputElement: input,
			prefix: 'gmw',
			fetchFields: buildGMWPlaceFields(options.fields),
			autoInit: false,
		}, buildGMWAutocompleteOptions(options, globalThis.GMW?.options?.general));

		this.gmwOptions = { ...options };
		this.gmwPlace = {};
		this.gmwPendingSelections = 0;
		this.gmwSelectionHandler = event => {
			if (this._destroyed || !input.isConnected) {
				return;
			}

			this.gmwPlace = normalizeGMWPlace(event.detail.place);
			google.maps.event.trigger(this, 'place_changed');
		};
		input.addEventListener('place_changed', this.gmwSelectionHandler);

		try {
			this.init();
		} catch (error) {
			this.destroy();
			throw error;
		}

		bindings.set(input, this);
	}

	/**
	 * Let GMW handle plain Enter, reserving it only for selecting a prediction.
	 *
	 * @param {KeyboardEvent} event Existing input keydown event.
	 * @returns {void}
	 */
	preventSubmitOnEnter(event) {
		if (event.key !== 'Enter') {
			return;
		}

		if (this.gmwPendingSelections > 0 || this.container.querySelector('li.active')) {
			event.preventDefault();
			return;
		}

		if (!String(this.inputElement?.value || '').trim()) {
			this.resetInteractionState();
		}

		this.clearSuggestions();
		clearTimeout(this.debounceTimer);
	}

	/**
	 * Retain ordinary place types that the original extracted service drops.
	 *
	 * @param {string|string[]} types Existing place-type restriction.
	 * @returns {string[]} New API primary types.
	 */
	normalizeIncludedPrimaryTypes(types = []) {
		const aliases = { address: 'street_address', city: '(cities)', cities: '(cities)', region: '(regions)', regions: '(regions)' };
		return optionList(types).map(type => aliases[type] || type);
	}

	/**
	 * Return the same selected object to Google listeners and existing GMW hooks.
	 *
	 * @returns {Object} Legacy-shaped PlaceResult, or an empty result before selection.
	 */
	getPlace() {
		return this.gmwPlace;
	}

	/**
	 * Retain a selection hold until the service finishes its place-detail request.
	 *
	 * @param {...*} args Original shared-service selection arguments.
	 * @returns {Promise<void>} Place-selection completion.
	 */
	async handlePlaceSelection(...args) {
		this.gmwPendingSelections++;

		try {
			await super.handlePlaceSelection(...args);
		} finally {
			this.gmwPendingSelections--;
		}
	}

	/**
	 * Register a listener using the existing Google event system.
	 *
	 * @param {string} name Event name.
	 * @param {Function} callback Listener callback.
	 * @returns {Object} Removable Google listener handle.
	 */
	addListener(name, callback) {
		return google.maps.event.addListener(this, name, callback);
	}

	/**
	 * Update restrictions/fields without replacing the input or session token.
	 *
	 * @param {Object} options Existing widget options to merge.
	 * @returns {void}
	 */
	setOptions(options) {
		const input = this.options.input;
		const sessionToken = this.options.sessionToken;
		this.gmwOptions = { ...this.gmwOptions, ...options };
		this.options = {
			...buildGMWAutocompleteOptions(this.gmwOptions, globalThis.GMW?.options?.general),
			input,
			sessionToken,
		};
		this.initializeOptions();
		this.args.fetchFields = buildGMWPlaceFields(this.gmwOptions.fields);
		this.requestId++;
		this.selectionContextId++;
	}

	/**
	 * @param {Object} bounds Existing widget bounds.
	 * @returns {void}
	 */
	setBounds(bounds) {
		this.setOptions({ bounds });
	}

	/**
	 * @returns {Object|undefined} Existing widget bounds.
	 */
	getBounds() {
		return this.gmwOptions.bounds;
	}

	/**
	 * @param {string[]} fields Existing widget field mask.
	 * @returns {void}
	 */
	setFields(fields) {
		this.setOptions({ fields });
	}

	/**
	 * @param {string[]} types Existing widget place types.
	 * @returns {void}
	 */
	setTypes(types) {
		this.setOptions({ types });
	}

	/**
	 * @param {Object} componentRestrictions Existing widget country restriction.
	 * @returns {void}
	 */
	setComponentRestrictions(componentRestrictions) {
		this.setOptions({ componentRestrictions });
	}

	/**
	 * Invalidate pending selections and release DOM/Google listeners on replacement.
	 *
	 * @returns {void}
	 */
	destroy() {
		if (this._destroyed) {
			return;
		}

		this.resetInteractionState();
		this.inputElement.removeEventListener('place_changed', this.gmwSelectionHandler);
		google.maps.event.clearInstanceListeners(this);
		super.destroy();

		if (bindings.get(this.inputElement) === this) {
			bindings.delete(this.inputElement);
		}
	}
}
