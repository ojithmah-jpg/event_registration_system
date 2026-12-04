
document.addEventListener("DOMContentLoaded", function () {

    // Forgot password form validation
    const forgotForm = document.getElementById("forgotForm");

    if (forgotForm) {

        forgotForm.addEventListener("submit", function (event) {

            const email = document.getElementById("email").value.trim();

            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            if (!emailPattern.test(email)) {
                event.preventDefault();
                alert("Please enter a valid email address.");
            }

        });

    }

    // Reset password form validation
    const resetForm = document.getElementById("resetForm");

    if (resetForm) {

        resetForm.addEventListener("submit", function (event) {

            const password = document.getElementById("password").value;
            const confirmPassword =
                document.getElementById("confirm_password").value;

            if (password.length < 8) {
                event.preventDefault();
                alert("Password must contain at least 8 characters.");
                return;
            }

            if (password !== confirmPassword) {
                event.preventDefault();
                alert("Passwords do not match.");
            }

        });

    }

});
