
document.addEventListener("DOMContentLoaded", function () {

    const eventSelect = document.getElementById("event_id");
    const participantSelect = document.getElementById("registration_id");

    const form = document.getElementById("awardForm");
    const previewButton = document.getElementById("previewButton");
    const downloadButton = document.getElementById("downloadButton");

    const certificateCodeInput =
        document.getElementById("certificate_code");

    const previewQRCode =
        document.getElementById("previewQRCode");

    const previewCertificateCode =
        document.getElementById("previewCertificateCode");


    // =====================================
    // GENERATE UNIQUE CERTIFICATE CODE
    // =====================================

    function generateCertificateCode() {

        const randomValues = new Uint8Array(16);

        window.crypto.getRandomValues(randomValues);

        const randomCode = Array.from(randomValues)
            .map(value => value.toString(16).padStart(2, "0"))
            .join("")
            .toUpperCase();

        return "SA-" + randomCode;

    }


    // =====================================
    // DISPLAY EXISTING REGISTRATION QR CODE
    // =====================================

    function displayQRCode() {

        const selectedOption =
            participantSelect.options[participantSelect.selectedIndex];

        const qrImage = selectedOption?.dataset.qrImage || "";

        if (!qrImage) {

            previewQRCode.removeAttribute("src");
            previewQRCode.style.display = "none";

            console.warn("No registration QR code found for this participant.");

            return;

        }

        // Existing QR image is saved inside:
        // assets/images/qrcodes/

        const qrURL = "../" + qrImage.replace(/^\/+/, "");

        previewQRCode.style.display = "none";

        previewQRCode.onload = function () {

            previewQRCode.style.display = "block";

        };

        previewQRCode.onerror = function () {

            previewQRCode.removeAttribute("src");
            previewQRCode.style.display = "none";

            console.error("Unable to load the participant's original QR code.");

        };

        previewQRCode.src = qrURL;

    }


    // =====================================
    // CLEAR QR CODE AND CERTIFICATE CODE
    // =====================================

    function clearQRCode() {

        certificateCodeInput.value = "";

        previewQRCode.removeAttribute("src");
        previewQRCode.style.display = "none";

        previewCertificateCode.textContent =
            "GENERATED AFTER PARTICIPANT SELECTION";

    }


    // =====================================
    // LOAD ATTENDED PARTICIPANTS
    // =====================================

    eventSelect.addEventListener("change", function () {

        const eventId = this.value;

        participantSelect.innerHTML =
            '<option value="">Loading participants...</option>';

        participantSelect.disabled = true;

        document.getElementById("event_name").value =
            this.options[this.selectedIndex]?.text || "";

        document.getElementById("recipient_name").value = "";

        clearQRCode();

        updatePreview();

        if (!eventId) {

            participantSelect.innerHTML =
                '<option value="">Select an event first</option>';

            return;

        }

        fetch(
            "admin_get_attended_participants.php?event_id=" +
            encodeURIComponent(eventId)
        )

        .then(response => {

            if (!response.ok) {
                throw new Error("Unable to load participants.");
            }

            return response.json();

        })

        .then(data => {

            participantSelect.innerHTML =
                '<option value="">Select an attended participant</option>';

            if (!data.success) {

                throw new Error(
                    data.message || "Unable to load participants."
                );

            }

            if (data.participants.length === 0) {

                participantSelect.innerHTML =
                    '<option value="">No attended participants found</option>';

                return;

            }

            data.participants.forEach(function (participant) {

                const option = document.createElement("option");

                option.value = participant.registration_id;

                option.textContent =
                    participant.fullname +
                    " (" +
                    participant.email +
                    ")";

                // Participant details
                option.dataset.name = participant.fullname;

                // Original registration QR information
                option.dataset.qrToken = participant.qr_token || "";

                option.dataset.qrImage = participant.qr_image || "";

                participantSelect.appendChild(option);

            });

            participantSelect.disabled = false;

        })

        .catch(error => {

            participantSelect.innerHTML =
                '<option value="">Unable to load participants</option>';

            console.error(error);

            alert(error.message);

        });

    });


    // =====================================
    // SELECT PARTICIPANT
    // =====================================

    participantSelect.addEventListener("change", function () {

        const selectedOption =
            this.options[this.selectedIndex];

        document.getElementById("recipient_name").value =
            selectedOption?.dataset.name || "";

        if (this.value) {

            // Generate the award certificate reference.
            // This is NOT a new QR code.

            const certificateCode = generateCertificateCode();

            certificateCodeInput.value = certificateCode;

            previewCertificateCode.textContent =
                certificateCode;

            // Display the original registration QR code.
            displayQRCode();

        } else {

            clearQRCode();

        }

        updatePreview();

    });


    // =====================================
    // CERTIFICATE PREVIEW
    // =====================================

    function updatePreview() {

        const fields = {

            certificate_heading: "previewHeading",

            award_title: "previewAward",

            recipient_name: "previewRecipient",

            event_name: "previewEvent",

            achievement_description: "previewDescription",

            signatory_name: "previewSignatory",

            signatory_designation: "previewDesignation"

        };

        Object.keys(fields).forEach(function (field) {

            const input = document.getElementById(field);

            const preview = document.getElementById(fields[field]);

            if (input && preview) {

                preview.textContent =
                    input.value.trim() || "Not provided";

            }

        });


        // Update issue date.

        const issueDate =
            document.getElementById("issue_date").value;

        if (issueDate) {

            const date = new Date(issueDate + "T00:00:00");

            document.getElementById("previewDate").textContent =
                date.toLocaleDateString("en-GB", {

                    day: "2-digit",

                    month: "long",

                    year: "numeric"

                });

        }


        // Keep certificate code updated.

        if (certificateCodeInput.value) {

            previewCertificateCode.textContent =
                certificateCodeInput.value;

        }

    }


    // =====================================
    // PREVIEW BUTTON
    // =====================================

    previewButton.addEventListener("click", function () {

        if (!form.reportValidity()) {
            return;
        }

        if (!certificateCodeInput.value) {

            alert("Please select an attended participant first.");

            return;

        }

        updatePreview();

        document.getElementById("previewSection").scrollIntoView({

            behavior: "smooth",

            block: "start"

        });

    });


    // =====================================
    // DOWNLOAD CERTIFICATE AS PDF
    // =====================================

    if (downloadButton) {

        downloadButton.addEventListener("click", function () {

            if (!form.reportValidity()) {
                return;
            }

            if (!certificateCodeInput.value) {

                alert("Please select an attended participant first.");

                return;

            }

            updatePreview();

            const certificate = document.querySelector(
                "#previewSection .certificate"
            );

            if (!certificate) {

                alert("Certificate preview not found.");

                return;

            }

            // Wait until the original QR image loads.

            if (previewQRCode.complete && previewQRCode.naturalWidth > 0) {

                window.print();

            } else if (previewQRCode.getAttribute("src")) {

                previewQRCode.onload = function () {

                    previewQRCode.style.display = "block";

                    window.print();

                };

                previewQRCode.onerror = function () {

                    alert("Original QR code could not be loaded.");

                };

            } else {

                alert("This participant does not have an available QR code.");

            }

        });

    }


    // =====================================
    // LIVE PREVIEW
    // =====================================

    form.querySelectorAll("input, textarea").forEach(function (input) {

        input.addEventListener("input", updatePreview);

    });


});
