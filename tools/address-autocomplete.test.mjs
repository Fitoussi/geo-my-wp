/**
 * Run with node --experimental-vm-modules --test tools/address-autocomplete.test.mjs.
 * Exercise the real adapter/service and unchanged GMW callbacks with a small
 * DOM/event fixture and mocked Google transport. No WordPress/site writes.
 */
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import path from 'node:path';
import vm from 'node:vm';

const root = fileURLToPath(new URL('../', import.meta.url));
const directory = path.join(root, 'includes/address-autocomplete/assets/js');
const core = readFileSync(path.join(root, 'assets/js/gmw.core.js'), 'utf8');
const locationForm = readFileSync(path.join(root, 'includes/location-form/assets/js/gmw.location.form.js'), 'utf8');

/** Extract an existing method, preserving its body instead of reimplementing it. */
function method(source, signature, context) {
	const start = source.lastIndexOf(signature);
	assert(start >= 0);
	const first = source.indexOf('{', start);
	let depth = 1;
	let end = first + 1;
	for (; depth && end < source.length; end++) {
		if (source[end] === '{') depth++;
		if (source[end] === '}') depth--;
	}
	assert.equal(depth, 0);
	return vm.runInContext('(' + source.slice(source.indexOf('function', start), end) + ')', context);
}

async function fixture() {
	const input = new EventTarget();
	Object.assign(input, { id: 'address', value: 'Saved address', isConnected: true, closest: () => 'form' });
	const document = new EventTarget();
	document.getElementById = id => id === input.id ? input : null;
	document.createElement = () => ({});
	const state = { values: {}, properties: {}, filters: [], actions: [], updates: [], errors: [], newRequests: 0, legacyRequests: [], detailRequests: [] };
	const listeners = new WeakMap();
	const events = {
		addListener(instance, name, handler) {
			const record = { name, handler };
			if (!listeners.has(instance)) listeners.set(instance, new Set());
			listeners.get(instance).add(record);
			return { remove: () => listeners.get(instance)?.delete(record) };
		},
		trigger(instance, name) {
			for (const record of listeners.get(instance) || []) if (record.name === name) record.handler.call(instance);
		},
		clearInstanceListeners(instance) { listeners.delete(instance); },
	};
	const google = { maps: { event: events, places: {
		AutocompleteSessionToken: class {},
		PlacesServiceStatus: { OK: 'OK', ZERO_RESULTS: 'ZERO_RESULTS' },
		AutocompleteService: class {
			getPlacePredictions(request, callback) {
				state.legacyRequests.push(request);
				callback([{ place_id: 'legacy-id', description: 'Legacy label' }], 'OK');
			}
		},
		PlacesService: class {
			getDetails(request, callback) {
				state.detailRequests.push(request);
				callback(state.legacyPlace, 'OK');
			}
		},
		AutocompleteSuggestion: { async fetchAutocompleteSuggestions() {
			state.newRequests++;
			if (state.newError) throw state.newError;
			return { suggestions: [] };
		} },
	} } };
	const GMW = {
		options: { general: { language_code: 'he', country_code: 'il' } },
		apply_filters(name, options, ...args) {
			state.filters.push({ name, options, args });
			return state.filter ? state.filter(options) : options;
		},
		do_action(name, ...args) {
			state.actions.push({ name, args, valuesBefore: { ...state.values } });
			state.action?.(name, ...args);
		},
	};
	function jQuery(target) {
		return {
			each(callback) { callback.call(input); },
			attr(name) { return input[name]; },
			find(selector) { return jQuery(selector); },
			val(value) {
				if (!arguments.length) return target === '#' + input.id ? input.value : state.values[target];
				state.values[target] = value;
				return this;
			},
			prop(name, value) { state.properties[target + ':' + name] = value; return this; },
		};
	}
	const context = vm.createContext({
		document, google, GMW, gmwVars: { googleLegacyPlaces: '0' }, jQuery, CustomEvent, Event, EventTarget, Element: class {},
		setTimeout, clearTimeout,
		console: { warn() {}, error(...args) { state.errors.push(args); } },
	});
	const modules = new Map();
	for (const name of ['gmw-autocomplete.js', 'google-places-loader.js', 'gmw-adapter.js', 'address-autocomplete.js']) {
		const filename = path.join(directory, name);
		modules.set(filename, new vm.SourceTextModule(readFileSync(filename, 'utf8'), { context, identifier: filename }));
	}
	const adapter = modules.get(path.join(directory, 'gmw-adapter.js'));
	const entry = modules.get(path.join(directory, 'gmw-autocomplete.js'));
	await entry.link((specifier, owner) => modules.get(path.resolve(path.dirname(owner.identifier), specifier)));
	await entry.evaluate();
	const service = modules.get(path.join(directory, 'address-autocomplete.js')).namespace.AddressAutocomplete;
	// UI construction belongs to browser acceptance after wiring. Retain actual
	// request, details, selection, option, Google event and destroy implementations.
	service.prototype.init = function () {
		this.initializeOptions();
		this.container = { style: { display: 'none' }, querySelector: () => null, removeEventListener() {} };
		this.closeHandler = () => {};
		this.refreshAutocompleteToken(this.options);
	};
	const exports = adapter.namespace;
	google.maps.places.Autocomplete = exports.GMWAddressAutocomplete;
	context.GMWAutocomplete = entry.namespace;
	return { input, document, google, GMW, state, context, service, entry: entry.namespace, ...exports };
}

