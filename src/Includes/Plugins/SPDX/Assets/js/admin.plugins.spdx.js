/**
 * SPDX plugin admin entry.
 */

( () => {
	const init = () => {
		const importForm = document.querySelector( 'form[action*="admin-post.php"] input[name="action"][value="projectpress_spdx_import"]' );
		if ( importForm ) {
			const form = importForm.closest( 'form' );
			form?.addEventListener( 'submit', () => {
				const submit = form.querySelector( 'button[type="submit"]' );
				if ( submit ) {
					submit.disabled = true;
					submit.setAttribute( 'aria-busy', 'true' );
					submit.textContent = 'Preparing preview...';
				}
			} );
		}
		const preview = document.querySelector( '.alert-info' );
		if ( preview ) {
			preview.setAttribute( 'aria-live', 'polite' );
		}
		document.querySelectorAll( '.projectpress-admin [href*="spdx_tab="]' ).forEach( ( link ) => {
			link.addEventListener( 'click', () => {
				link.setAttribute( 'aria-current', 'page' );
			} );
		} );
	};

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
