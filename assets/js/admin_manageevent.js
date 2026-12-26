
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // DELETE EVENT ELEMENTS
    // =====================================

    const deleteEventForm = document.getElementById("deleteEventForm");
    const deleteEventId = document.getElementById("deleteEventId");
    const confirmDeleteButton = document.getElementById("confirmDeleteButton");
    const deleteModal = document.getElementById("deleteModal");

    // =====================================
    // DELETE EVENT VALIDATION
    // =====================================

    if (deleteEventForm) {

        deleteEventForm.addEventListener("submit", function (event) {

            const eventId = deleteEventId
                ? deleteEventId.value.trim()
                : "";

            if (!/^[1-9]\d*$/.test(eventId)) {

                event.preventDefault();

                alert("Invalid event ID. Please select an event again.");

                return;
            }

            if (confirmDeleteButton) {

                confirmDeleteButton.disabled = true;

                confirmDeleteButton.innerHTML =
                    '<span class="spinner-border spinner-border-sm me-2"></span>Deleting...';

            }

        });

    }

    // =====================================
    // RESET DELETE MODAL
    // =====================================

    if (deleteModal) {

        deleteModal.addEventListener("hidden.bs.modal", function () {

            if (deleteEventId) {
                deleteEventId.value = "";
            }

            if (confirmDeleteButton) {

                confirmDeleteButton.disabled = false;

                confirmDeleteButton.innerHTML =
                    '<i class="bi bi-trash3"></i> Yes, Delete';

            }

        });

    }

    // =====================================
    // EVENT SEARCH
    // =====================================

    const searchInput = document.getElementById("searchEvent");
    const eventsTable = document.getElementById("eventsTable");

    if (searchInput && eventsTable) {

        const tableBody = eventsTable.querySelector("tbody");

        function filterEvents() {

            const searchValue = searchInput.value
                .toLowerCase()
                .trim();

            let visibleCount = 0;
            let totalEvents = 0;

            // Remove previous no-results message

            const oldMessage = document.getElementById("noSearchResults");

            if (oldMessage) {
                oldMessage.remove();
            }

            // Get all table rows

            const rows = Array.from(tableBody.querySelectorAll("tr"));

            rows.forEach(function (row) {

                // Skip search message

                if (row.id === "noSearchResults") {
                    return;
                }

                // Handle original empty-state row

                if (row.querySelector("td[colspan]")) {

                    row.style.display = searchValue === "" ? "" : "none";

                    return;
                }

                totalEvents++;

                const eventText = row.textContent.toLowerCase();

                const matches = eventText.includes(searchValue);

                row.style.display = matches ? "" : "none";

                if (matches) {
                    visibleCount++;
                }

            });

            // Display no-results message

            if (totalEvents > 0 && visibleCount === 0) {

                const messageRow = document.createElement("tr");

                messageRow.id = "noSearchResults";

                messageRow.innerHTML = `
                    <td colspan="9" class="text-center py-5">
                        <i class="bi bi-search empty-icon"></i>
                        <h5>No Matching Events Found</h5>
                        <p class="text-muted">
                            Try searching with another event title, date or venue.
                        </p>
                    </td>
                `;

                tableBody.appendChild(messageRow);

            }

        }

        searchInput.addEventListener("input", filterEvents);

    } else {

        console.error("Search input or events table was not found.");

    }

    // =====================================
    // EVENT IMAGE PREVIEW
    // =====================================

    const imageInput = document.getElementById("eventImage");
    const imagePreview = document.getElementById("imagePreview");

    let previewUrl = null;

    if (imageInput && imagePreview) {

        imageInput.addEventListener("change", function () {

            const file = this.files[0];

            // Remove previous preview URL

            if (previewUrl) {

                URL.revokeObjectURL(previewUrl);

                previewUrl = null;

            }

            // Hide preview when no file is selected

            if (!file) {

                imagePreview.style.display = "none";
                imagePreview.src = "";

                return;

            }

            // Validate image size

            if (file.size > 5 * 1024 * 1024) {

                alert("Image must be smaller than 5MB.");

                this.value = "";

                imagePreview.style.display = "none";
                imagePreview.src = "";

                return;

            }

            // Validate image format

            const allowedTypes = [
                "image/jpeg",
                "image/png",
                "image/webp"
            ];

            if (!allowedTypes.includes(file.type)) {

                alert("Only JPG, PNG and WEBP images are allowed.");

                this.value = "";

                imagePreview.style.display = "none";
                imagePreview.src = "";

                return;

            }

            // Display image preview

            previewUrl = URL.createObjectURL(file);

            imagePreview.src = previewUrl;

            imagePreview.style.display = "block";

        });

    }

});
