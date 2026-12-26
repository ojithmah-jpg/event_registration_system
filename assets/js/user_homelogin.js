
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // 1. EVENT SEARCH
    // =====================================

    const eventSearch = document.getElementById("eventSearch");

    const eventCards = document.querySelectorAll(".event-card");

    const noSearchResults = document.getElementById("noSearchResults");


    if (eventSearch) {

        eventSearch.addEventListener("input", function () {

            const searchValue = eventSearch.value
                .toLowerCase()
                .trim();

            let visibleCount = 0;

            eventCards.forEach(function (card) {

                const eventName = card
                    .querySelector(".event-title h3")
                    .textContent
                    .toLowerCase();

                const isVisible = eventName.includes(searchValue);

                card.style.display = isVisible ? "block" : "none";

                if (isVisible) {
                    visibleCount++;
                }

            });


            // Show message if there are no matching events

            if (noSearchResults) {

                noSearchResults.style.display =
                    visibleCount === 0 ? "block" : "none";

            }

        });

    }


    // =====================================
    // 2. CONFIRM LOGOUT
    // =====================================

    const logoutForm = document.querySelector(".logout-form");

    if (logoutForm) {

        logoutForm.addEventListener("submit", function (event) {

            const confirmLogout = confirm(
                "Are you sure you want to logout?"
            );

            if (!confirmLogout) {
                event.preventDefault();
            }

        });

    }

});