function place(overrides = {}) {
	return {
		id: 'new-id', formattedAddress: 'Selected address', location: { lat: () => 0, lng: () => 0 },
		addressComponents: [{ longText: 'United States', shortText: 'US', types: ['country', 'political'] }],
		async fetchFields() {}, ...overrides,
	};
}

function json(value) { return JSON.parse(JSON.stringify(value)); }

for (const preference of ['1', undefined]) {
	test('legacy widget binds synchronously to both inputs with preference ' + preference, async () => {
		const f = await fixture();
		f.context.gmwVars.googleLegacyPlaces = preference;
		delete f.context.GMWAutocomplete;
		const widgets = [];
		f.google.maps.places.Autocomplete = class {
			constructor(input, options) {
				assert.equal(input, f.input);
				assert.deepEqual(json(options.fields), ['address_component', 'formatted_address', 'geometry']);
				widgets.push(this);
			}
			getPlace() { return {}; }
		};
		f.context.this_form = {};
		method(core, 'address_autocomplete : function( field_id , fieldData )', f.context)('address', {});
		method(locationForm, 'addressAutocomplete : function()', f.context)();
		assert.equal(widgets.length, 2);
		f.google.maps.event.trigger(widgets[0], 'place_changed');
		assert.equal(f.state.actions[0].args[1], widgets[0]);
		assert.doesNotThrow(() => f.google.maps.event.trigger(widgets[1], 'place_changed'));
		assert.equal(f.state.newRequests, 0);
	});
}

test('filtered options translate without mutation or leaking widget fields', async () => {
	const f = await fixture();
	const bounds = { north: 10, south: 0, east: 10, west: 0 };
	const options = { componentRestrictions: { country: ['US', 'IL'] }, types: ['restaurant'], bounds, strictBounds: true, fields: ['geometry'] };
	const before = JSON.stringify(options);
	const request = f.buildGMWAutocompleteOptions(options, f.GMW.options.general);
	assert.equal(JSON.stringify(options), before);
	assert.equal(request.locationRestriction, bounds);
	assert.equal(request.locationBias, null);
	assert.equal(request.language, 'he');
	assert.equal(request.region, 'il');
	assert.deepEqual(json(request.includedRegionCodes), ['US', 'IL']);
	assert.deepEqual(json(request.includedPrimaryTypes), ['restaurant']);
	assert.equal(request.fields, undefined);
	assert.equal(f.buildGMWAutocompleteOptions({ bounds }).locationBias, bounds);
	assert.equal(f.buildGMWAutocompleteOptions({}).language, undefined);
});

test('field aliases preserve geometry, viewport and optional GMW metadata', async () => {
	const f = await fixture();
	assert.deepEqual(json(f.buildGMWPlaceFields()), ['formattedAddress', 'addressComponents', 'location', 'viewport']);
	assert.deepEqual(json(f.buildGMWPlaceFields(['address_components', 'place_id', 'name', 'plus_code', 'types', 'adr_address'])),
		['formattedAddress', 'addressComponents', 'id', 'displayName', 'plusCode', 'types', 'adrFormatAddress']);
});

test('new Place becomes a legacy result with zero coordinates and unchanged references', async () => {
	const f = await fixture();
	const selected = place({ viewport: {}, displayName: 'Name', plusCode: { globalCode: 'A', compoundCode: 'B' }, types: ['street_address'] });
	const result = f.normalizeGMWPlace(selected);
	assert.equal(result.place_id, 'new-id');
	assert.equal(result.formatted_address, 'Selected address');
	assert.equal(result.geometry.location, selected.location);
	assert.equal(result.geometry.viewport, selected.viewport);
	assert.equal(result.geometry.location.lat(), 0);
	assert.deepEqual(json(result.address_components), [{ long_name: 'United States', short_name: 'US', types: ['country', 'political'] }]);
	assert.deepEqual(json(result.plus_code), { global_code: 'A', compound_code: 'B' });
	assert.equal(result.name, 'Name');
	assert.equal(result.location, undefined);
	assert.equal(selected.formatted_address, undefined);
	assert.equal(f.normalizeGMWPlace({ formattedAddress: 'No coordinates' }).geometry, undefined);
});

test('legacy result retains metadata and omits internal provider references', async () => {
	const f = await fixture();
	const original = { formatted_address: 'Legacy', address_components: [], geometry: { location: { lat: () => 0, lng: () => 0 } }, place_id: 'id', rating: 0, html_attributions: ['Attribution'], adapter: {}, prediction: {} };
	const result = f.normalizeGMWPlace(original);
	assert.equal(result.geometry, original.geometry);
	assert.equal(result.address_components, original.address_components);
	assert.equal(result.rating, 0);
	assert.equal(result.html_attributions, original.html_attributions);
	assert.equal(result.adapter, undefined);
	assert.equal(result.prediction, undefined);
	assert(original.adapter);
});

