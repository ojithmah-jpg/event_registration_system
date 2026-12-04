
document.addEventListener("DOMContentLoaded", function () {

    const searchInput = document.getElementById("eventSearch");

    const eventItems = document.querySelectorAll(".event-item");

    const noResults = document.getElementById("noSearchResults");

    const eventContainer = document.getElementById("eventContainer");


    searchInput.addEventListener("input", function () {

        const searchValue = this.value.toLowerCase().trim();

        let visibleCount = 0;


        eventItems.forEach(function (item) {

            const eventText = item.textContent.toLowerCase();

            if (eventText.includes(searchValue)) {

                item.style.display = "";

                visibleCount++;

            } else {

                item.style.display = "none";

            }

        });


        noResults.hidden = visibleCount !== 0;

        eventContainer.style.display =
            visibleCount === 0 ? "none" : "";

    });

});
