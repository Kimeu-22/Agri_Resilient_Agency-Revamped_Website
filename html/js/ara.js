/* Agri-Resilient Agency site scripts */
(function () {
    "use strict";

    // footer year
    document.querySelectorAll(".js-year").forEach(function (el) {
        el.textContent = new Date().getFullYear();
    });

    // enquiry forms -> sendemail.php
    document.querySelectorAll("form.ara-form").forEach(function (form) {
        var status = form.querySelector(".ara-form-status");
        var button = form.querySelector("button[type=submit]");
        var buttonText = button ? button.textContent : "";

        function show(msg, ok) {
            if (!status) return;
            status.textContent = msg;
            status.className = "ara-form-status " + (ok ? "is-ok" : "is-error");
        }

        form.addEventListener("submit", function (e) {
            e.preventDefault();

            var missing = false;
            form.querySelectorAll("[required]").forEach(function (field) {
                var empty = !field.value.trim();
                field.classList.toggle("is-invalid", empty);
                if (empty) missing = true;
            });
            var email = form.querySelector("[name=email]");
            if (email && email.value.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
                email.classList.add("is-invalid");
                show("Please check your email address.", false);
                return;
            }
            if (missing) {
                show("Please fill in your name and phone number.", false);
                return;
            }

            if (button) {
                button.disabled = true;
                button.textContent = "Sending…";
            }
            show("", true);

            fetch(form.getAttribute("action") || "sendemail.php", {
                method: "POST",
                body: new FormData(form),
                headers: { Accept: "application/json" },
            })
                .then(function (res) {
                    return res.json().catch(function () {
                        return { ok: false };
                    });
                })
                .then(function (data) {
                    if (data && data.ok) {
                        form.reset();
                        show("Thank you! We've received your message and will call you shortly.", true);
                    } else {
                        show((data && data.error) || "Sorry, your message didn't go through. Please call or WhatsApp us instead.", false);
                    }
                })
                .catch(function () {
                    show("Sorry, your message didn't go through. Please call or WhatsApp us instead.", false);
                })
                .then(function () {
                    if (button) {
                        button.disabled = false;
                        button.textContent = buttonText;
                    }
                });
        });

        form.querySelectorAll("input, textarea").forEach(function (field) {
            field.addEventListener("input", function () {
                field.classList.remove("is-invalid");
            });
        });
    });

    // gallery lightbox
    if (window.jQuery && jQuery.fn.venobox) {
        jQuery(".venobox").venobox({ numeratio: true, infinigall: true });
    }
})();