test('unchanged general callback preserves filter/action arguments and update order', async () => {
	const f = await fixture();
	f.state.filter = options => ({ ...options, types: ['restaurant'] });
	method(core, 'address_autocomplete : function( field_id , fieldData )', f.context)('address', { autocomplete_countries: 'US,IL', autocomplete_types: 'geocode' });
	await new Promise(setImmediate);
	const adapter = f.state.filters[0];
	assert.equal(adapter.name, 'gmw_address_autocomplete_options');
	assert.equal(adapter.args[0], 'address');
	assert.equal(adapter.args[1], f.input);
	assert.equal(adapter.args[2], f.GMW);
	// Capture the handle through the same Google listener interface as GMW uses.
	let handle;
	const originalAdd = f.google.maps.event.addListener;
	// Reinitialize once through the original method to retain its actual closure.
	f.google.maps.event.addListener = (instance, ...args) => { handle = instance; return originalAdd(instance, ...args); };
	method(core, 'address_autocomplete : function( field_id , fieldData )', f.context)('address', { autocomplete_countries: 'US,IL' });
	await new Promise(setImmediate);
	assert.deepEqual(json(handle.options.includedPrimaryTypes), ['restaurant']);
	assert.equal(handle.options.language, 'he');
	assert.equal(f.input.value, 'Saved address');
	await handle.handlePlaceSelection(place({ addressComponents: [{ longText: 'United States', shortText: 'US', types: ['country'] }] }));
	assert.equal(f.state.actions.length, 1);
	const action = f.state.actions[0];
	assert.equal(action.name, 'gmw_address_autocomplete_place_changed');
	assert.equal(action.args.length, 5);
	assert.equal(action.args[0], handle.getPlace());
	assert.equal(action.args[1], handle);
	assert.equal(action.args[2], 'address');
	assert.equal(action.args[3], f.input);
	assert.deepEqual(json(action.args[4].types), ['restaurant']);
	assert.equal(action.valuesBefore['.gmw-lat'], undefined);
	assert.equal(f.state.values['.gmw-lat'], '0.000000');
	assert.equal(f.state.values['.gmw-lng'], '0.000000');
	assert.equal(f.state.values['.gmw-country'], 'US');
	assert.equal(f.state.properties['.gmw-country:disabled'], false);
	assert.deepEqual(f.state.errors, []);
});

test('unchanged state/country population still receives legacy component names', async () => {
	const f = await fixture();
	let handle;
	const add = f.google.maps.event.addListener;
	f.google.maps.event.addListener = (instance, ...args) => { handle = instance; return add(instance, ...args); };
	method(core, 'address_autocomplete : function( field_id , fieldData )', f.context)('address', {});
	await new Promise(setImmediate);
	await handle.handlePlaceSelection(place({ addressComponents: [
		{ longText: 'California', shortText: 'CA', types: ['administrative_area_level_1'] },
		{ longText: 'United States', shortText: 'US', types: ['country'] },
	] }));
	assert.equal(f.state.values['.gmw-state'], 'California');
	assert.equal(f.state.values['.gmw-country'], 'US');
	handle.destroy();
});

test('unchanged Location Form callback preserves its filter, hook and formatter', async () => {
	const f = await fixture();
	let handle;
	const add = f.google.maps.event.addListener;
	f.google.maps.event.addListener = (instance, ...args) => { handle = instance; return add(instance, ...args); };
	const form = { location_fields: { address: { id: 'address' } }, get_address_fields(...args) { f.state.updates.push(args); } };
	f.context.this_form = form;
	f.context.GMW_Geocoders = { google_maps: { getLocationFields: method(core, 'getLocationFields : function( result )', f.context) } };
	method(locationForm, 'addressAutocomplete : function()', f.context)();
	await new Promise(setImmediate);
	assert.equal(f.state.filters[0].name, 'gmw_lf_address_autocomplete_options');
	assert.equal(f.state.filters[0].args[0], 'address');
	assert.equal(f.state.filters[0].args[1], form);
	await handle.handlePlaceSelection(place());
	const action = f.state.actions[0];
	assert.equal(action.name, 'gmw_lf_autocomplete_place_changed');
	assert.equal(action.args.length, 2);
	assert.equal(action.args[0], handle.getPlace());
	assert.equal(action.args[1], form);
	assert.equal(f.state.values['.group_coordinates.latitude'], 0);
	assert.equal(f.state.values['.group_coordinates.longitude'], 0);
	assert.equal(f.state.updates[0][0].country_code, 'US');
	assert.equal(f.state.updates[0][0].place_id, 'new-id');
	assert.equal(f.state.updates[0][1], handle.getPlace());
	assert.equal(f.state.updates[0][2], false);
	assert.deepEqual(f.state.errors, []);
	handle.destroy();
});

