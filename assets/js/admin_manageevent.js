
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // DELETE EVENT VALIDATION
    // =====================================

    const deleteEventForm = document.getElementById("deleteEventForm");
    const deleteEventId = document.getElementById("deleteEventId");
    const confirmDeleteButton = document.getElementById("confirmDeleteButton");
    const deleteModal = document.getElementById("deleteModal");

    if (deleteEventForm) {

        deleteEventForm.addEventListener("submit", function (e) {

            const eventId = deleteEventId.value.trim();

            console.log("Event ID submitted:", eventId);

            if (!eventId || !/^[1-9]\d*$/.test(eventId)) {

                e.preventDefault();

                alert("Invalid event ID. Please select an event again.");

                return;
            }

            confirmDeleteButton.disabled = true;

            confirmDeleteButton.innerHTML =
                '<span class="spinner-border spinner-border-sm me-2"></span>Deleting...';

        });
    }

    // Reset modal after closing

    if (deleteModal) {

        deleteModal.addEventListener("hidden.bs.modal", function () {

            deleteEventId.value = "";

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

    if (searchInput) {

        searchInput.addEventListener("input", function () {

            const searchValue = this.value.toLowerCase().trim();

            document.querySelectorAll("#eventsTable tbody tr").forEach(function (row) {

                row.style.display =
                    row.textContent.toLowerCase().includes(searchValue) ? "" : "none";

            });

        });
    }


    // =====================================
    // IMAGE PREVIEW
    // =====================================

    const imageInput = document.getElementById("eventImage");
    const imagePreview = document.getElementById("imagePreview");

    let previewUrl = null;

    if (imageInput && imagePreview) {

        imageInput.addEventListener("change", function () {

            const file = this.files[0];

            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }

            if (!file) {
                imagePreview.style.display = "none";
                imagePreview.src = "";
                return;
            }

            if (file.size > 5 * 1024 * 1024) {

                alert("Image must be smaller than 5MB.");

                this.value = "";
                imagePreview.style.display = "none";

                return;
            }

            const allowedTypes = [
                "image/jpeg",
                "image/png",
                "image/webp"
            ];

            if (!allowedTypes.includes(file.type)) {

                alert("Only JPG, PNG and WEBP images are allowed.");

                this.value = "";
                imagePreview.style.display = "none";

                return;
            }

            previewUrl = URL.createObjectURL(file);

            imagePreview.src = previewUrl;
            imagePreview.style.display = "block";

        });
    }

});
