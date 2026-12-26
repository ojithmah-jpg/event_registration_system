
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // GET HTML ELEMENTS
    // =====================================

    const form = document.getElementById("eventForm");
    const eventDate = document.getElementById("event_date");
    const deadline = document.getElementById("registration_deadline");
    const eventImage = document.getElementById("event_image");
    const imagePreview = document.getElementById("imagePreview");

    // =====================================
    // DATE VALIDATION
    // =====================================

    function validateDates() {

        deadline.setCustomValidity("");

        if (
            eventDate.value &&
            deadline.value &&
            deadline.value > eventDate.value
        ) {

            deadline.setCustomValidity(
                "Registration deadline cannot be after event date."
            );

        }
    }

    eventDate.addEventListener("change", validateDates);
    deadline.addEventListener("change", validateDates);

    // =====================================
    // EVENT IMAGE PREVIEW
    // =====================================

    if (eventImage && imagePreview) {

        eventImage.addEventListener("change", function () {

            const file = this.files[0];

            // HIDE PREVIOUS PREVIEW

            imagePreview.style.display = "none";
            imagePreview.src = "";

            eventImage.setCustomValidity("");

            if (!file) {
                return;
            }

            // ALLOWED IMAGE TYPES

            const allowedTypes = [
                "image/jpeg",
                "image/png",
                "image/webp"
            ];

            // VALIDATE IMAGE TYPE

            if (!allowedTypes.includes(file.type)) {

                eventImage.setCustomValidity(
                    "Please upload JPG, PNG or WEBP images only."
                );

                eventImage.reportValidity();
                eventImage.value = "";

                return;
            }

            // VALIDATE IMAGE SIZE (5MB)

            const maxSize = 5 * 1024 * 1024;

            if (file.size > maxSize) {

                eventImage.setCustomValidity(
                    "Image size must not exceed 5MB."
                );

                eventImage.reportValidity();
                eventImage.value = "";

                return;
            }

            // DISPLAY IMAGE PREVIEW

            const imageURL = URL.createObjectURL(file);

            imagePreview.src = imageURL;
            imagePreview.style.display = "block";

            // RELEASE TEMPORARY BROWSER URL

            imagePreview.onload = function () {

                URL.revokeObjectURL(imageURL);

            };

        });
    }

    // =====================================
    // FORM VALIDATION
    // =====================================

    form.addEventListener("submit", function (event) {

        validateDates();

        if (!form.checkValidity()) {

            event.preventDefault();
            event.stopPropagation();

            form.classList.add("was-validated");

            // FOCUS FIRST INVALID FIELD

            const firstInvalid = form.querySelector(":invalid");

            if (firstInvalid) {
                firstInvalid.focus();
            }

        }
    });

    // =====================================
    // CLEAR FORM VALIDATION
    // =====================================

    form.addEventListener("reset", function () {

        setTimeout(function () {

            form.classList.remove("was-validated");

            deadline.setCustomValidity("");
            eventImage.setCustomValidity("");

            // CLEAR IMAGE PREVIEW

            if (imagePreview) {

                imagePreview.src = "";
                imagePreview.style.display = "none";

            }

        }, 0);

    });

});
