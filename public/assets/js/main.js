/* Toyaab Handle - progressive enhancement only.
   The site works without JavaScript; this adds mobile navigation toggles,
   live handle availability checks (GET /api/handle/check), copy & share UI. */
(function () {
    "use strict";

    document.documentElement.classList.add("has-js");

    var toggle = document.getElementById("mobile-nav-toggle");
    var drawer = document.getElementById("mobile-nav-drawer");
    var backdrop = document.getElementById("mobile-nav-backdrop");

    if (toggle && drawer) {
        var isOpen = false;

        function setMenu(open) {
            isOpen = !!open;
            toggle.setAttribute("aria-expanded", isOpen ? "true" : "false");
            toggle.setAttribute("aria-label", isOpen ? "Close navigation menu" : "Open navigation menu");
            if (isOpen) {
                drawer.removeAttribute("hidden");
                if (backdrop) backdrop.removeAttribute("hidden");
            } else {
                drawer.setAttribute("hidden", "");
                if (backdrop) backdrop.setAttribute("hidden", "");
            }
        }

        toggle.addEventListener("click", function () {
            setMenu(!isOpen);
        });

        if (backdrop) {
            backdrop.addEventListener("click", function () {
                setMenu(false);
            });
        }

        drawer.querySelectorAll("[data-mobile-nav-close]").forEach(function (link) {
            link.addEventListener("click", function () {
                setMenu(false);
            });
        });

        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape" && isOpen) {
                setMenu(false);
                toggle.focus();
            }
        });

        if (window.matchMedia) {
            var desktopQuery = window.matchMedia("(min-width: 56.25rem)");
            var handleResize = function (e) {
                if (e.matches && isOpen) setMenu(false);
            };
            if (desktopQuery.addEventListener) {
                desktopQuery.addEventListener("change", handleResize);
            } else if (desktopQuery.addListener) {
                desktopQuery.addListener(handleResize);
            }
        }
    }
})();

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
    if (inputs.length) {
        Array.prototype.forEach.call(inputs, wire);
    }
})();

/* Copy-to-clipboard for the public profile URL (Phase 3.2).
   Tiny and dependency-free, with a select-the-text fallback for older or
   non-secure-context browsers common on low-bandwidth connections. */
(function () {
    "use strict";

    var buttons = document.querySelectorAll("[data-copy-target]");
    if (!buttons.length) return;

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

/* Share button & form confirmations (Phase 5.1 / 9.1). */
(function () {
    "use strict";

    var buttons = document.querySelectorAll("[data-share-url]");
    var confirmForms = document.querySelectorAll("form[data-confirm]");
    if (!buttons.length && !confirmForms.length) return;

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

    Array.prototype.forEach.call(confirmForms, function (form) {
        form.addEventListener("submit", function (event) {
            var message = form.getAttribute("data-confirm") || "Are you sure?";
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
})();

/* Privacy-conscious profile link click counter (Phase 14.1). */
(function () {
    "use strict";

    var container = document.querySelector("[data-track-handle]");
    if (!container) return;

    var handle = container.getAttribute("data-track-handle") || "";
    if (!handle) return;

    container.addEventListener("click", function (event) {
        var target = event.target;
        if (!target || typeof target.closest !== "function") return;
        var linkEl = target.closest("a[data-track-link]");
        if (!linkEl) return;

        var linkId = parseInt(linkEl.getAttribute("data-track-link") || "0", 10);
        if (!linkId || linkId <= 0) return;

        var payload = JSON.stringify({ handle: handle, link_id: linkId });
        if (navigator.sendBeacon) {
            try {
                navigator.sendBeacon("/api/analytics/click", new Blob([payload], { type: "application/json" }));
                return;
            } catch (err) { /* fallback to keepalive fetch */ }
        }

        if (window.fetch) {
            fetch("/api/analytics/click", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: payload,
                keepalive: true
            }).catch(function () { /* never disturb navigation */ });
        }
    });
})();
