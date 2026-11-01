document.addEventListener( 'DOMContentLoaded', function() {
	const form = document.querySelector( '.domain_form_js' );
	const selectAll = form.querySelector( '.select_domains_js' );

	selectAll.addEventListener( 'change', selectDomains );
	form.addEventListener( 'change', updateSelectAll );
	form.addEventListener( 'submit', approveDomain );

	function approveDomain( event ) {
		const button = event.submitter;
		if( ! button || ! button.matches( '.allow_domain_js' ) ){
			return;
		}

		event.preventDefault();
		const buttons = form.querySelectorAll( '.allow_domain_js' );
		buttons.forEach( item => item.disabled = true );
		const data = new URLSearchParams( {
			action: 'kcc_approve_domain',
			domain: button.value,
			nonce: form.querySelector( '[name="_wpnonce"]' ).value,
		} );

		fetch( ajaxurl, { method: 'POST', body: data, credentials: 'same-origin' } )
			.then( response => response.json() )
			.then( response => {
				if( ! response.success ) throw new Error( response.data );
				const textarea = document.querySelector( '.allowed_domains_js' );
				const domains = textarea.value.split( /[\s,]+/ );
				if( ! domains.includes( response.data.domain ) ) {
					textarea.value += ( textarea.value.trim() ? '\n' : '' ) + response.data.domain;
				}
				button.closest( 'tr' ).remove();
				updateSelectAll();
			} )
			.catch( error => {
				alert( error.message );
			} )
			.finally( () => {
				buttons.forEach( item => item.disabled = false );
			} );
	}

	function selectDomains() {
		form.querySelectorAll( '.domain_checkbox_js' ).forEach( checkbox => checkbox.checked = selectAll.checked );
	}

	function updateSelectAll() {
		const checkboxes = form.querySelectorAll( '.domain_checkbox_js' );
		const selected = form.querySelectorAll( '.domain_checkbox_js:checked' ).length;
		selectAll.checked = checkboxes.length > 0 && selected === checkboxes.length;
		selectAll.indeterminate = selected > 0 && selected < checkboxes.length;
	}
} );