test('option setters retain session and support ordinary types without dropping them', async () => {
	const f = await fixture();
	const original = { types: ['geocode'], componentRestrictions: { country: 'US' } };
	const handle = new f.GMWAddressAutocomplete(f.input, original);
	const token = handle.options.sessionToken;
	handle.setTypes(['restaurant', 'address']);
	assert.deepEqual(json(handle.options.includedPrimaryTypes), ['restaurant', 'street_address']);
	handle.setComponentRestrictions({ country: ['IL'] });
	handle.setFields(['name', 'place_id']);
	handle.setOptions({ strictBounds: true });
	const bounds = { south: 0, west: 0, north: 10, east: 10 };
	handle.setBounds(bounds);
	assert.equal(handle.getBounds(), bounds);
	assert.equal(handle.options.locationRestriction, bounds);
	assert.equal(handle.options.locationBias, null);
	assert.equal(handle.options.sessionToken, token);
	assert.deepEqual(json(handle.options.includedRegionCodes), ['IL']);
	assert.deepEqual(json(original.types), ['geocode']);
	assert.equal(original.componentRestrictions.country, 'US');
	handle.destroy();
});

test('existing general hook mutations still apply before coordinates are populated', async () => {
	const f = await fixture();
	let handle;
	const add = f.google.maps.event.addListener;
	f.google.maps.event.addListener = (instance, ...args) => { handle = instance; return add(instance, ...args); };
	f.state.action = (name, selected) => { selected.geometry.location = { lat: () => 12, lng: () => 34 }; };
	method(core, 'address_autocomplete : function( field_id , fieldData )', f.context)('address', {});
	await new Promise(setImmediate);
	await handle.handlePlaceSelection(place());
	assert.equal(f.state.values['.gmw-lat'], '12.000000');
	assert.equal(f.state.values['.gmw-lng'], '34.000000');
	handle.destroy();
});

test('Location Form keeps its no-geometry guard and does not save an incomplete selection', async () => {
	const f = await fixture();
	let handle;
	const add = f.google.maps.event.addListener;
	f.google.maps.event.addListener = (instance, ...args) => { handle = instance; return add(instance, ...args); };
	f.context.this_form = { location_fields: { address: { id: 'address' } }, get_address_fields() { assert.fail('Unexpected save'); } };
	method(locationForm, 'addressAutocomplete : function()', f.context)();
	await new Promise(setImmediate);
	await handle.handlePlaceSelection(place({ location: undefined }));
	assert.equal(f.state.actions.length, 0);
	assert.deepEqual(f.state.values, {});
	assert.deepEqual(f.state.errors, []);
	handle.destroy();
});

test('failed initialization releases the selection listener and permits retry', async () => {
	const f = await fixture();
	const initialize = f.service.prototype.init;
	f.service.prototype.init = function () { initialize.call(this); throw new Error('Places unavailable'); };
	assert.throws(() => new f.GMWAddressAutocomplete(f.input), /Places unavailable/);
	f.service.prototype.init = initialize;
	const handle = new f.GMWAddressAutocomplete(f.input);
	let events = 0;
	handle.addListener('place_changed', () => events++);
	await handle.handlePlaceSelection(place());
	assert.equal(events, 1);
	assert.deepEqual(f.state.errors, []);
	handle.destroy();
});

test('denied New requests never switch either field to Legacy', async () => {
	const f = await fixture();
	const denied = { code: 'PERMISSION_DENIED', message: 'Places API (New) is disabled' };
	f.state.newError = denied;
	const other = Object.assign(new EventTarget(), { value: 'Boston', isConnected: true });
	const fields = [new f.GMWAddressAutocomplete(f.input), new f.GMWAddressAutocomplete(other)];
	await Promise.all(fields.map(field => field.requestAutocompleteSuggestions({ target: field.inputElement })));
	assert.equal(f.state.newRequests, 2);
	assert.deepEqual(f.state.errors.map(args => args[1]), [denied, denied]);
	assert.equal(f.state.legacyRequests.length, 0);
	assert.equal(f.state.detailRequests.length, 0);
	f.state.newError = null;
	await fields[0].requestAutocompleteSuggestions({ target: f.input });
	assert.equal(f.state.newRequests, 3);
	assert.equal(f.state.errors.length, 2);
	fields.forEach(field => field.destroy());
});

test('quota failure stays on New and does not trigger the legacy service', async () => {
	const f = await fixture();
	f.state.newError = { code: 'OVER_QUERY_LIMIT', message: 'Quota exceeded' };
	const handle = new f.GMWAddressAutocomplete(f.input);
	await assert.rejects(handle.fetchPlacesNewSuggestions(), error => error === f.state.newError);
	assert.equal(f.state.legacyRequests.length, 0);
	handle.destroy();
});

test('rebinding destroys the old handle and invalidates its pending place selection', async () => {
	const f = await fixture();
	const first = new f.GMWAddressAutocomplete(f.input);
	let oldEvents = 0;
	first.addListener('place_changed', () => oldEvents++);
	let finish;
	const pending = first.handlePlaceSelection(place({ fetchFields: () => new Promise(resolve => { finish = resolve; }) }));
	const second = new f.GMWAddressAutocomplete(f.input);
	finish();
	await pending;
	assert.equal(first._destroyed, true);
	assert.equal(oldEvents, 0);
	assert.equal(f.input.value, 'Saved address');
	let newEvents = 0;
	second.addListener('place_changed', () => newEvents++);
	await second.handlePlaceSelection(place());
	assert.equal(newEvents, 1);
	assert.deepEqual(f.state.errors, []);
	second.destroy();
	second.destroy();
});

