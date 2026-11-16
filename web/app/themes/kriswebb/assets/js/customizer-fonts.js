/**
 * Customizer font pickers (see app/Theme/FontControl.php).
 *
 * Choosing a font asks the server to download it from Google Fonts once. Only when that has
 * worked are the settings changed, which reloads the preview with the font in place. If it
 * fails the picker goes back to the previous font and says why. The weight picker lists the
 * weights the chosen font has; when the chosen weight is not among them the closest is used.
 *
 * Plain script, not built: the Customizer pane loads it as a classic script.
 */
( function ( api, apiFetch, text ) {
	const route = '/kriswebb/v1/fonts';

	function closest( wanted, weights ) {
		return weights.reduce( function ( best, weight ) {
			return Math.abs( weight - wanted ) < Math.abs( best - wanted )
				? weight
				: best;
		}, weights[ 0 ] );
	}

	api.bind( 'ready', function () {
		document
			.querySelectorAll( 'select[data-kriswebb-font]' )
			.forEach( function ( select ) {
				const setting = api( select.dataset.kriswebbFont );
				const weightSelect = document.getElementById(
					select.id + '-weight'
				);
				const weightSetting = api( weightSelect.dataset.kriswebbWeight );
				const status = document.getElementById( select.id + '-status' );

				// The weights of each font seen so far (family => numbers).
				const known = {
					'': text.systemWeights.map( function ( weight ) {
						return weight.value;
					} ),
				};
				let current = setting.get();
				known[ current ] = Array.from( weightSelect.options ).map(
					function ( option ) {
						return Number( option.value );
					}
				);
				select.value = current;

				function showWeights( weights ) {
					const wanted =
						Number( weightSetting.get() ) ||
						text.defaults[ weightSelect.dataset.kriswebbWeight ];
					const best = closest( wanted, weights );
					weightSelect.replaceChildren(
						...weights.map( function ( weight ) {
							return new Option( text.labels[ weight ], weight );
						} )
					);
					weightSelect.value = best;
					if ( best !== wanted ) {
						weightSetting.set( best );
					}
				}

				// Follows changes made elsewhere (discarding changes, for example).
				setting.bind( function ( value ) {
					current = value;
					select.value = value;
					if ( known[ value ] ) {
						showWeights( known[ value ] );
					} else {
						apiFetch( {
							path: route,
							method: 'POST',
							data: { family: value },
						} ).then( function ( result ) {
							known[ value ] = result.weights;
							showWeights( result.weights );
						} );
					}
				} );
				weightSetting.bind( function ( value ) {
					weightSelect.value = String( value );
				} );

				weightSelect.addEventListener( 'change', function () {
					weightSetting.set( Number( weightSelect.value ) );
				} );

				select.addEventListener( 'change', async function () {
					const family = select.value;
					status.textContent = '';

					if ( ! family ) {
						showWeights( known[ '' ] );
						setting.set( '' );
						return;
					}

					select.disabled = true;
					weightSelect.disabled = true;
					status.textContent = text.downloading;
					try {
						const result = await apiFetch( {
							path: route,
							method: 'POST',
							data: { family },
						} );
						known[ family ] = result.weights;
						showWeights( result.weights );
						setting.set( family );
						status.textContent = text.ready;
					} catch ( error ) {
						select.value = current;
						status.textContent =
							error && error.message ? error.message : text.failed;
					} finally {
						select.disabled = false;
						weightSelect.disabled = false;
						select.focus();
					}
				} );
			} );
	} );
} )( wp.customize, wp.apiFetch, window.kriswebbFonts );
