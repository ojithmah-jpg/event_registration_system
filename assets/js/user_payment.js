
document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // 1. GET HTML ELEMENTS
    // =====================================

    const paymentForm = document.getElementById("paymentForm");

    const ticketCountInput = document.getElementById("ticketCount");

    const decreaseButton = document.getElementById("decreaseTicket");

    const increaseButton = document.getElementById("increaseTicket");

    const soldTicketsElement = document.getElementById("soldTickets");

    const availableTicketsElement = document.getElementById("availableTickets");

    const availabilityStatus = document.getElementById("availabilityStatus");

    const ticketPriceInput = document.getElementById("ticketPrice");

    const maxTicketsInput = document.getElementById("maxTickets");

    const finalTicketCount = document.getElementById("finalTicketCount");

    const finalPaymentAmount = document.getElementById("finalPaymentAmount");

    const displayTicketCount = document.getElementById("displayTicketCount");

    const ticketSubtotal = document.getElementById("ticketSubtotal");

    const totalAmountElement = document.getElementById("totalAmount");

    const cardNumberInput = document.getElementById("cardNumber");

    const cardholderInput = document.getElementById("cardholder");

    const expiryInput = document.getElementById("expiryDate");

    const cvvInput = document.getElementById("cvv");

    const cardLastFourInput = document.getElementById("cardLastFour");

    const cardBrandInput = document.getElementById("cardBrand");

    const payButton = paymentForm
        ? paymentForm.querySelector('button[type="submit"]')
        : null;


    // =====================================
    // 2. CHECK REQUIRED ELEMENTS
    // =====================================

    if (
        !paymentForm ||
        !ticketCountInput ||
        !decreaseButton ||
        !increaseButton ||
        !soldTicketsElement ||
        !availableTicketsElement ||
        !availabilityStatus ||
        !ticketPriceInput ||
        !maxTicketsInput ||
        !finalTicketCount ||
        !finalPaymentAmount ||
        !displayTicketCount ||
        !ticketSubtotal ||
        !totalAmountElement ||
        !cardNumberInput ||
        !cardholderInput ||
        !expiryInput ||
        !cvvInput ||
        !cardLastFourInput ||
        !cardBrandInput ||
        !payButton
    ) {
        console.error("Payment form elements are missing.");
        return;
    }


    // =====================================
    // 3. INITIAL VALUES
    // =====================================

    const ticketPrice = parseFloat(ticketPriceInput.value) || 0;

    let maxTickets = parseInt(maxTicketsInput.value, 10) || 0;

    let currentTicketCount = 1;

    const eventId = paymentForm.querySelector(
        'input[name="event_id"]'
    ).value;


    // =====================================
    // 4. CURRENCY FORMAT
    // =====================================

    function formatCurrency(amount) {

        return "LKR " + Number(amount).toLocaleString(
            "en-LK",
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }
        );

    }


    // =====================================
    // 5. UPDATE PRICE CALCULATIONS
    // =====================================

    function updateTicketTotal() {

        const subtotal = ticketPrice * currentTicketCount;

        ticketCountInput.value = currentTicketCount;

        displayTicketCount.textContent = currentTicketCount;

        ticketSubtotal.textContent = formatCurrency(subtotal);

        totalAmountElement.textContent = ticketPrice === 0
            ? "FREE"
            : formatCurrency(subtotal);

        finalTicketCount.value = currentTicketCount;

        finalPaymentAmount.value = subtotal.toFixed(2);

        decreaseButton.disabled = currentTicketCount <= 1;

        increaseButton.disabled =
            currentTicketCount >= maxTickets || maxTickets <= 0;

    }


    // =====================================
    // 6. DECREASE TICKET QUANTITY
    // =====================================

    decreaseButton.addEventListener("click", function () {

        if (currentTicketCount > 1) {

            currentTicketCount--;

            updateTicketTotal();

        }

    });


    // =====================================
    // 7. INCREASE TICKET QUANTITY
    // =====================================

    increaseButton.addEventListener("click", function () {

        if (currentTicketCount < maxTickets) {

            currentTicketCount++;

            updateTicketTotal();

        }

    });


    // =====================================
    // 8. LIVE TICKET AVAILABILITY
    // =====================================

    async function updateAvailability() {

        try {

            const url = new URL(window.location.href);

            url.searchParams.set("action", "availability");

            url.searchParams.set("event_id", eventId);

            url.searchParams.set("_", Date.now());

            const response = await fetch(url, {

                method: "GET",

                cache: "no-store",

                headers: {
                    "Accept": "application/json"
                }

            });

            if (!response.ok) {

                throw new Error("Availability request failed.");

            }

            const data = await response.json();

            if (!data.success) {

                throw new Error(
                    data.message || "Unable to retrieve availability."
                );

            }

            // UPDATE SOLD TICKETS

            soldTicketsElement.textContent = data.tickets_sold;

            // UPDATE AVAILABLE TICKETS

            availableTicketsElement.textContent = data.available_tickets;

            // UPDATE MAXIMUM BOOKING QUANTITY

            maxTickets = parseInt(data.max_tickets, 10) || 0;

            maxTicketsInput.value = maxTickets;

            // CHECK REGISTRATION STATUS

            if (!data.registration_open || maxTickets <= 0) {

                payButton.disabled = true;

                currentTicketCount = 1;

                availabilityStatus.textContent =
                    "Sorry! Tickets are currently unavailable.";

                ticketCountInput.value = 0;

                finalTicketCount.value = 0;

                decreaseButton.disabled = true;

                increaseButton.disabled = true;

                return;

            }

            // RESTORE PAYMENT BUTTON

            payButton.disabled = false;

            // ADJUST QUANTITY IF AVAILABILITY DECREASES

            if (currentTicketCount > maxTickets) {

                currentTicketCount = maxTickets;

            }

            updateTicketTotal();

            availabilityStatus.textContent =
                "Live availability updated at " + data.updated_at;

        } catch (error) {

            console.error("Availability error:", error);

            availabilityStatus.textContent =
                "Unable to refresh ticket availability. Retrying shortly.";

        }

    }


   // =====================================
