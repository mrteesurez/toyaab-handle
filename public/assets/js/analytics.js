/* Toyaab Handle - Profile Visitor Analytics dashboard progressive UI (Phase 14.1).
   Works cleanly without JS; enhances custom date toggle and SVG chart readout when JS runs. */
(function () {
    "use strict";

    var customToggle = document.querySelector("[data-analytics-custom-toggle]");
    var customForm = document.getElementById("analytics-custom-form");

    if (customToggle && customForm) {
        customToggle.addEventListener("click", function () {
            var isHidden = customForm.hasAttribute("hidden");
            if (isHidden) {
                customForm.removeAttribute("hidden");
                customToggle.setAttribute("aria-expanded", "true");
                var startInput = customForm.querySelector("input[name='start']");
                if (startInput) startInput.focus();
            } else {
                customForm.setAttribute("hidden", "");
                customToggle.setAttribute("aria-expanded", "false");
            }
        });
    }

    var chartRoot = document.querySelector("[data-analytics-chart]");
    if (!chartRoot) return;

    var readout = document.getElementById("analytics-chart-readout");
    var bands = chartRoot.querySelectorAll("[data-analytics-day]");
    if (!readout || !bands.length) return;

    var defaultText = readout.getAttribute("data-default-readout") || readout.textContent;

    function showDay(band) {
        bands.forEach(function (el) { el.classList.remove("is-focused"); });
        band.classList.add("is-focused");

        var dateLabel = band.getAttribute("data-analytics-date") || "";
        var views = band.getAttribute("data-analytics-views") || "0";
        var unique = band.getAttribute("data-analytics-unique") || "0";
        var clicks = band.getAttribute("data-analytics-clicks") || "0";

        readout.textContent =
            dateLabel +
            " — Views: " + views +
            " · Est. unique visitors: " + unique +
            " · Link clicks: " + clicks;
    }

    function resetReadout() {
        bands.forEach(function (el) { el.classList.remove("is-focused"); });
        readout.textContent = defaultText;
    }

    bands.forEach(function (band) {
        band.addEventListener("mouseenter", function () { showDay(band); });
        band.addEventListener("focus", function () { showDay(band); });
        band.addEventListener("click", function () { showDay(band); });
    });

    chartRoot.addEventListener("mouseleave", resetReadout);
})();