test('readiness waits for real imported classes and only binds the latest request', async () => {
	const f = await fixture();
	const token = f.google.maps.places.AutocompleteSessionToken;
	delete f.google.maps.places.AutocompleteSessionToken;
	let ready;
	const imports = [];
	const pending = new Promise(resolve => { ready = resolve; });
	f.google.maps.importLibrary = name => { imports.push(name); return pending; };
	const first = f.entry.create(f.input, {});
	const second = f.entry.create(f.input, { types: ['restaurant'] });
	assert.equal(f.input.value, 'Saved address');
	f.google.maps.places.AutocompleteSessionToken = token;
	ready();
	assert.equal(await first, null);
	const handle = await second;
	assert.deepEqual(imports, ['core', 'places']);
	assert.deepEqual(json(handle.options.includedPrimaryTypes), ['restaurant']);
	handle.destroy();
});

test('stalled imports time out without binding and a subsequent attempt can recover', async () => {
	const f = await fixture();
	let now = 0;
	f.context.Date = class extends Date { static now() { return now; } };
	f.google.maps.importLibrary = () => new Promise(() => {});
	const pending = f.entry.create(f.input, {});
	now = 16000;
	await assert.rejects(pending, /did not become available/);
	f.google.maps.importLibrary = () => Promise.resolve();
	const handle = await f.entry.create(f.input, {});
	assert.equal(handle.getPlace().place_id, undefined);
	handle.destroy();
});

test('plain Enter retains native GMW submission, including an empty optional address', async () => {
	const f = await fixture();
	const handle = new f.GMWAddressAutocomplete(f.input);
	for (const value of ['Typed address', '']) {
		f.input.value = value;
		handle.container.style.display = '';
		const event = new Event('keydown', { cancelable: true });
		Object.defineProperty(event, 'key', { value: 'Enter' });
		handle.preventSubmitOnEnter(event);
		assert.equal(event.defaultPrevented, false);
		assert.equal(handle.container.style.display, 'none');
	}
	handle.destroy();
});

test('Enter suppresses submission while selecting a suggestion or waiting for its details', async () => {
	const f = await fixture();
	const handle = new f.GMWAddressAutocomplete(f.input);
	function pressEnter() {
		const event = new Event('keydown', { cancelable: true });
		Object.defineProperty(event, 'key', { value: 'Enter' });
		handle.preventSubmitOnEnter(event);
		assert.equal(event.defaultPrevented, true);
	}
	handle.container.querySelector = () => ({});
	pressEnter();
	handle.container.querySelector = () => null;
	const pending = handle.handlePlaceSelection(place());
	pressEnter();
	await pending;
	handle.destroy();
});

/** Let the test choose the order in which Google returns place details. */
function delayedPlace(id) {
	const requests = [];
	const prediction = {
		placeId: id,
		text: id,
		toPlace() {
			return place({
				id,
				formattedAddress: id,
				fetchFields: () => new Promise((resolve, reject) => requests.push({ resolve, reject })),
			});
		},
	};
	return { prediction, requests };
}

test('repeated Enter and click on one pending prediction fetch and announce it once', async () => {
	const f = await fixture();
	const handle = new f.GMWAddressAutocomplete(f.input);
	const { prediction, requests } = delayedPlace('Maine');
	let completed = 0;
	let changes = 0;
	const pending = [];
	const item = {
		classList: { add() {}, remove() {} },
		click() {
			pending.push(handle.handlePlaceSelection(prediction.toPlace(), prediction, handle.selectionContextId));
		},
	};
	handle.addListener('place_changed', () => completed++);
	f.input.addEventListener('change', () => changes++);
	handle.container.querySelector = () => item;
	handle.setupEventListeners();
	handle.addKeyboardNavigation({ querySelectorAll: () => [item] });
	for (const key of ['ArrowDown', 'Enter', 'Enter']) {
		const event = Object.assign(new Event('keydown', { cancelable: true }), { key });
		f.input.dispatchEvent(event);
		assert.equal(event.defaultPrevented, true);
	}
	item.click();
	assert.equal(requests.length, 1);
	requests[0].resolve();
	await Promise.all(pending);
	assert.equal(completed, 1);
	assert.equal(changes, 1);
	handle.destroy();
});

