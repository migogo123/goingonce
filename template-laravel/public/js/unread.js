document.addEventListener("DOMContentLoaded", function () {
    const unread = document.getElementById("unread");

    if (!unread) return;
    async function checkUnread() {
        try {
            const response = await fetch(unread.dataset.url, {
                headers: {
                    Accept: "application/json",
                },
            });

            const data = await response.json().catch(() => ({}));

            if (response.status === 200) unread.textContent = data.count;
            else if (response.status === 401)
                console.log("Unauthorized. The user is not authenticated.");
        } catch (error) {
            console.error("Could not check unread notifications:", error);
        }
    }

    setInterval(checkUnread, 20000);
});
