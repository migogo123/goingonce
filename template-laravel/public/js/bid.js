// US21 & US24: sends a manual or auto (proxy) bid to the server (R301) with AJAX,
// without reloading the page, and shows the result to the user.
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('bid-form');

    // if there is no form (visitor, owner, auction closed), do nothing
    if (!form) return;

    // the elements of the form we need
    const input = document.getElementById('bid-amount');
    const hint = document.getElementById('bid-hint');
    const message = document.getElementById('bid-message');
    const button = form.querySelector('button[type="submit"]');
    const proxyCheckbox = document.getElementById('is-proxy');
    const proxyContainer = document.getElementById('proxy-max-container');
    const proxyMaxInput = document.getElementById('bid-max-amount');
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const minIncrement = parseInt(form.dataset.minIncrement, 10);

    // US24: toggle the max auto-bid input visibility when checkbox changes
    if (proxyCheckbox && proxyContainer && proxyMaxInput) {
        proxyCheckbox.addEventListener('change', function () {
            if (proxyCheckbox.checked) {
                proxyContainer.classList.remove('hidden');
                proxyContainer.classList.add('flex');
                proxyMaxInput.required = true;
                if (!proxyMaxInput.value) {
                    proxyMaxInput.value = parseInt(input.value, 10) + minIncrement;
                }
            } else {
                proxyContainer.classList.add('hidden');
                proxyContainer.classList.remove('flex');
                proxyMaxInput.required = false;
            }
        });
    }

    // when the user clicks "Place Bid"
    form.addEventListener('submit', async function (event) {
        // don't reload the page
        event.preventDefault();

        // disable the button while waiting, so the user can't bid twice
        button.disabled = true;
        message.textContent = 'Sending your bid...';

        const isProxy = proxyCheckbox ? proxyCheckbox.checked : false;
        const payload = {
            amount: parseInt(input.value, 10),
            is_proxy: isProxy,
        };

        if (isProxy && proxyMaxInput) {
            payload.max_amount = parseInt(proxyMaxInput.value, 10);
        }

        try {
            // send the bid payload to the server as JSON, with the CSRF token
            const response = await fetch(form.dataset.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
                body: JSON.stringify(payload),
            });

            // read the answer of the server
            const data = await response.json().catch(() => ({}));

            // US11: the error stays in red, under the field, and the field is marked as invalid
            const refused = response.status !== 201;
            message.classList.toggle('text-red-600', refused);
            input.setAttribute('aria-invalid', refused ? 'true' : 'false');

            if (response.status === 201) {
                if (data.auto_outbid) {
                    message.textContent = 'Your bid was placed, but another user\'s auto-bid automatically outbid you at ' + data.current_price + ' credits.';
                } else if (isProxy) {
                    message.textContent = 'Auto-bid activated! Leading at ' + data.bid.amount + ' credits (max limit: ' + payload.max_amount + ' credits).';
                } else {
                    message.textContent = 'Your bid of ' + data.bid.amount + ' credits was placed!';
                }

                const newMin = data.current_price + minIncrement;
                input.min = newMin;
                input.value = newMin;
                hint.textContent = 'Minimum bid: ' + newMin + ' credits';

                if (proxyMaxInput) {
                    proxyMaxInput.min = newMin;
                }

                // tell the rest of the page that there is a new bid (price, bid history)
                document.dispatchEvent(new CustomEvent('bid:placed', { detail: data }));
            } else if (response.status === 401) {
                // the user is not logged in anymore
                message.textContent = 'Please log in again to place a bid.';
            } else {
                // bid refused (403, 409, 422): show the message of the server
                message.textContent = data.message || 'Your bid could not be placed.';
            }
        } catch (error) {
            // the server didn't answer
            message.textContent = 'Connection error. Please try again.';
        } finally {
            // at the end, enable the button again
            button.disabled = false;
        }
    });
});