
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // GET FORM ELEMENTS
    // =====================================

    const loginForm = document.getElementById("loginForm");

    const email = document.getElementById("email");

    const password = document.getElementById("password");

    const messageBox = document.getElementById("login-message");

    const togglePassword = document.getElementById("togglePassword");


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
    // LOGIN FORM VALIDATION
    // =====================================

    loginForm.addEventListener("submit", function (event) {

        const emailValue = email.value.trim();

        const passwordValue = password.value;


        // CLEAR PREVIOUS ERROR

        messageBox.hidden = true;

        messageBox.textContent = "";


        // EMAIL EMPTY VALIDATION

        if (emailValue === "") {

            event.preventDefault();

            showError("Please enter your email address.");

            email.focus();

            return;

        }


        // EMAIL FORMAT VALIDATION

        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (!emailPattern.test(emailValue)) {

            event.preventDefault();

            showError("Please enter a valid email address.");

            email.focus();

            return;

        }


        // PASSWORD EMPTY VALIDATION

        if (passwordValue === "") {

            event.preventDefault();

            showError("Please enter your password.");

            password.focus();

            return;

        }


        // ALL VALIDATIONS PASSED
        // FORM WILL BE SUBMITTED TO PHP

    });


    // =====================================
    // SHOW / HIDE PASSWORD
    // =====================================

    function changePasswordVisibility() {

        if (password.type === "password") {

            password.type = "text";

            togglePassword.classList.replace(
                "bi-eye",
                "bi-eye-slash"
            );

            togglePassword.setAttribute(
                "aria-label",
                "Hide password"
            );

        } else {

            password.type = "password";

            togglePassword.classList.replace(
                "bi-eye-slash",
                "bi-eye"
            );

            togglePassword.setAttribute(
                "aria-label",
                "Show password"
            );

        }

    }


    // CLICK TOGGLE

    togglePassword.addEventListener("click", function () {

        changePasswordVisibility();

    });


    // KEYBOARD ACCESSIBILITY

    togglePassword.addEventListener("keydown", function (event) {

        if (event.key === "Enter" || event.key === " ") {

            event.preventDefault();

            changePasswordVisibility();

        }

    });


    // =====================================
    // CLEAR ERROR WHEN USER STARTS TYPING
    // =====================================

    const inputs = [email, password];

    inputs.forEach(function (input) {

        input.addEventListener("input", function () {

            messageBox.hidden = true;

        });

    });

});
