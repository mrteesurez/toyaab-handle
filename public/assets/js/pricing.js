/* Toyaab Handle - Pricing page progressive enhancements (Phase 13).
   CSP-safe external script: monthly/annual price toggle & accessible FAQ accordion. */
(function () {
    "use strict";

    /* ----------------------------------------- Monthly / Annual Toggle */
    var switchBtns = document.querySelectorAll("[data-pricing-interval]");
    var monthlyEls = document.querySelectorAll("[data-billing-view='monthly']");
    var annualEls = document.querySelectorAll("[data-billing-view='annual']");
    var savingsNote = document.getElementById("billing-savings-note");
    var intervalInputs = document.querySelectorAll("[data-plan-interval-input]");

    function applyInterval(interval) {
        var isAnnual = interval === "annual";

        Array.prototype.forEach.call(switchBtns, function (btn) {
            var active = btn.getAttribute("data-pricing-interval") === interval;
            btn.classList.toggle("is-active", active);
            btn.setAttribute("aria-pressed", active ? "true" : "false");
        });

        Array.prototype.forEach.call(monthlyEls, function (el) {
            el.classList.toggle("is-hidden", isAnnual);
        });

        Array.prototype.forEach.call(annualEls, function (el) {
            el.classList.toggle("is-hidden", !isAnnual);
        });

        Array.prototype.forEach.call(intervalInputs, function (input) {
            input.value = isAnnual ? "annual" : "monthly";
        });

        if (savingsNote) {
            savingsNote.textContent = isAnnual
                ? "Annual USD billing active — save ~16% compared to 12 monthly payments."
                : "Switch to annual billing to save ~16% (2 months free on Pro and Business).";
        }
    }

    if (switchBtns.length) {
        Array.prototype.forEach.call(switchBtns, function (btn) {
            btn.addEventListener("click", function () {
                var target = btn.getAttribute("data-pricing-interval");
                if (target === "monthly" || target === "annual") {
                    applyInterval(target);
                }
            });
        });
    }

    /* ---------------------------------------- Accessible Pricing FAQ */
    var accordion = document.querySelector("[data-pricing-faq]");
    if (!accordion) return;

    var items = Array.prototype.slice.call(accordion.querySelectorAll(".faq-item"));
    var triggers = Array.prototype.slice.call(accordion.querySelectorAll(".faq-trigger"));

    function setFaqState(item, open) {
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

    items.forEach(function (item, idx) {
        setFaqState(item, idx === 0);
    });

    triggers.forEach(function (trigger, idx) {
        trigger.addEventListener("click", function () {
            var parentItem = trigger.closest(".faq-item");
            if (!parentItem) return;

            var currentlyOpen = trigger.getAttribute("aria-expanded") === "true";
            items.forEach(function (item) {
                setFaqState(item, false);
            });
            if (!currentlyOpen) {
                setFaqState(parentItem, true);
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