for (const newerFirst of [true, false]) {
	test('only the latest choice completes without retyping, newer first = ' + newerFirst, async () => {
		const f = await fixture();
		const handle = new f.GMWAddressAutocomplete(f.input);
		const older = delayedPlace('Maine');
		const newer = delayedPlace('Oregon');
		const completed = [];
		handle.addListener('place_changed', () => completed.push(f.input.value));
		const first = handle.handlePlaceSelection(older.prediction.toPlace(), older.prediction);
		const second = handle.handlePlaceSelection(newer.prediction.toPlace(), newer.prediction);
		if (newerFirst) {
			newer.requests[0].resolve();
			await second;
			assert.equal(f.entry.isSelecting(f.input), false);
		} else {
			older.requests[0].resolve();
			await first;
			assert.equal(f.entry.isSelecting(f.input), true);
			assert.deepEqual(completed, []);
		}
		older.requests[0].resolve();
		newer.requests[0].resolve();
		await Promise.all([first, second]);
		assert.deepEqual(completed, ['Oregon']);
		assert.equal(f.input.value, 'Oregon');
		assert.equal(f.entry.isSelecting(f.input), false);
		handle.destroy();
	});
}

test('editing or clearing invalidates details immediately and allows the same choice again', async () => {
	const f = await fixture();
	const handle = new f.GMWAddressAutocomplete(f.input);
	handle.container.addEventListener = () => {};
	handle.bindAutocompleteEvents();
	for (const value of ['Edited', '']) {
		const { prediction, requests } = delayedPlace('Maine');
		const first = handle.handlePlaceSelection(prediction.toPlace(), prediction);
		f.input.value = value;
		f.input.dispatchEvent(new Event('input'));
		assert.equal(f.entry.isSelecting(f.input), false);
		const retry = handle.handlePlaceSelection(prediction.toPlace(), prediction);
		requests[0].resolve();
		await first;
		assert.equal(f.input.value, value);
		assert.equal(f.entry.isSelecting(f.input), true);
		requests[1].resolve();
		await retry;
		assert.equal(f.input.value, 'Maine');
	}
	handle.destroy();
});

test('a failed selection can be retried and does not affect the same choice in another input', async () => {
	const f = await fixture();
	const first = new f.GMWAddressAutocomplete(f.input);
	const other = Object.assign(new EventTarget(), { isConnected: true, value: '' });
	const second = new f.GMWAddressAutocomplete(other);
	const { prediction, requests } = delayedPlace('Maine');
	const failed = first.handlePlaceSelection(prediction.toPlace(), prediction);
	const independent = second.handlePlaceSelection(prediction.toPlace(), prediction);
	requests[0].reject(new Error('Details unavailable'));
	await failed;
	assert.equal(f.entry.isSelecting(f.input), false);
	assert.equal(f.entry.isSelecting(other), true);
	const retry = first.handlePlaceSelection(prediction.toPlace(), prediction);
	requests[1].resolve();
	requests[2].resolve();
	await Promise.all([independent, retry]);
	assert.equal(f.input.value, 'Maine');
	assert.equal(other.value, 'Maine');
	first.destroy();
	second.destroy();
});

test('selection announces one change and only suppresses the matching native duplicate', async () => {
	const f = await fixture();
	const handle = new f.GMWAddressAutocomplete(f.input);
	handle.setupEventListeners();
	let changes = 0;
	f.input.addEventListener('change', () => changes++);
	await handle.handlePlaceSelection(place());
	assert.equal(changes, 1);
	assert.equal(handle.selectionChangeValue, f.input.value);

	// A programmatic change remains available to integrations.
	f.input.dispatchEvent(new Event('change', { bubbles: true }));
	assert.equal(changes, 2);
	assert.equal(handle.selectionChangeValue, f.input.value);

	// Trusted browser events cannot be constructed in Node. Exercise the real
	// guard directly here; real selection/blur ordering is verified in-browser.
	let stopped = false;
	handle.preventDuplicateSelectionChange({ isTrusted: true, stopImmediatePropagation() { stopped = true; } });
	assert.equal(stopped, true);
	assert.equal(handle.selectionChangeValue, null);
	stopped = false;
	handle.preventDuplicateSelectionChange({ isTrusted: true, stopImmediatePropagation() { stopped = true; } });
	assert.equal(stopped, false);

	handle.selectionChangeValue = 'Previous';
	f.input.value = 'Different';
	handle.preventDuplicateSelectionChange({ isTrusted: true, stopImmediatePropagation() { stopped = true; } });
	assert.equal(stopped, false);
	assert.equal(handle.selectionChangeValue, null);
	handle.destroy();
});

test('editing clears the selection record even when the same address is retyped', async () => {
	const f = await fixture();
	const handle = new f.GMWAddressAutocomplete(f.input);
	handle.container.addEventListener = () => {};
	handle.bindAutocompleteEvents();
	await handle.handlePlaceSelection(place());
	const selected = f.input.value;
	assert.equal(handle.selectionChangeValue, selected);
	f.input.value = 'Edited';
	f.input.dispatchEvent(new Event('input'));
	f.input.value = selected;
	f.input.dispatchEvent(new Event('input'));
	assert.equal(handle.selectionChangeValue, null);
	let stopped = false;
	handle.preventDuplicateSelectionChange({ isTrusted: true, stopImmediatePropagation() { stopped = true; } });
	assert.equal(stopped, false);
	handle.destroy();
});

