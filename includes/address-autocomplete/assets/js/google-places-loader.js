/**
 * Await the Google API already owned/configured by GEO my WP.
 * Never inject another Maps script or change the site's API key/settings.
 *
 * @author Eyal Fitoussi
 */

let placesPromise;

/**
 * Resolve only when the Google event API and Places session class are ready.
 *
 * @returns {Promise<void>} Existing Google Places readiness.
 */
export function loadGMWGooglePlaces() {
	if (placesPromise) {
		return placesPromise;
	}

	placesPromise = new Promise((resolve, reject) => {
		const deadline = Date.now() + 15000;
		let imports;
		let importsReady = false;
		const poll = () => {
			const maps = globalThis.google?.maps;

			try {
				if (typeof maps?.importLibrary === 'function') {
					if (!imports) {
						imports = Promise.all([maps.importLibrary('core'), maps.importLibrary('places')]);
						imports.then(() => { importsReady = true; }, error => { clearTimeout(timer); reject(error); });
					}

					if (importsReady && maps.event?.trigger && maps.places?.AutocompleteSessionToken) {
						clearTimeout(timer);
						resolve();
						return;
					}
				} else if (maps?.event?.trigger && maps.places?.AutocompleteSessionToken) {
					clearTimeout(timer);
					resolve();
					return;
				}
			} catch (error) {
				clearTimeout(timer);
				reject(error);
				return;
			}

			if (Date.now() >= deadline) {
				reject(new Error('GEO my WP: Google Places did not become available.'));
				return;
			}

			timer = setTimeout(poll, 50);
		};
		let timer;
		poll();
	}).catch(error => {
		placesPromise = undefined;
		throw error;
	});

	return placesPromise;
}
