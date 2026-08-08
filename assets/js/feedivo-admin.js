/* Confirmation prompt for the plugin's destructive admin actions.

   ⚠ The prompt lives in a file rather than in an onsubmit attribute: a site
   whose Content-Security-Policy forbids inline scripts skips such a handler
   silently, and because its `return false` never runs the form submits anyway
   — the prompt would look present and guard nothing. */
(function () {
	'use strict';

	document.addEventListener('submit', function (event) {
		var form = event.target;
		if (!form || typeof form.getAttribute !== 'function') {
			return;
		}

		var message = form.getAttribute('data-feedivo-confirm');
		if (message && !window.confirm(message)) {
			event.preventDefault();
		}
	});
})();
