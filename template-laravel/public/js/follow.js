
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('follow-form');

    // if there is no form (visitor, owner, auction closed), do nothing
    if (!form) return;

    // the elements of the form we need;
    const button = form.querySelector('button[type="submit"]');
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const message=document.getElementById('follow-message');
    let following=form.dataset.following === 'true';

    form.addEventListener('submit', async function (event) {
        // don't reload the page
        event.preventDefault();

        button.disabled = true;
        try {

            const method = following ? 'DELETE' : 'POST';
            const response = await fetch(form.dataset.url, {
                method: method,
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
            });

            

            // read the answer of the server
            const data = await response.json().catch(() => ({}));

            if (response.status === 201) {
                following = data.following;
                button.textContent = "Unfollow";
                message.textContent = 'You are now following this auction';

            } else if (response.status === 200) { 
                following = data.following;
                button.textContent = "Follow";
                message.textContent = 'You unfollowed this auction';
            
            } else if (response.status === 401) {
                // the user is not logged in anymore
                message.textContent = 'Please log in again to follow the auction.';
            
            } else {
                // (403, 409, 422): show the message of the server
                message.textContent = data.message || 'You cannot follow this auction.';
            }
        } catch (error) {
            // the server didn't answer
            message.textContent = 'Connection error. Please try again.';
        }

        button.disabled = false;
    });
});