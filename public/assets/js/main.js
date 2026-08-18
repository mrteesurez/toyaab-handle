/* Toyaab Handle - progressive enhancement only.
   The site works without JavaScript; this adds live handle validation hints. */
(function () {
    "use strict";

    var input = document.getElementById("claim-username");
    var hint = document.getElementById("claim-hint");
    if (!input || !hint) return;

    var PATTERN = /^[a-zA-Z][a-zA-Z0-9_]{2,29}$/;
    var DEFAULT_HINT = hint.textContent;

    input.addEventListener("input", function () {
        var value = input.value.trim();

        if (value === "") {
            hint.textContent = DEFAULT_HINT;
            hint.classList.remove("error");
            return;
        }

        if (PATTERN.test(value)) {
            hint.textContent = "Looks good: handle.toyaab.com/@" + value;
            hint.classList.remove("error");
        } else {
            hint.textContent = "Handles start with a letter and use 3-30 letters, numbers or underscores.";
            hint.classList.add("error");
        }
    });
})();
