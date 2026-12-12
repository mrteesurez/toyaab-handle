/* Toyaab Handle - Homepage interactive enhancements (Phase 12).
   CSP-safe external script: handles FAQ accordion and interactive profile theme preview. */
(function () {
    "use strict";

    /* ------------------------------------------- Interactive Theme Showcase */
    var preview = document.getElementById("showcase-identity");
    var themeTabs = document.querySelectorAll("[data-preview-theme]");
    var THEME_CLASSES = [
        "theme-default",
        "theme-clean",
        "theme-professional",
        "theme-creator",
        "theme-dark"
    ];

    if (preview && themeTabs.length) {
        Array.prototype.forEach.call(themeTabs, function (tab) {
            tab.addEventListener("click", function () {
                var selected = tab.getAttribute("data-preview-theme");
                if (!selected || THEME_CLASSES.indexOf(selected) === -1) return;

                THEME_CLASSES.forEach(function (cls) {
                    preview.classList.remove(cls);
                });
                preview.classList.add(selected);

                Array.prototype.forEach.call(themeTabs, function (btn) {
                    var active = btn === tab;
                    btn.classList.toggle("is-active", active);
                    btn.setAttribute("aria-pressed", active ? "true" : "false");
                });
            });
        });
    }

    /* ----------------------------------------- Accessible Single-Open FAQ */
    var accordion = document.querySelector("[data-faq-accordion]");
    if (!accordion) return;

    var items = Array.prototype.slice.call(accordion.querySelectorAll(".faq-item"));
    var triggers = Array.prototype.slice.call(accordion.querySelectorAll(".faq-trigger"));

    function setItemState(item, open) {
        var trigger = item.querySelector(".faq-trigger");
        var panel = item.querySelector(".faq-panel");
        if (!trigger || !panel) return;

        item.classList.toggle("is-open", open);
        trigger.setAttribute("aria-expanded", open ? "true" : "false");
        if (open) {
            panel.removeAttribute("hidden");
        } else {
            panel.setAttribute("hidden", "");
        }
    }

    // Initialize: keep first FAQ item open and collapse the rest when JS loads.
    items.forEach(function (item, idx) {
        setItemState(item, idx === 0);
    });

    triggers.forEach(function (trigger, idx) {
        trigger.addEventListener("click", function () {
            var parentItem = trigger.closest(".faq-item");
            if (!parentItem) return;

            var currentlyOpen = trigger.getAttribute("aria-expanded") === "true";
            items.forEach(function (item) {
                setItemState(item, false);
            });
            if (!currentlyOpen) {
                setItemState(parentItem, true);
            }
        });

        trigger.addEventListener("keydown", function (event) {
            var nextIdx = null;
            if (event.key === "ArrowDown") {
                nextIdx = (idx + 1) % triggers.length;
            } else if (event.key === "ArrowUp") {
                nextIdx = (idx - 1 + triggers.length) % triggers.length;
            } else if (event.key === "Home") {
                nextIdx = 0;
            } else if (event.key === "End") {
                nextIdx = triggers.length - 1;
            }
            if (nextIdx !== null) {
                event.preventDefault();
                triggers[nextIdx].focus();
            }
        });
    });
})();
