
document.addEventListener("DOMContentLoaded", function () {

    const signupForm = document.getElementById("signupForm");

    const fullName = document.getElementById("full_name");
    const email = document.getElementById("email");
    const password = document.getElementById("password");
    const confirmPassword = document.getElementById("confirm_password");

    const messageBox = document.getElementById("signup-message");


    // =====================================
    // DISPLAY ERROR MESSAGE
    // =====================================

    function showError(message) {

        messageBox.innerHTML =
            '<i class="bi bi-exclamation-circle"></i> ' + message;

        messageBox.hidden = false;

        messageBox.scrollIntoView({
            behavior: "smooth",
            block: "nearest"
        });

    }


    // =====================================
    // VALIDATE SIGNUP FORM
    // =====================================

    signupForm.addEventListener("submit", function (event) {

        const nameValue = fullName.value.trim();
        const emailValue = email.value.trim();
        const passwordValue = password.value;
        const confirmValue = confirmPassword.value;


        // CLEAR PREVIOUS MESSAGE

        messageBox.hidden = true;
        messageBox.textContent = "";


        // FULL NAME VALIDATION

        if (nameValue === "") {

            event.preventDefault();
            showError("Please enter your full name.");
            fullName.focus();
            return;

        }

        if (nameValue.length > 100) {

            event.preventDefault();
            showError("Full name cannot exceed 100 characters.");
            fullName.focus();
            return;

        }


        // EMAIL VALIDATION

        if (emailValue === "") {

            event.preventDefault();
            showError("Please enter your email address.");
            email.focus();
            return;

        }

        if (emailValue.length > 150) {

            event.preventDefault();
            showError("Email address cannot exceed 150 characters.");
            email.focus();
            return;

        }

        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (!emailPattern.test(emailValue)) {

            event.preventDefault();
            showError("Please enter a valid email address.");
            email.focus();
            return;

        }


        // PASSWORD VALIDATION

        if (passwordValue === "") {

            event.preventDefault();
            showError("Please enter a password.");
            password.focus();
            return;

        }

        if (passwordValue.length < 8) {

            event.preventDefault();
            showError("Password must contain at least 8 characters.");
            password.focus();
            return;

        }


        // CONFIRM PASSWORD VALIDATION

        if (confirmValue === "") {

            event.preventDefault();
            showError("Please confirm your password.");
            confirmPassword.focus();
            return;

        }

        if (passwordValue !== confirmValue) {

            event.preventDefault();
            showError("Passwords do not match.");
            confirmPassword.focus();
            return;

        }

        // ALL VALIDATIONS PASSED
        // PHP WILL PROCESS THE FORM.

    });


    // =====================================
    // CLEAR ERROR WHEN USER TYPES
    // =====================================

    const inputs = [
        fullName,
        email,
        password,
        confirmPassword
    ];

    inputs.forEach(function (input) {

        input.addEventListener("input", function () {

            messageBox.hidden = true;

        });

    });

});
