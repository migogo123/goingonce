
document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelectorAll('.read-form');
    const formAll =document.getElementById('readAll-form')
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const unread = document.getElementById('unread');

    // if there is no form (visitor, owner, auction closed), do nothing
    if (!formAll) return;

    const buttonAll = formAll.querySelector('button[type="submit"]');
    const messageAll=document.getElementById('readAll-message')

    formAll.addEventListener('submit', async function (event) {
            // don't reload the page
            event.preventDefault();

            buttonAll.disabled = true;
            try {

                const response = await fetch(formAll.dataset.url, {
                    method: 'PATCH',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                });

                const data = await response.json().catch(() => ({}));

                if (response.status === 200) { 

                    const buttons=document.querySelectorAll('.read-form');
                    buttons.forEach(button=>button.remove());
                    messageAll.textContent="Marked all as read!"
                    unread.textContent=0;
                    
                
                } else if (response.status === 401) {
                    // the user is not logged in anymore
                    messageAll.textContent = 'Please log in again to read the notification .';
                } else { 
                    messageAll.textContent = 'Could not mark all as read. Please try again.'; 
                }
            } catch (error) {
                // the server didn't answer
                messageAll.textContent = 'Connection error. Please try again.';
            }
            buttonAll.disabled=false;
        });

    form.forEach(form => {
        // the elements of the form we need;
        const button = form.querySelector('button[type="submit"]');
        const message=form.querySelector('.read-message');

        form.addEventListener('submit', async function (event) {
            // don't reload the page
            event.preventDefault();

            button.disabled = true;
            try {

                const response = await fetch(form.dataset.url, {
                    method: 'PATCH',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                });

                const data = await response.json().catch(() => ({}));

                if (response.status === 200) { 
                    message.textContent = "Marked as read!";
                    button.remove();
                    unread.textContent = data.count;
                
                } else if (response.status === 401) {
                    // the user is not logged in anymore
                    message.textContent = 'Please log in again to read the notification .';
                
                } else if (response.status === 403){
                    message.textContent = 'Forbidden. The user is not the recipient of the notification.';
                } else if (response.status === 404){
                    message.textContent = 'Not found. The notification does not exist.';
                } else { 
                    message.textContent = 'Could not mark as read. Please try again.'; 
                }
            } catch (error) {
                // the server didn't answer
                message.textContent = 'Connection error. Please try again.';
            }

            button.disabled = false;
        });

    });
});