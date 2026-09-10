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

/* Copy-to-clipboard for the public profile URL (Phase 3.2).
   Tiny and dependency-free, with a select-the-text fallback for older or
   non-secure-context browsers common on low-bandwidth connections. */
(function () {
    "use strict";

    function status(el, state, message) {
        if (!el) return;
        el.classList.remove("is-copied", "is-failed");
        if (state) el.classList.add(state);
        el.textContent = message;
    }

    function fallback(input, note) {
        try {
            input.focus();
            input.select();
            input.setSelectionRange(0, input.value.length);
            if (document.execCommand && document.execCommand("copy")) {
                status(note, "is-copied", "Link copied.");
                return;
            }
        } catch (err) { /* ignore */ }
        status(note, "is-failed", "Press Ctrl+C (or hold to copy) - the link is selected.");
    }

    var buttons = document.querySelectorAll("[data-copy-target]");
    Array.prototype.forEach.call(buttons, function (btn) {
        btn.addEventListener("click", function () {
            var input = document.getElementById(btn.getAttribute("data-copy-target") || "");
            var note = document.getElementById(btn.getAttribute("data-copy-status") || "");
            if (!input) return;

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(input.value).then(function () {
                    status(note, "is-copied", "Link copied.");
                }).catch(function () {
                    fallback(input, note);
                });
            } else {
                fallback(input, note);
            }
        });
    });
})();

/* Share button on the public profile (Phase 5.1).
   Uses the native share sheet when the device offers one and quietly falls
   back to copying the profile URL when it does not. No libraries. */
(function () {
    "use strict";

    function copyText(text, done) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done, done);
            return;
        }
        var area = document.createElement("textarea");
        area.value = text;
        area.setAttribute("readonly", "");
        area.style.position = "absolute";
        area.style.left = "-9999px";
        document.body.appendChild(area);
        area.select();
        try { document.execCommand("copy"); } catch (err) { /* ignore */ }
        document.body.removeChild(area);
        done();
    }

    var buttons = document.querySelectorAll("[data-share-url]");
    Array.prototype.forEach.call(buttons, function (btn) {
        btn.addEventListener("click", function () {
            var url = btn.getAttribute("data-share-url") || window.location.href;
            var title = btn.getAttribute("data-share-title") || document.title;

            if (navigator.share) {
                navigator.share({ title: title, url: url }).catch(function () { /* dismissed */ });
                return;
            }

            copyText(url, function () {
                var original = btn.textContent;
                btn.textContent = "Link copied";
                window.setTimeout(function () { btn.textContent = original; }, 2000);
            });
        });
    });
})();
