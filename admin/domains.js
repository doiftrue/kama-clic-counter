document.addEventListener( 'DOMContentLoaded', function() {
	document.addEventListener( 'submit', updateDomain );

	function updateDomain( event ) {
		const form = event.target;
		if( ! form.matches( '.domain_form_js' ) ){
			return;
		}

		event.preventDefault();
		const button = event.submitter;
		const buttons = form.querySelectorAll( 'button' );
		buttons.forEach( item => item.disabled = true );
		const data = new URLSearchParams( {
			action: 'kcc_approve_domain',
			domain_decision: button.value,
			domain_status: form.elements.domain_status.value,
			domain_page: form.elements.domain_page.value,
			nonce: form.elements._wpnonce.value,
		} );

		fetch( ajaxurl, { method: 'POST', body: data, credentials: 'same-origin' } )
			.then( response => response.json() )
			.then( response => {
				if( ! response.success ){
					throw new Error( response.data || form.dataset.error );
				}
				const html = new DOMParser().parseFromString( response.data.html, 'text/html' );
				document.querySelector( '.domain_results_js' ).replaceWith( html.querySelector( '.domain_results_js' ) );
				document.querySelectorAll( '.domain_badge_js' ).forEach( badge => badge.outerHTML = response.data.badge );
			} )
			.catch( error => alert( error.message || form.dataset.error ) )
			.finally( () => buttons.forEach( item => item.disabled = false ) );
	}
} );
