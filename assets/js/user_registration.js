
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // ELEMENTS
    // =====================================

    const form = document.getElementById("registrationForm");
    const container = document.getElementById("participantsContainer");
    const addButton = document.getElementById("addParticipantButton");
    const submitButton = document.getElementById("submitButton");

    const maxParticipantsInput = document.getElementById("maxParticipants");

    // This value must come from the validated payment ticket quantity.
    const maxParticipants = maxParticipantsInput
        ? parseInt(maxParticipantsInput.value, 10)
        : NaN;

    const progressBar = document.getElementById("registrationProgress");
    const progressPercentage = document.getElementById("progressPercentage");
    const progressStatus = document.getElementById("progressStatus");
    const participantCount = document.getElementById("participantCount");
    const totalParticipants = document.getElementById("totalParticipants");

    const terms = document.getElementById("terms");
    const formError = document.getElementById("formError");

    if (
        !form ||
        !container ||
        !addButton ||
        !submitButton ||
        !Number.isInteger(maxParticipants) ||
        maxParticipants < 1 ||
        !terms
    ) {
        console.error("Registration elements are missing.");
        return;
    }

    let isSubmitting = false;

    // =====================================
    // CREATE PARTICIPANT CARD
    // =====================================

    function createParticipant(index) {

        const card = document.createElement("div");

        card.className = "participant-card";
        card.setAttribute("data-participant", "");

        card.innerHTML = `
            <div class="participant-card-heading">
                <div>
                    <span class="section-label">ADDITIONAL PARTICIPANT</span>
                    <h3>Participant ${index + 1}</h3>
                </div>

                <button type="button" class="remove-participant-btn">
                    Remove
                </button>
            </div>

            <div class="form-grid">

                <div class="form-group">
                    <label>Full Name <span>*</span></label>

                    <input
                        type="text"
                        name="participants[${index}][fullname]"
                        placeholder="Enter full name"
                        maxlength="150"
                        minlength="2"
                        data-field="fullname"
                        required>

                    <small class="error-message"></small>
                </div>

                <div class="form-group">
                    <label>Email Address <span>*</span></label>

                    <input
                        type="email"
                        name="participants[${index}][email]"
                        placeholder="example@gmail.com"
                        maxlength="150"
                        title="Please enter a valid Gmail address ending with @gmail.com."
                        data-field="email"
                        required>

                    <small class="error-message"></small>
                </div>

                <div class="form-group">
                    <label>Phone Number <span>*</span></label>

                    <input
                        type="tel"
                        name="participants[${index}][phone]"
                        placeholder="0771234567"
                        maxlength="20"
                        data-field="phone"
                        required>

                    <small class="error-message"></small>
                </div>

            </div>

            <input
                type="hidden"
                name="participants[${index}][qr_token]"
                data-qr-token>

            <input
                type="hidden"
                name="participants[${index}][qr_image_data]"
                data-qr-image>
        `;

        return card;
    }

    // =====================================
    // UPDATE PARTICIPANT INDEXES
    // =====================================

    function updateParticipantIndexes() {

        const cards = container.querySelectorAll("[data-participant]");

        cards.forEach(function (card, index) {

            const heading = card.querySelector("h3");
            const label = card.querySelector(".section-label");

            if (heading) {
                heading.textContent = "Participant " + (index + 1);
            }

            if (label) {
                label.textContent = index === 0
                    ? "MAIN PARTICIPANT"
                    : "ADDITIONAL PARTICIPANT";
            }

            card.querySelectorAll("[name]").forEach(function (field) {

                field.name = field.name.replace(
                    /participants\[\d+\]/,
                    "participants[" + index + "]"
                );

            });

        });

        const count = cards.length;

        totalParticipants.textContent = count;

        participantCount.textContent =
            count + " / " + maxParticipants + " participants";

        // Disable Add when the paid ticket quantity is reached.
        addButton.disabled = count >= maxParticipants || isSubmitting;

        // Update remove buttons.
        cards.forEach(function (card) {

            const removeButton = card.querySelector(
                ".remove-participant-btn"
            );

            if (removeButton) {
                removeButton.disabled = count <= 1 || isSubmitting;
            }

        });

        // Update submit button based on ticket quantity.
        if (!isSubmitting) {

            submitButton.disabled = count !== maxParticipants;

            submitButton.title = count !== maxParticipants
                ? "Please add exactly " + maxParticipants + " participants."
                : "";
        }
    }

    // =====================================
    // ADD PARTICIPANT
    // =====================================

    addButton.addEventListener("click", function () {

        if (isSubmitting) return;

        const count = container.querySelectorAll(
            "[data-participant]"
        ).length;

        if (count >= maxParticipants) {

            showMessage(
                "You have reached your paid ticket quantity of " +
                maxParticipants + ".",
                "warning"
            );

            return;
        }

        const newCard = createParticipant(count);

        container.appendChild(newCard);

        updateParticipantIndexes();
        updateProgress();

        const nameInput = newCard.querySelector(
            '[data-field="fullname"]'
        );

        nameInput.focus();

        newCard.scrollIntoView({
            behavior: "smooth",
            block: "center"
        });
    });

    // =====================================
    // REMOVE PARTICIPANT
    // =====================================

    container.addEventListener("click", function (event) {

        const button = event.target.closest(".remove-participant-btn");

        if (!button || isSubmitting) return;

        const card = button.closest("[data-participant]");

        if (card) {

            card.remove();

            updateParticipantIndexes();
            updateProgress();
        }
    });

    // =====================================
    // SHOW FORM MESSAGE
    // =====================================

    function showMessage(message, type) {

        formError.textContent = message;

        formError.className = "form-message " + type;

    }

    // =====================================
    // VALIDATE NAME
    // =====================================

    function validateName(field) {

        const value = field.value.trim();

        return (
            value.length >= 2 &&
            value.length <= 150 &&
            /[\p{L}]/u.test(value) &&
            !/[\p{Cc}]/u.test(value)
        );
    }

    // =====================================
    // VALIDATE GMAIL ADDRESS
    // =====================================

    function validateEmail(field) {

        const value = field.value.trim();

        const emailPattern =
            /^[a-zA-Z0-9._%+-]+@gmail\.com$/i;

        return (
            value.length > 0 &&
            value.length <= 150 &&
            emailPattern.test(value) &&
            !field.validity.typeMismatch
        );
    }

    // =====================================
    // VALIDATE SRI LANKAN PHONE
    // =====================================

    function validatePhone(field) {

        const value = field.value.trim();

        const normalizedPhone = value.replace(/[\s-]/g, "");

        const phonePattern = /^(?:\+94|0)?7[0-9]{8}$/;

        return phonePattern.test(normalizedPhone);
    }

    // =====================================
    // VALIDATE INDIVIDUAL FIELD
    // =====================================

    function validateField(field) {

        const type = field.dataset.field;

        let valid = false;
        let errorMessage = "";

        if (type === "fullname") {

            valid = validateName(field);

            if (!field.value.trim()) {
                errorMessage = "Full name is required.";
            } else if (!valid) {
                errorMessage = "Enter a valid name (at least 2 characters).";
            }
        }

        if (type === "email") {

            valid = validateEmail(field);

            if (!field.value.trim()) {
                errorMessage = "Email address is required.";
            } else if (!valid) {
                errorMessage =
                    "Please enter a valid Gmail address ending with @gmail.com.";
            }
        }

        if (type === "phone") {

            valid = validatePhone(field);

            if (!field.value.trim()) {
                errorMessage = "Phone number is required.";
            } else if (!valid) {
                errorMessage = "Please enter a valid Sri Lankan phone number.";
            }
        }

        field.classList.toggle("is-valid", valid);
        field.classList.toggle("is-invalid", !valid);

        const error = field.parentElement.querySelector(
            ".error-message"
        );

        if (error) {
            error.textContent = errorMessage;
        }

        return valid;
    }

    // =====================================
    // CHECK DUPLICATE EMAILS
    // =====================================

    function validateDuplicateEmails() {

        const fields = container.querySelectorAll(
            '[data-field="email"]'
        );

        const groups = new Map();

        let valid = true;

        fields.forEach(function (field) {

            const email = field.value.trim().toLowerCase();

            if (!email) return;

            if (!groups.has(email)) {
                groups.set(email, []);
            }

            groups.get(email).push(field);
        });

        groups.forEach(function (group) {

            if (group.length > 1) {

                valid = false;

                group.forEach(function (field) {

                    field.classList.add("is-invalid");
                    field.classList.remove("is-valid");

                    const error = field.parentElement.querySelector(
                        ".error-message"
                    );

                    if (error) {
                        error.textContent =
                            "This email is already used by another participant.";
                    }
                });
            }
        });

        return valid;
    }

    // =====================================
    // VALIDATE ALL FIELDS
    // =====================================

    function validateAllFields() {

        let valid = true;

        const fields = container.querySelectorAll("[data-field]");

        fields.forEach(function (field) {

            if (!validateField(field)) {
                valid = false;
            }
        });

        if (!validateDuplicateEmails()) {
            valid = false;
        }

        if (!terms.checked) {

            terms.classList.add("is-invalid");
            valid = false;

        } else {

            terms.classList.remove("is-invalid");
        }

        return valid;
    }

    // =====================================
    // UPDATE PROGRESS
    // =====================================

    function updateProgress() {

        const fields = container.querySelectorAll("[data-field]");

        const total = fields.length + 1;

        let completed = 0;

        fields.forEach(function (field) {

            let valid = false;

            if (field.dataset.field === "fullname") {
                valid = validateName(field);
            }

            if (field.dataset.field === "email") {
                valid = validateEmail(field);
            }

            if (field.dataset.field === "phone") {
                valid = validatePhone(field);
            }

            if (valid) completed++;
        });

        if (terms.checked) completed++;

        const percentage = total > 0
            ? Math.round((completed / total) * 100)
            : 0;

        progressBar.style.width = percentage + "%";

        progressPercentage.textContent = percentage + "%";

        if (percentage === 0) {

            progressStatus.textContent = "Let's get started!";

        } else if (percentage === 100) {

            progressStatus.textContent =
                "All participant details completed!";

        } else {

            progressStatus.textContent = "Keep going!";
        }

        // Keep participant quantity visible.
        updateParticipantIndexes();
    }

    // =====================================
    // INPUT EVENTS
    // =====================================

    form.addEventListener("input", function (event) {

        const field = event.target;

        if (field.matches("[data-field]")) {

            validateField(field);

            if (field.dataset.field === "email") {
                validateDuplicateEmails();
            }
        }

        updateProgress();
    });

    form.addEventListener("change", function () {
        updateProgress();
    });

    // =====================================
    // GENERATE QR TOKEN
    // =====================================

    function generateQRToken() {

        if (!window.crypto || !window.crypto.getRandomValues) {
            throw new Error(
                "Secure random token generation is unavailable."
            );
        }

        const year = new Date().getFullYear();

        const randomValues = new Uint32Array(1);

        window.crypto.getRandomValues(randomValues);

        const code = String(
            randomValues[0] % 1000
        ).padStart(3, "0");

        const token = `REG-${year}-${code}`;

        if (!/^REG-\d{4}-\d{3}$/.test(token)) {
            throw new Error("Generated QR token is invalid.");
        }

        return token;
    }

    // =====================================
    // GENERATE INDIVIDUAL QR CODES
    // =====================================

    function generateAllQRCodes() {

        if (typeof window.generateQR !== "function") {

            throw new Error(
                "QR generator not found. Check qr_generator.js."
            );
        }

        const cards = container.querySelectorAll("[data-participant]");

        const usedTokens = new Set();

        cards.forEach(function (card) {

            const tokenInput = card.querySelector("[data-qr-token]");
            const imageInput = card.querySelector("[data-qr-image]");

            if (!tokenInput || !imageInput) {

                throw new Error(
                    "QR hidden input fields are missing."
                );
            }

            let token;
            let attempts = 0;

            do {

                token = generateQRToken();
                attempts++;

                if (attempts > 100) {
                    throw new Error(
                        "Unable to generate a unique QR token. Please try again."
                    );
                }

            } while (usedTokens.has(token));

            usedTokens.add(token);

            const qrImage = window.generateQR(token);

            if (
                typeof qrImage !== "string" ||
                !qrImage.startsWith("data:image/png;base64,")
            ) {

                throw new Error("Unable to generate QR image.");
            }

            tokenInput.value = token;
            imageInput.value = qrImage;
        });
    }

    // =====================================
    // FORM SUBMISSION
    // =====================================

    form.addEventListener("submit", function (event) {

        event.preventDefault();

        if (isSubmitting) return;

        formError.textContent = "";

        updateParticipantIndexes();

        const cards = container.querySelectorAll("[data-participant]");

        const currentCount = cards.length;

        // IMPORTANT: Registration count must equal paid ticket count.
        if (currentCount !== maxParticipants) {

            showMessage(
                "You paid for " + maxParticipants +
                " ticket(s). Please enter exactly " +
                maxParticipants + " participant(s).",
                "warning"
            );

            return;
        }

        if (!validateAllFields()) {

            showMessage(
                "Please correct all highlighted fields before continuing.",
                "error"
            );

            const invalidField = form.querySelector(".is-invalid");

            if (invalidField) {

                invalidField.focus();

                invalidField.scrollIntoView({
                    behavior: "smooth",
                    block: "center"
                });
            }

            return;
        }

        try {

            generateAllQRCodes();

        } catch (error) {

            showMessage(error.message, "error");

            console.error("QR generation error:", error);

            return;
        }

        // Lock the form.
        isSubmitting = true;

        submitButton.disabled = true;
        addButton.disabled = true;

        submitButton.textContent =
            "Generating QR Codes and Processing Registration...";

        // Submit to PHP.
        HTMLFormElement.prototype.submit.call(form);
    });

    // =====================================
    // INITIALIZE
    // =====================================

    updateParticipantIndexes();
    updateProgress();

});
