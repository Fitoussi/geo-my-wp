/** Build only autocomplete and its two legacy GMW callers. */
const fs = require('node:fs');
const path = require('node:path');
const esbuild = require('esbuild');

function build(root = path.resolve(__dirname, '../..')) {
	esbuild.buildSync({
		entryPoints: [path.join(root, 'includes/address-autocomplete/assets/js/gmw-autocomplete.js')],
		outfile: path.join(root, 'includes/address-autocomplete/assets/js/gmw-autocomplete.min.js'),
		bundle: true,
		format: 'iife',
		globalName: 'GMWAutocomplete',
		target: 'es2018',
		minify: true,
	});

	for (const name of ['assets/js/gmw.core.js', 'includes/location-form/assets/js/gmw.location.form.js']) {
		esbuild.buildSync({
			entryPoints: [path.join(root, name)],
			outfile: path.join(root, name.replace(/\.js$/, '.min.js')),
			target: 'es2018',
			minify: true,
		});
	}

	const css = path.join(root, 'includes/address-autocomplete/assets/css/address-autocomplete.css');
	fs.writeFileSync(css.replace(/\.css$/, '.min.css'), esbuild.transformSync(fs.readFileSync(css, 'utf8'), {
		loader: 'css', minify: true, target: 'es2018',
	}).code);
	console.log('Built contained autocomplete, core and Location Form assets.');
}

module.exports = { build };

if (require.main === module) {
	build();
}