test('selection records are per input and reset with interaction state', async () => {
	const f = await fixture();
	const first = new f.GMWAddressAutocomplete(f.input);
	const other = new EventTarget();
	Object.assign(other, { id: 'other', value: '', isConnected: true });
	const second = new f.GMWAddressAutocomplete(other);
	await first.handlePlaceSelection(place());
	await second.handlePlaceSelection(place({ formattedAddress: 'Second address' }));
	first.preventDuplicateSelectionChange({ isTrusted: true, stopImmediatePropagation() {} });
	assert.equal(first.selectionChangeValue, null);
	assert.equal(second.selectionChangeValue, 'Second address');
	second.resetInteractionState();
	assert.equal(second.selectionChangeValue, null);
	first.destroy();
	second.destroy();
});

test('reinitialization replaces the capture listener and destruction removes it', async () => {
	const f = await fixture();
	const added = [];
	const removed = [];
	const add = f.input.addEventListener.bind(f.input);
	const remove = f.input.removeEventListener.bind(f.input);
	f.input.addEventListener = (type, handler, options) => { added.push({ type, handler, options }); add(type, handler, options); };
	f.input.removeEventListener = (type, handler, options) => { removed.push({ type, handler, options }); remove(type, handler, options); };
	const handle = new f.GMWAddressAutocomplete(f.input);
	handle.setupEventListeners();
	const first = handle._selectionChangeHandler;
	handle.setupEventListeners();
	const second = handle._selectionChangeHandler;
	assert.notEqual(first, second);
	assert(added.some(entry => entry.type === 'change' && entry.handler === second && entry.options === true));
	assert(removed.some(entry => entry.type === 'change' && entry.handler === first && entry.options === true));
	handle.destroy();
	assert(removed.some(entry => entry.type === 'change' && entry.handler === second && entry.options === true));
	assert.equal(handle._selectionChangeHandler, null);
	assert.equal(handle.selectionChangeValue, null);
});

test('pending details block search only in the owning form, before submission state changes', async () => {
	const f = await fixture();
	const handle = new f.GMWAddressAutocomplete(f.input);
	const { prediction, requests } = delayedPlace('Maine');
	const form = { find: () => ({ toArray: () => [f.input] }) };
	const other = { find: () => ({ toArray: () => [new EventTarget()] }) };
	const event = new Event('submit', { cancelable: true });
	f.GMW.has_pending_address = method(core, 'has_pending_address : function(', f.context);
	const submit = method(core, 'form_submission : function( form, event )', f.context);
	handle.container.style.display = '';
	handle.container.querySelector = () => ({});
	assert.equal(f.entry.isSelecting(f.input), true);
	assert.equal(f.GMW.has_pending_address(form), false);
	const pending = handle.handlePlaceSelection(prediction.toPlace(), prediction);
	handle.clearSuggestions();
	assert.equal(f.input.ariaBusy, 'true');
	assert.equal(f.GMW.has_pending_address(other), false);
	assert.equal(submit(form, event), false);
	assert.equal(event.defaultPrevented, true);
	requests[0].resolve();
	await pending;
	assert.equal(f.GMW.has_pending_address(form), false);
	assert.equal(f.input.ariaBusy, undefined);
	handle.destroy();
});

test('Location Form waits before the host submission override and does not replay a blocked action', async () => {
	const f = await fixture();
	const handle = new f.GMWAddressAutocomplete(f.input);
	const { prediction, requests } = delayedPlace('Maine');
	let submit;
	const form = {
		on(name, callback) { assert.equal(name, 'submit'); submit = callback; },
		find: () => ({ toArray: () => [f.input] }),
	};
	f.context.this_form = { vars: { form_element: form } };
	f.context.jQuery = element => element;
	f.GMW.has_pending_address = method(core, 'has_pending_address : function(', f.context);
	f.state.filter = () => true;
	method(locationForm, 'init_actions : function()', f.context)();
	const pending = handle.handlePlaceSelection(prediction.toPlace(), prediction);
	assert.equal(submit.call(form), false);
	requests[0].resolve();
	await pending;
	assert.equal(f.state.filters.length, 0);
	assert.equal(submit.call(form), true);
	assert.equal(f.state.filters.length, 1);
	handle.destroy();
});

test('a delayed AJAX save checks for a new selection before serializing location data', async () => {
	const f = await fixture();
	const handle = new f.GMWAddressAutocomplete(f.input);
	const form = { find: () => ({ toArray: () => [f.input] }) };
	f.context.this_form = { vars: { form_element: form } };
	f.context.jQuery = element => element;
	f.GMW.has_pending_address = method(core, 'has_pending_address : function(', f.context);
	const save = method(locationForm, 'save_location : function()', f.context);
	const pending = handle.handlePlaceSelection(place());
	assert.equal(save(), false);
	await pending;
	assert.equal(f.entry.isPending(f.input), false);
	handle.destroy();
});

