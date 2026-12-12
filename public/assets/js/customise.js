/* Toyaab Handle - Phase 14.2 Customisation Studio Live Preview & Controls.
   CSP compliant: zero eval, zero inline event strings, zero raw innerHTML. */
(function () {
    "use strict";

    var previewEl = document.getElementById("customise-live-preview");
    var previewFrame = document.getElementById("customise-preview-frame");
    var lockBanner = document.getElementById("customise-preview-lock-banner");
    var form = document.getElementById("customise-style-form");
    var hexPattern = /^#[0-9A-Fa-f]{6}$/;

    function contrastInk(hex) {
        if (!hexPattern.test(hex)) return "#FFFFFF";
        var r = parseInt(hex.slice(1, 3), 16) / 255;
        var g = parseInt(hex.slice(3, 5), 16) / 255;
        var b = parseInt(hex.slice(5, 7), 16) / 255;
        var lin = function (c) { return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4); };
        var lum = 0.2126 * lin(r) + 0.7152 * lin(g) + 0.0722 * lin(b);
        return lum > 0.42 ? "#0F172A" : "#FFFFFF";
    }

    function replaceClassWithPrefix(el, prefix, nextVal) {
        if (!el || !nextVal) return;
        var remove = [];
        el.classList.forEach(function (cls) {
            if (cls.indexOf(prefix) === 0) remove.push(cls);
        });
        remove.forEach(function (cls) { el.classList.remove(cls); });
        el.classList.add(prefix + nextVal);
    }

    function syncActiveStates() {
        if (!form) return;
        var radios = form.querySelectorAll("input[type='radio']");
        Array.prototype.forEach.call(radios, function (radio) {
            var card = radio.closest(".theme-studio-card, .preset-pill-option");
            if (card) {
                card.classList.toggle("is-active", !!radio.checked);
            }
        });
    }

    function applyColorOverrides() {
        if (!previewEl || !form) return;
        var controls = form.querySelectorAll("[data-color-field]");
        var hasCustomBg = false;

        Array.prototype.forEach.call(controls, function (box) {
            var cssVar = box.getAttribute("data-css-var") || "";
            var field = box.getAttribute("data-color-field") || "";
            var hexInput = box.querySelector("[data-color-hex]");
            var defaultToggle = box.querySelector("[data-color-default]");
            if (!cssVar || !hexInput) return;

            var useDefault = !!(defaultToggle && defaultToggle.checked);
            var val = hexInput.value.trim().toUpperCase();

            if (!useDefault && hexPattern.test(val)) {
                previewEl.style.setProperty(cssVar, val);
                if (field === "accent_color") {
                    previewEl.style.setProperty("--p-accent-ink", contrastInk(val));
                } else if (field === "button_color") {
                    previewEl.style.setProperty("--p-btn-ink", contrastInk(val));
                } else if (field === "text_color") {
                    previewEl.style.setProperty("--p-soft", "color-mix(in srgb, " + val + " 72%, transparent)");
                } else if (field === "bg_color") {
                    hasCustomBg = true;
                }
            } else {
                previewEl.style.removeProperty(cssVar);
                if (field === "accent_color") previewEl.style.removeProperty("--p-accent-ink");
                if (field === "button_color") previewEl.style.removeProperty("--p-btn-ink");
                if (field === "text_color") previewEl.style.removeProperty("--p-soft");
            }
        });

        previewEl.classList.toggle("has-custom-bg", hasCustomBg);
    }

    if (form && previewEl) {
        var classMap = [
            ["theme", "theme-"],
            ["background_style", "bg-"],
            ["button_style", "btns-"],
            ["text_align", "align-"],
            ["avatar_shape", "avatar-"],
            ["card_style", "cards-"],
            ["font_family", "font-"],
            ["title_size", "title-"],
            ["content_spacing", "space-"],
            ["profile_width", "width-"],
            ["avatar_presentation", "avatarfx-"]
        ];

        classMap.forEach(function (pair) {
            var field = pair[0];
            var prefix = pair[1];
            var inputs = form.querySelectorAll("[name='" + field + "']");
            Array.prototype.forEach.call(inputs, function (el) {
                var applyFieldClass = function () {
                    if (el.disabled) return;
                    replaceClassWithPrefix(previewEl, prefix, el.value);
                    if (lockBanner) lockBanner.hidden = true;
                    syncActiveStates();
                };
                el.addEventListener("change", applyFieldClass);
                if (field === "theme" && el.type === "radio") {
                    el.addEventListener("click", applyFieldClass);
                }
            });
        });

        // Personal users can click "Preview" on locked Pro/Business themes without saving.
        var previewButtons = form.querySelectorAll("[data-preview-theme]");
        Array.prototype.forEach.call(previewButtons, function (btn) {
            btn.addEventListener("click", function () {
                var slug = btn.getAttribute("data-preview-theme") || "";
                var label = btn.getAttribute("data-preview-label") || slug;
                if (!slug) return;
                replaceClassWithPrefix(previewEl, "theme-", slug);
                if (lockBanner) {
                    lockBanner.hidden = false;
                    lockBanner.textContent = "Previewing \"" + label + "\" (Pro & Business theme). Upgrade your plan to save and publish this theme.";
                }
            });
        });

        // Color pickers <-> hex inputs <-> default checkboxes.
        var colorBoxes = form.querySelectorAll("[data-color-field]");
        Array.prototype.forEach.call(colorBoxes, function (box) {
            var picker = box.querySelector("[data-color-picker]");
            var hexInput = box.querySelector("[data-color-hex]");
            var defaultToggle = box.querySelector("[data-color-default]");
            if (!picker || !hexInput) return;

            picker.addEventListener("input", function () {
                if (picker.disabled) return;
                hexInput.value = picker.value.toUpperCase();
                if (defaultToggle) defaultToggle.checked = false;
                applyColorOverrides();
            });

            hexInput.addEventListener("input", function () {
                if (hexInput.disabled) return;
                var val = hexInput.value.trim().toUpperCase();
                if (hexPattern.test(val)) {
                    picker.value = val;
                    if (defaultToggle) defaultToggle.checked = false;
                }
                applyColorOverrides();
            });

            if (defaultToggle) {
                defaultToggle.addEventListener("change", function () {
                    if (defaultToggle.disabled) return;
                    if (defaultToggle.checked) {
                        hexInput.value = "";
                    } else if (!hexPattern.test(hexInput.value.trim())) {
                        hexInput.value = picker.value.toUpperCase();
                    }
                    applyColorOverrides();
                });
            }
        });

        syncActiveStates();
        applyColorOverrides();
    }

    // Mobile / Desktop preview frame switch.
    var vpButtons = document.querySelectorAll("[data-preview-viewport]");
    if (previewFrame && vpButtons.length) {
        Array.prototype.forEach.call(vpButtons, function (btn) {
            btn.addEventListener("click", function () {
                var mode = btn.getAttribute("data-preview-viewport");
                previewFrame.classList.toggle("is-mobile", mode === "mobile");
                Array.prototype.forEach.call(vpButtons, function (other) {
                    var active = other === btn;
                    other.classList.toggle("is-active", active);
                    other.setAttribute("aria-pressed", active ? "true" : "false");
                });
            });
        });
    }

    // Dynamic structured-items helper hint inside section editor.
    var secSelect = document.getElementById("section-type-select");
    var secHint = document.getElementById("section-items-hint");
    if (secSelect && secHint) {
        secSelect.addEventListener("change", function () {
            var opt = secSelect.options[secSelect.selectedIndex];
            var nextHint = opt ? opt.getAttribute("data-item-hint") : "";
            if (nextHint) secHint.textContent = nextHint;
        });
    }
})();
