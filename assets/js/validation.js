    (function (window, document) {
        "use strict";

        /*
        * Numeric text inputs: use <input type="text" inputmode="decimal" data-validation="number">.
        * Decimal places come from data-decimal-places, otherwise from the step attribute
        * (step="0.001" -> 3 places, step="1" or no step -> whole numbers). min / max are enforced
        * on change, and a min >= 0 blocks the minus sign. Fields added later are bound automatically.
        * Load with <script src="assets/js/validation.js" data-numeric-only></script> to bind only
        * numeric fields (no required-field or form handling).
        */
        var currentScript = document.currentScript;
        var numericOnly = !!(currentScript && currentScript.hasAttribute("data-numeric-only"));
        if (window.Validation) {
            if (numericOnly) window.Validation.bindNumber(document);
            else window.Validation.init(document);
            return;
        }

        /*
        * Custom messages:
        * Validation.setMessages({ required: "Please complete this field." });
        * Validation.validateForm(form, { required: "Please complete this field." });
        * <input required data-required-message="Customer name is required.">
        */

        var PATTERNS = {
            mobile: /^[6-9][0-9]{9}$/,
            email: /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/,
            pan: /^[A-Z]{5}[0-9]{4}[A-Z]$/,
            aadhaar: /^[2-9][0-9]{11}$/,
            gst: /^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/,
            pincode: /^[1-9][0-9]{5}$/,
            integer: /^-?[0-9]+$/,
            number: /^-?[0-9.]*$/,
            decimal: /^-?(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)$/,
            password: /^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}$/
        };

        var MESSAGES = {
            required: "This field is required.",
            mobile: "Enter a valid 10-digit mobile number.",
            email: "Enter a valid email address.",
            pan: "Enter a valid PAN number.",
            aadhaar: "Enter a valid 12-digit Aadhaar number.",
            gst: "Enter a valid GST number.",
            pincode: "Enter a valid 6-digit pincode.",
            integer: "Enter a valid whole number.",
            number: "Enter a valid number.",
            decimal: "Enter a valid decimal number.",
            password: "Use 8+ characters with uppercase, lowercase, number and special character.",
            regex: "Enter a valid value."
        };


        function fieldContainer(field) {
            if (!field || !field.closest) return null;
            return field.closest(".field, .auth-field");
        }

        function fieldLabel(field) {
            var container = fieldContainer(field);
            var label = container ? container.querySelector("label") : null;

            if (!label && field.id) {
                try {
                    label = document.querySelector(
                        'label[for="' + String(field.id).replace(/"/g, '\\"') + '"]'
                    );
                } catch (error) {}
            }

            if (!label) return "";

            return String(label.textContent || "")
                .replace(/\s*\*\s*$/, "")
                .trim();
        }

        function markRequiredField(field) {
            if (!field || !(field.required || field.hasAttribute("data-number-required"))) return;

            var container = fieldContainer(field);
            if (!container) return;

            container.classList.add("is-required");

            var label = container.querySelector("label");
            if (
                label &&
                (
                    /\*\s*$/.test(String(label.textContent || "")) ||
                    label.querySelector(".required-star")
                )
            ) {
                container.classList.add("has-manual-required-star");
            }
        }

        function setInvalidState(field, invalid) {
            var container = fieldContainer(field);
            var control = displayControl(field);

            if (container) {
                container.classList.toggle("is-invalid", Boolean(invalid));
            }

            if (control && control.classList) {
                control.classList.toggle("is-invalid", Boolean(invalid));
            }

            if (field && field.classList) {
                field.classList.toggle("is-invalid", Boolean(invalid));
            }

            if (field && field._globalSelect && field._globalSelect.wrapper) {
                field._globalSelect.wrapper.classList.toggle(
                    "is-invalid",
                    Boolean(invalid)
                );
            }
        }

        function rulesFor(field) {
            var rules = (field.getAttribute("data-validation") || "")
                .split(/[|,\s]+/).filter(Boolean);
            if ((field.required || field.hasAttribute("data-number-required")) && rules.indexOf("required") === -1) rules.unshift("required");
            return rules;
        }

        function messageFor(field, rule, messages) {
            var fieldMessage = field.getAttribute("data-" + rule + "-message") ||
                field.getAttribute("data-validation-message");
            if (fieldMessage) return fieldMessage;

            var form = field.form;
            var formAttribute = form ? form.getAttribute("data-" + rule + "-message") : "";
            if (formAttribute) return formAttribute;

            var supplied = messages || (form && form._validationMessages) || {};

            if (supplied[rule]) {
                return supplied[rule];
            }

            if (rule === "required") {
                var label = fieldLabel(field);
                if (label) return label + " is required.";
            }

            return MESSAGES[rule] || "Enter a valid value.";
        }

        function formatPan(value) {
            var raw = String(value || "").replace(/[^a-zA-Z0-9]/g, "").toUpperCase();
            var formatted = "";
            for (var i = 0; i < raw.length && formatted.length < 10; i += 1) {
                var position = formatted.length;
                var alphabetPosition = position < 5 || position === 9;
                if ((alphabetPosition && /[A-Z]/.test(raw[i])) ||
                    (!alphabetPosition && /[0-9]/.test(raw[i]))) {
                    formatted += raw[i];
                }
            }
            return formatted;
        }

        function formatAadhaar(value) {
            var digits = String(value || "").replace(/\D/g, "").slice(0, 12);
            return digits.replace(/(\d{4})(?=\d)/g, "$1 ");
        }

        function gstCharacterAllowed(position, character) {
            character = String(character || "").toUpperCase();

            if (position === 0 || position === 1) {
                return /[0-9]/.test(character);
            }
            if (position >= 2 && position <= 6) {
                return /[A-Z]/.test(character);
            }
            if (position >= 7 && position <= 10) {
                return /[0-9]/.test(character);
            }
            if (position === 11) {
                return /[A-Z]/.test(character);
            }
            if (position === 12) {
                return /[1-9A-Z]/.test(character);
            }
            if (position === 13) {
                return character === "Z";
            }
            if (position === 14) {
                return /[0-9A-Z]/.test(character);
            }
            return false;
        }

        function formatGst(value) {
            var raw = String(value || "")
                .replace(/[^a-zA-Z0-9]/g, "")
                .toUpperCase();
            var formatted = "";

            for (var i = 0; i < raw.length && formatted.length < 15; i += 1) {
                if (gstCharacterAllowed(formatted.length, raw[i])) {
                    formatted += raw[i];
                }
            }

            return formatted.slice(0, 15);
        }

        function numberPlaces(field) {
            var attr = field.getAttribute("data-decimal-places");
            if (attr !== null && attr !== "") {
                var n = Number(attr);
                return Number.isInteger(n) && n >= 0 ? Math.min(n, 8) : 2;
            }
            var step = String(field.getAttribute("step") || "");
            if (step === "" || step === "any") return step === "any" ? 3 : 0;
            var dot = step.indexOf(".");
            return dot === -1 ? 0 : Math.min(step.length - dot - 1, 8);
        }

        function numberBound(field, name) {
            var raw = field.getAttribute(name);
            if (raw === null || raw === "") return null;
            var n = Number(raw);
            return Number.isFinite(n) ? n : null;
        }

        function numberAllowsNegative(field) {
            var min = numberBound(field, "min");
            return min === null || min < 0;
        }

        function numberRangeMessage(field, value) {
            var n = Number(value), min = numberBound(field, "min"), max = numberBound(field, "max");
            if (!Number.isFinite(n)) return MESSAGES.number;
            if (min !== null && n < min) return "Enter a value of " + min + " or more.";
            if (max !== null && n > max) return "Enter a value of " + max + " or less.";
            return "";
        }

        function decimalPlaces(field) {
            var places = Number(field.getAttribute("data-decimal-places") || 2);
            if (!Number.isInteger(places) || places < 0) places = 2;
            return Math.min(places, 8);
        }

        function formatDecimal(value, places) {
            var text = String(value || "").replace(/[^0-9.-]/g, "");
            var negative = text.charAt(0) === "-";
            text = text.replace(/-/g, "");
            var dot = text.indexOf(".");
            var integerPart = (dot === -1 ? text : text.slice(0, dot)).replace(/\D/g, "");
            var fractionPart = dot === -1 ? "" : text.slice(dot + 1).replace(/\D/g, "").slice(0, places);
            return (negative ? "-" : "") + integerPart +
                (dot !== -1 && places > 0 ? "." + fractionPart : "");
        }

        function valueForRule(rule, value, field) {
            if (rule === "aadhaar") return value.replace(/\s/g, "");
            if (rule === "number") {
                var np = numberPlaces(field);
                var numberPattern = np === 0
                    ? /^-?[0-9]+$/
                    : new RegExp("^-?(?:[0-9]+(?:\\.[0-9]{1," + np + "})?|\\.[0-9]{1," + np + "})$");
                return numberPattern.test(value) ? value : "__INVALID_NUMBER__";
            }
            if (rule === "decimal") {
                var places = decimalPlaces(field);
                var decimalPattern = places === 0
                    ? /^-?[0-9]+$/
                    : new RegExp("^-?(?:[0-9]+(?:\\.[0-9]{1," + places + "})?|\\.[0-9]{1," + places + "})$");
                return decimalPattern.test(value) ? value : "__INVALID_DECIMAL__";
            }
            return value;
        }

        function displayControl(field) {
            if (field._globalSelect && field._globalSelect.input) {
                return field._globalSelect.input;
            }
            return field;
        }

        function errorAnchor(field) {
            if (field._globalSelect && field._globalSelect.wrapper) {
                return field._globalSelect.wrapper;
            }
            if (field.parentElement && field.parentElement.classList.contains("password-wrap")) {
                return field.parentElement;
            }
            return field;
        }

        function errorElement(field, create) {
            var id = field.getAttribute("data-error-id");

            if (id) {
                return document.getElementById(id);
            }

            var anchor = errorAnchor(field);
            var next = anchor ? anchor.nextElementSibling : null;

            if (next && next.classList.contains("validation-error")) {
                return next;
            }

            if (create === false || !anchor) {
                return null;
            }

            var error = document.createElement("small");
            error.className = "validation-error";
            error.setAttribute("role", "alert");
            anchor.insertAdjacentElement("afterend", error);

            return error;
        }

        function showError(field, message) {
            /* Numeric fields report through the app toast, never with inline text. */
            if (rulesFor(field).indexOf("number") !== -1) {
                if (window.showToast) window.showToast(message, { type: "danger" });
                return;
            }
            field.setAttribute("aria-invalid", "true");

            var control = displayControl(field);
            if (control) {
                control.setAttribute("aria-invalid", "true");
            }

            setInvalidState(field, true);

            var error = errorElement(field, true);
            if (error) {
                error.textContent = message;
                error.classList.add("is-visible");
            }
        }

        function clearError(field) {
            field.removeAttribute("aria-invalid");

            var control = displayControl(field);
            if (control) {
                control.removeAttribute("aria-invalid");
            }

            setInvalidState(field, false);

            var error = errorElement(field, false);
            if (error) {
                error.textContent = "";
                error.classList.remove("is-visible");
            }
        }

        function validateField(field, silent, messages) {
            if (field.disabled) return true;
            var value = String(field.value || "").trim();
            var rules = rulesFor(field);

            if (rules.indexOf("required") !== -1 && value === "") {
                if (!silent) showError(field, messageFor(field, "required", messages));
                return false;
            }
            if (value === "") {
                clearError(field);
                return true;
            }

            for (var i = 0; i < rules.length; i += 1) {
                var rule = rules[i];
                if (PATTERNS[rule] && !PATTERNS[rule].test(valueForRule(rule, value, field))) {
                    if (!silent) showError(field, messageFor(field, rule, messages));
                    return false;
                }
            }

            if (rules.indexOf("number") !== -1) {
                /* 0 and empty are always valid for optional fields; only mandatory fields are range-checked. */
                var rangeMessage = (!field.required && Number(value) === 0) ? "" : numberRangeMessage(field, value);
                if (rangeMessage) {
                    if (!silent) showError(field, rangeMessage);
                    return false;
                }
            }

            var customRegex = field.getAttribute("data-regex");
            if (customRegex) {
                try {
                    var flags = field.getAttribute("data-regex-flags") || "";
                    if (!(new RegExp(customRegex, flags)).test(value)) {
                        if (!silent) showError(field, messageFor(field, "regex", messages));
                        return false;
                    }
                } catch (error) {
                    if (!silent) showError(field, "Invalid validation pattern configuration.");
                    return false;
                }
            }
            clearError(field);
            return true;
        }

        function isControlKey(event) {
            return event.ctrlKey || event.metaKey || event.altKey ||
                ["Backspace", "Delete", "Tab", "Escape", "Enter", "ArrowLeft",
                "ArrowRight", "ArrowUp", "ArrowDown", "Home", "End"].indexOf(event.key) !== -1;
        }

        function restrictKeydown(event) {
            if (!event || !event.target) return;

            var key = (typeof event.key === "string") ? event.key : "";
            if (isControlKey(event) || key.length !== 1) return;

            var rules = rulesFor(event.target);
            var value = String(event.target.value == null ? "" : event.target.value);

            if (rules.some(function (rule) {
                return ["mobile", "aadhaar", "pincode"].indexOf(rule) !== -1;
            }) && !/[0-9]/.test(key)) {
                event.preventDefault();
            }
            var digitPosition = value.slice(0, event.target.selectionStart || 0).replace(/\D/g, "").length;
            if ((rules.indexOf("mobile") !== -1 && digitPosition === 0 && !/[6-9]/.test(key)) ||
                (rules.indexOf("aadhaar") !== -1 && digitPosition === 0 && !/[2-9]/.test(key)) ||
                (rules.indexOf("pincode") !== -1 && digitPosition === 0 && !/[1-9]/.test(key))) {
                event.preventDefault();
            }
            if (rules.indexOf("integer") !== -1 &&
                !(/[0-9]/.test(key) || (key === "-" && event.target.selectionStart === 0 &&
                    value.indexOf("-") === -1))) {
                event.preventDefault();
            }
            if (rules.indexOf("number") !== -1) {
                var places = numberPlaces(event.target);
                var okKey = /[0-9]/.test(key) ||
                    (key === "." && places > 0 && value.indexOf(".") === -1) ||
                    (key === "-" && numberAllowsNegative(event.target) && (event.target.selectionStart || 0) === 0 && value.indexOf("-") === -1);
                if (!okKey) event.preventDefault();
            }
            if (rules.indexOf("decimal") !== -1) {
                if (!/[0-9.-]/.test(key) || (key === "." && value.indexOf(".") !== -1) ||
                    (key === "-" && event.target.selectionStart !== 0)) {
                    event.preventDefault();
                }
            }
            if (rules.indexOf("pan") !== -1) {
                var beforeCursor = value.slice(0, event.target.selectionStart || 0)
                    .replace(/[^a-zA-Z0-9]/g, "");
                var panPosition = beforeCursor.length;
                var needsAlphabet = panPosition < 5 || panPosition === 9;
                if ((needsAlphabet && !/[a-zA-Z]/.test(key)) ||
                    (!needsAlphabet && !/[0-9]/.test(key)) || panPosition >= 10) {
                    event.preventDefault();
                }
            }
            if (rules.indexOf("gst") !== -1) {
                var selectionStart = event.target.selectionStart || 0;
                var selectionEnd = event.target.selectionEnd || 0;
                var hasSelection = selectionStart !== selectionEnd;
                var beforeCursor = value.slice(0, selectionStart)
                    .replace(/[^a-zA-Z0-9]/g, "");
                var gstPosition = beforeCursor.length;
                var upperKey = key.toUpperCase();

                if (!gstCharacterAllowed(gstPosition, upperKey)) {
                    event.preventDefault();
                    return;
                }

                var gstValue = value.replace(/[^a-zA-Z0-9]/g, "");
                if (gstValue.length >= 15 && !hasSelection) {
                    event.preventDefault();
                }
            }
        }

        function sanitizeField(field) {
            var rules = rulesFor(field);
            var value = field.value;

            if (rules.indexOf("email") !== -1) value = value.replace(/\s/g, "");
            if (rules.indexOf("mobile") !== -1) value = value.replace(/\D/g, "").slice(0, 10);
            if (rules.indexOf("aadhaar") !== -1) value = formatAadhaar(value);
            if (rules.indexOf("pincode") !== -1) value = value.replace(/\D/g, "").slice(0, 6);
            if (rules.indexOf("pan") !== -1) value = formatPan(value);
            if (rules.indexOf("gst") !== -1) value = formatGst(value);
            if (rules.indexOf("integer") !== -1) value = value.replace(/(?!^-)[^0-9]/g, "");
            if (rules.indexOf("decimal") !== -1) value = formatDecimal(value, decimalPlaces(field));
            if (rules.indexOf("number") !== -1) {
                value = formatDecimal(value, numberPlaces(field));
                if (!numberAllowsNegative(field)) value = value.replace(/-/g, "");
            }
            field.value = value;
            if (value !== "" && rules.indexOf("password") !== -1) validateField(field, false);
            else if (value !== "") validateField(field, true);
            else clearError(field);
            return value;
        }

        function sanitizeInput(event) {
            sanitizeField(event.target);
        }

        function validateForm(form, messages) {
            if (messages && typeof messages === "object") {
                form._validationMessages = messages;
            }
            var valid = true;
            var firstInvalid = null;
            var fields = form.querySelectorAll("[data-validation], [data-regex], [required]");
            Array.prototype.forEach.call(fields, function (field) {
                if (!validateField(field, false, messages)) {
                    valid = false;
                    if (!firstInvalid) firstInvalid = field;
                }
            });
            if (firstInvalid) {
                if (firstInvalid._globalSelect) firstInvalid._globalSelect.focus();
                else firstInvalid.focus();
            }
            return valid;
        }

        function fieldByName(form, name) {
            var field = form.elements.namedItem(name);
            if (field && field.length && !field.tagName) field = field[0];
            if (field) return field;
            return form.querySelector('[name="' + String(name).replace(/"/g, '\\"') + '[]"]');
        }

        function applyErrors(form, errors) {
            var firstInvalid = null;
            Object.keys(errors || {}).forEach(function (name) {
                var field = fieldByName(form, name);
                if (!field) return;
                showError(field, String(errors[name] || "Enter a valid value."));
                if (!firstInvalid) firstInvalid = field;
            });
            if (firstInvalid) {
                if (firstInvalid._globalSelect) firstInvalid._globalSelect.focus();
                else firstInvalid.focus();
            }
            return firstInvalid !== null;
        }

        function clearForm(form) {
            var fields = form.querySelectorAll("[data-validation], [data-regex], [required], [aria-invalid='true']");
            Array.prototype.forEach.call(fields, clearError);
        }

        function setMessages(messages) {
            if (!messages || typeof messages !== "object") return;
            Object.keys(messages).forEach(function (rule) {
                if (typeof messages[rule] === "string" && messages[rule].trim() !== "") {
                    MESSAGES[rule] = messages[rule];
                }
            });
        }

        function addPattern(name, pattern, message) {
            name = String(name || "").trim();
            if (!name) return false;
            if (!(pattern instanceof RegExp)) {
                try { pattern = new RegExp(String(pattern)); } catch (error) { return false; }
            }
            PATTERNS[name] = pattern;
            if (typeof message === "string" && message.trim() !== "") MESSAGES[name] = message;
            return true;
        }

        function numberFields(root) {
            var list = [];
            if (!root) return list;
            if (root.nodeType === 1 && root.matches && root.matches('[data-validation~="number"]')) list.push(root);
            if (root.querySelectorAll) {
                Array.prototype.push.apply(list, root.querySelectorAll('[data-validation~="number"]'));
            }
            return list;
        }

        /* Validate every numeric field inside root; the first problem is shown as a toast. */
        function checkNumbers(root) {
            var firstInvalid = null;
            numberFields(root || document).forEach(function (field) {
                if (firstInvalid) return;
                if (!validateField(field, false)) firstInvalid = field;
            });
            if (firstInvalid && firstInvalid.focus) firstInvalid.focus();
            return firstInvalid === null;
        }

        function bindNumberForm(form) {
            if (!form || form.getAttribute("data-number-form-bound") === "1") return;
            form.setAttribute("data-number-form-bound", "1");
            form.addEventListener("submit", function (event) {
                if (!checkNumbers(form)) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                }
            }, true);
        }

        function bindNumber(root) {
            root = root || document;
            var list = [];
            if (root.nodeType === 1 && root.matches && root.matches('[data-validation~="number"]')) list.push(root);
            if (root.querySelectorAll) {
                Array.prototype.push.apply(list, root.querySelectorAll('[data-validation~="number"]'));
            }
            list.forEach(function (field) {
                if (field.getAttribute("data-number-bound") === "1") return;
                field.setAttribute("data-number-bound", "1");
                /*
                * Numeric fields never use the browser's own validation bubbles: drop
                * required / pattern and report every problem through the toast instead.
                */
                field.removeAttribute("pattern");
                if (field.required) {
                    field.setAttribute("data-number-required", "1");
                    field.removeAttribute("required");
                    field.setAttribute("aria-required", "true");
                }
                bindNumberForm(field.form);
                if (!field.getAttribute("inputmode")) field.setAttribute("inputmode", numberPlaces(field) > 0 ? "decimal" : "numeric");
                if (field.getAttribute("data-validation-bound") === "1") return;
                field.setAttribute("data-validation-bound", "1");
                field.addEventListener("keydown", restrictKeydown);
                field.addEventListener("input", sanitizeInput);
            });
        }

        function watchNumbers() {
            if (!window.MutationObserver || !document.body || window.__validationObserver) return;
            window.__validationObserver = new MutationObserver(function (records) {
                records.forEach(function (record) {
                    Array.prototype.forEach.call(record.addedNodes, function (node) {
                        if (node.nodeType === 1) bindNumber(node);
                    });
                });
            });
            window.__validationObserver.observe(document.body, { childList: true, subtree: true });
        }

        function init(root, messages) {
            bindNumber(root || document);
            root = root || document;
            if (messages) setMessages(messages);
            var fields = root.querySelectorAll("[data-validation], [data-regex], [required]");
            Array.prototype.forEach.call(fields, function (field) {
                markRequiredField(field);

                if (field.getAttribute("data-validation-bound") === "1") return;

                field.setAttribute("data-validation-bound", "1");
                field.addEventListener("keydown", restrictKeydown);
                field.addEventListener("input", sanitizeInput);

                field.addEventListener("change", function () {
                    /*
                     * Native select and Global Select both dispatch change.
                     * Revalidate only after a previous error, or when a valid
                     * value was chosen, so errors clear immediately.
                     */
                    var container = fieldContainer(field);
                    var wasInvalid =
                        field.getAttribute("aria-invalid") === "true" ||
                        (container && container.classList.contains("is-invalid")) ||
                        (field._globalSelect &&
                            field._globalSelect.wrapper.classList.contains("is-invalid"));

                    if (wasInvalid || String(field.value || "").trim() !== "") {
                        validateField(field, false);
                    }
                });

                field.addEventListener("blur", function () {
                    /*
                     * Global Select validates from its visible input blur.
                     * Avoid relying on the visually-hidden native select blur.
                     */
                    if (!field._globalSelect) {
                        validateField(field, false);
                    }
                });
            });

            var forms = root.querySelectorAll("form");
            Array.prototype.forEach.call(forms, function (form) {
                if (messages) form._validationMessages = messages;
                if (form.getAttribute("data-validation-form-bound") === "1") return;
                form.setAttribute("data-validation-form-bound", "1");
                form.addEventListener("submit", function (event) {
                    if (!validateForm(form)) event.preventDefault();
                });
            });
        }

        window.Validation = {
            init: init,
            bindNumber: bindNumber,
            checkNumbers: checkNumbers,
            validateField: validateField,
            validateForm: validateForm,
            formatField: sanitizeField,
            applyErrors: applyErrors,
            clearForm: clearForm,
            setMessages: setMessages,
            addPattern: addPattern,
            markRequiredField: markRequiredField,
            patterns: PATTERNS,
            messages: MESSAGES
        };

        function start() {
            if (numericOnly) bindNumber(document); else init(document);
            watchNumbers();
        }
        if (document.readyState === "loading") {
            document.addEventListener("DOMContentLoaded", start);
        } else {
            start();
        }
    })(window, document);