test('busy state follows the newest request and recovers on failure, edit, option change and teardown', async () => {
	const f = await fixture();
	const handle = new f.GMWAddressAutocomplete(f.input);
	handle.container.addEventListener = () => {};
	handle.bindAutocompleteEvents();
	f.input.ariaBusy = 'false';
	for (const action of ['reject', 'edit', 'options', 'destroy']) {
		const old = delayedPlace('Maine');
		const latest = delayedPlace('Oregon');
		const first = handle.handlePlaceSelection(old.prediction.toPlace(), old.prediction);
		const second = handle.handlePlaceSelection(latest.prediction.toPlace(), latest.prediction);
		old.requests[0].resolve();
		await first;
		assert.equal(f.entry.isPending(f.input), true);
		assert.equal(f.input.ariaBusy, 'true');
		if (action === 'reject') {
			latest.requests[0].reject(new Error('Unavailable'));
		} else {
			if (action === 'edit') f.input.dispatchEvent(new Event('input'));
			if (action === 'options') handle.setOptions({});
			if (action === 'destroy') handle.destroy();
			assert.equal(f.entry.isPending(f.input), false);
			latest.requests[0].resolve();
		}
		await second;
		assert.equal(f.input.ariaBusy, 'false');
		assert.equal(f.entry.isPending(f.input), false);
	}
});

test('legacy and unbound forms do not depend on the New Places bundle', async () => {
	const f = await fixture();
	const check = method(core, 'has_pending_address : function(', f.context);
	f.context.GMWAutocomplete = undefined;
	assert.equal(check({}), false);
	f.context.gmwVars.googleLegacyPlaces = '1';
	f.context.GMWAutocomplete = f.entry;
	assert.equal(check({}), false);
});

function bindLocationEnter(f, { marked = true, dropdown } = {}) {
	let keydown;
	let confirmations = 0;
	f.context.this_form = {
		wrapper_element: '.form',
		location_fields: { address: { id: f.input.id } },
		action_fields: { submit_location: { id: 'save' }, confirm_location: { id: 'confirm' }, delete_location: { id: 'delete' } },
		confirm_location() { confirmations++; },
	};
	f.context.jQuery = target => ({
		length: target === '#' + f.input.id ? 1 : 0,
		keypress() {},
		on(event, handler) {
			assert.equal(event, 'keydown');
			keydown = handler;
		},
		hasClass: name => marked && name === 'gmw-lf-address-autocomplete',
		css: () => dropdown,
	});
	method(locationForm, 'action_buttons : function()', f.context)();
	return (which = 13) => {
		keydown.call(f.input, { which });
		return confirmations;
	};
}

test('Location Form Enter confirms a manual Leaflet address without the New Places adapter', async () => {
	const f = await fixture();
	Object.assign(f.context.gmwVars, { mapsProvider: 'leaflet', geocodingProvider: 'nominatim' });
	delete f.context.GMWAutocomplete;
	const press = bindLocationEnter(f);
	assert.equal(press(65), 0);
	assert.equal(press(), 1);
	assert.equal(f.context.this_form.fields_changed_status, 1);
	f.context.GMWAutocomplete = {};
	assert.equal(press(), 2);
});

test('Location Form Enter waits for a missing Google adapter only on autocomplete fields', async () => {
	const f = await fixture();
	Object.assign(f.context.gmwVars, { mapsProvider: 'leaflet', geocodingProvider: 'google_maps' });
	delete f.context.GMWAutocomplete;
	const press = bindLocationEnter(f);
	assert.equal(press(), 0);
	f.context.GMWAutocomplete = {};
	assert.equal(press(), 0);
	Object.assign(f.context.gmwVars, { mapsProvider: 'google_maps', geocodingProvider: 'nominatim' });
	assert.equal(press(), 0);
	assert.equal(bindLocationEnter(f, { marked: false })(), 1);
});

test('Location Form Legacy Enter confirms only with a hidden dropdown', async () => {
	const f = await fixture();
	f.context.gmwVars.googleLegacyPlaces = '1';
	delete f.context.GMWAutocomplete;
	assert.equal(bindLocationEnter(f)(), 0);
	assert.equal(bindLocationEnter(f, { dropdown: 'block' })(), 0);
	assert.equal(bindLocationEnter(f, { dropdown: 'none' })(), 1);
});

test('Location Form selection detection covers pending details and visible suggestions', async () => {
	const f = await fixture();
	Object.assign(f.context.gmwVars, { mapsProvider: 'leaflet', geocodingProvider: 'google_maps' });
	const handle = new f.GMWAddressAutocomplete(f.input);
	const press = bindLocationEnter(f);
	assert.equal(f.entry.isSelecting(f.input), false);
	let ready;
	const pending = handle.handlePlaceSelection(place({ fetchFields: () => new Promise(resolve => { ready = resolve; }) }));
	assert.equal(f.entry.isSelecting(f.input), true);
	assert.equal(press(), 0);
	assert.equal(press(), 0);
	ready();
	await pending;
	assert.equal(f.entry.isSelecting(f.input), false);
	assert.equal(press(), 1);
	handle.container.style.display = '';
	handle.container.querySelector = () => ({});
	assert.equal(f.entry.isSelecting(f.input), true);
	assert.equal(press(), 1);
	handle.destroy();
	assert.equal(f.entry.isSelecting(f.input), false);
});