// 9. FORMAT CARD NUMBER
// =====================================

cardNumberInput.addEventListener("input", function () {

    let value = this.value.replace(/\D/g, "");

    value = value.substring(0, 16);

    this.value = value.replace(/(\d{4})(?=\d)/g, "$1 ");

    // UPDATE HIDDEN LAST FOUR DIGITS
    cardLastFourInput.value = value.slice(-4);

    // UPDATE CARD BRAND
    cardBrandInput.value = detectCardBrand(value);

});
   


    // =====================================
    // 10. FORMAT EXPIRY DATE
    // =====================================

    expiryInput.addEventListener("input", function () {

        let value = this.value.replace(/\D/g, "");

        value = value.substring(0, 4);

        if (value.length >= 3) {

            value = value.substring(0, 2) + "/" + value.substring(2);

        }

        this.value = value;

    });


    // =====================================
    // 11. CVV INPUT
    // =====================================

    cvvInput.addEventListener("input", function () {

        this.value = this.value.replace(/\D/g, "").substring(0, 4);

    });


    // =====================================
    // 12. DETECT CARD BRAND
    // =====================================

    function detectCardBrand(cardNumber) {

        if (/^4/.test(cardNumber)) {

            return "Visa";

        }

        if (/^5[1-5]/.test(cardNumber)) {

            return "Mastercard";

        }

        return "";

    }


    // =====================================
    // 13. VALIDATE EXPIRY DATE
    // =====================================

    function isValidExpiry(expiry) {

        if (!/^(0[1-9]|1[0-2])\/\d{2}$/.test(expiry)) {

            return false;

        }

        const parts = expiry.split("/");

        const month = parseInt(parts[0], 10);

        const year = 2000 + parseInt(parts[1], 10);

        const today = new Date();

        const expiryDate = new Date(year, month, 0);

        const currentMonth = new Date(
            today.getFullYear(),
            today.getMonth(),
            1
        );

        return expiryDate >= currentMonth;

    }


    // =====================================
    // 14. PAYMENT FORM SUBMISSION
    // =====================================

    paymentForm.addEventListener("submit", function (event) {

        // GET CARD DETAILS

        const cardNumber = cardNumberInput.value.replace(/\D/g, "");

        const cardholder = cardholderInput.value.trim();

        const expiry = expiryInput.value.trim();

        const cvv = cvvInput.value.trim();

        const cardBrand = detectCardBrand(cardNumber);


        // VALIDATE CARDHOLDER

        if (!/^[a-zA-Z\s.'-]{2,100}$/.test(cardholder)) {

            event.preventDefault();

            alert("Please enter a valid cardholder name.");

            cardholderInput.focus();

            return;

        }


        // VALIDATE CARD NUMBER

        if (cardNumber.length !== 16) {

            event.preventDefault();

            alert("Please enter a valid 16-digit card number.");

            cardNumberInput.focus();

            return;

        }


        // VALIDATE CARD BRAND

        if (!cardBrand) {

            event.preventDefault();

            alert("Please use a supported Visa or Mastercard.");

            cardNumberInput.focus();

            return;

        }


        // VALIDATE EXPIRY DATE

        if (!isValidExpiry(expiry)) {

            event.preventDefault();

            alert("Please enter a valid, non-expired expiry date in MM/YY format.");

            expiryInput.focus();

            return;

        }


        // VALIDATE CVV

        if (!/^\d{3,4}$/.test(cvv)) {

            event.preventDefault();

            alert("Please enter a valid 3 or 4-digit CVV.");

            cvvInput.focus();

            return;

        }


        // VALIDATE TICKET AVAILABILITY

        if (
            maxTickets <= 0 ||
            currentTicketCount < 1 ||
            currentTicketCount > maxTickets
        ) {

            event.preventDefault();

            alert("The selected ticket quantity is no longer available.");

            updateAvailability();

            return;

        }


        // =================================
        // 15. POPULATE HIDDEN PHP FIELDS
        // =================================

        // Get only the last four card digits

        cardLastFourInput.value = cardNumber.slice(-4);

        // Save detected card brand

        cardBrandInput.value = cardBrand;

        // Save ticket quantity

        finalTicketCount.value = currentTicketCount;

        // Calculate payment amount

        finalPaymentAmount.value = (
            ticketPrice * currentTicketCount
        ).toFixed(2);


        // DEBUGGING

        console.log(
            "Card Last Four:",
            cardLastFourInput.value
        );

        console.log(
            "Card Brand:",
            cardBrandInput.value
        );

        // Full card number and CVV are NOT submitted.


    });


    // =====================================
    // 16. INITIALIZE PAYMENT PAGE
    // =====================================

    updateTicketTotal();

    updateAvailability();


    // =====================================
    // 17. REFRESH LIVE AVAILABILITY
    // =====================================

    // Refresh every 10 seconds

    setInterval(function () {

        updateAvailability();

    }, 10000);


    // Refresh when user returns to page

    window.addEventListener("focus", function () {

        updateAvailability();

    });


    // Refresh when browser tab becomes visible

    document.addEventListener("visibilitychange", function () {

        if (!document.hidden) {

            updateAvailability();

        }

    });

});
