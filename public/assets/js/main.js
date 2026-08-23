/* Toyaab Handle - progressive enhancement only.
   The site works without JavaScript; this adds live handle availability checks
   against GET /api/handle/check (Phase 3.1). */
(function () {
    "use strict";

    var PATTERN = /^[a-zA-Z][a-zA-Z0-9_]{2,29}$/;
    var STATE_CLASSES = ["is-available", "is-unavailable", "is-invalid", "is-checking"];

    function setState(hint, state, message) {
        STATE_CLASSES.forEach(function (cls) { hint.classList.remove(cls); });
        if (state) hint.classList.add(state);
        hint.textContent = message;
    }

    function wire(input) {
        var hint = document.getElementById(input.getAttribute("data-handle-hint") || "");
        if (!hint) return;

        var DEFAULT_HINT = hint.textContent;
        var timer = null;
        var seq = 0;

        function check() {
            var value = input.value.trim().replace(/^@/, "");

            if (value === "") {
                setState(hint, null, DEFAULT_HINT);
                return;
            }
            if (!PATTERN.test(value)) {
                setState(hint, "is-invalid", "Handles start with a letter and use 3-30 letters, numbers or underscores.");
                return;
            }

            setState(hint, "is-checking", "Checking availability...");
            var mine = ++seq;

            fetch("/api/handle/check?username=" + encodeURIComponent(value), {
                headers: { "Accept": "application/json" }
            })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    if (mine !== seq) return;
                    if (data.available) {
                        setState(hint, "is-available", data.message || ("@" + value + " is available."));
                    } else {
                        setState(hint, "is-unavailable", data.message || "That handle is not available.");
                    }
                })
                .catch(function () {
                    if (mine !== seq) return;
                    setState(hint, null, "Availability could not be checked right now.");
                });
        }

        input.addEventListener("input", function () {
            window.clearTimeout(timer);
            timer = window.setTimeout(check, 350);
        });

        if (input.value.trim() !== "") check();
    }

    var inputs = document.querySelectorAll("[data-handle-check]");
    Array.prototype.forEach.call(inputs, wire);
})();
