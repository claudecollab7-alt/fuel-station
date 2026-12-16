(function (window, document) {
    "use strict";

    var TYPES = {
        success:   { icon: "✓" },
        danger:    { icon: "×" },
        error:     { icon: "×" },
        warning:   { icon: "!" },
        info:      { icon: "i" },
        primary:   { icon: "●" },
        secondary: { icon: "●" },
        dark:      { icon: "●" },
        light:     { icon: "●" },
        loading:   { icon: "↻" }
    };

    function container() {
        var element = document.getElementById("global-toaster");
        if (!element) {
            element = document.createElement("div");
            element.id = "global-toaster";
            element.className = "global-toaster";
            element.setAttribute("aria-live", "polite");
            document.body.appendChild(element);
        }
        return element;
    }

    function showToast(message, options) {
        options = options || {};

        var type = TYPES[options.type] ? options.type : "info";
        var config = TYPES[type];
        var duration = options.duration === undefined ? 3 : Number(options.duration);
        if (!isFinite(duration) || duration < 0) duration = 3;
        if (type === "loading" && options.duration === undefined) duration = 0;

        var toast = document.createElement("div");
        toast.className = "global-toast " + type;
        toast.setAttribute("role", type === "danger" || type === "error" ? "alert" : "status");

        var icon = document.createElement("div");
        icon.className = "global-toast-icon";
        icon.textContent = config.icon;

        var body = document.createElement("div");
        body.className = "global-toast-body";
        if (options.title) {
            var title = document.createElement("div");
            title.className = "global-toast-title";
            title.textContent = String(options.title);
            body.appendChild(title);
        }
        var messageElement = document.createElement("div");
        messageElement.className = "global-toast-message";
        messageElement.textContent = String(message);
        body.appendChild(messageElement);

        var closeButton = document.createElement("button");
        closeButton.type = "button";
        closeButton.className = "global-toast-close";
        closeButton.innerHTML = "&times;";
        closeButton.setAttribute("aria-label", "Close notification");

        toast.appendChild(icon);
        toast.appendChild(body);
        if (options.closeButton !== false) toast.appendChild(closeButton);

        var progress = null;
        var timer = null;
        var remaining = duration * 1000;
        var startedAt = 0;
        var closed = false;

        if (duration > 0) {
            progress = document.createElement("div");
            progress.className = "global-toast-progress";
            progress.style.animationDuration = duration + "s";
            toast.appendChild(progress);
        }

        function close() {
            if (closed) return;
            closed = true;
            if (timer) window.clearTimeout(timer);
            toast.classList.add("is-closing");
            window.setTimeout(function () {
                if (toast.parentNode) toast.parentNode.removeChild(toast);
            }, 210);
        }

        function startTimer() {
            if (remaining <= 0 || closed) return;
            startedAt = Date.now();
            timer = window.setTimeout(close, remaining);
            if (progress) progress.style.animationPlayState = "running";
        }

        function pauseTimer() {
            if (!timer || closed) return;
            window.clearTimeout(timer);
            timer = null;
            remaining -= Date.now() - startedAt;
            if (progress) progress.style.animationPlayState = "paused";
        }

        closeButton.addEventListener("click", close);
        toast.addEventListener("mouseenter", pauseTimer);
        toast.addEventListener("mouseleave", startTimer);
        container().appendChild(toast);
        startTimer();

        return {
            element: toast,
            close: close,
            update: function (newMessage) {
                messageElement.textContent = String(newMessage);
            }
        };
    }

    window.showToast = showToast;

    /*
    * Errors are shown only through the toast, never as inline text. Pages keep a hidden
    * alert box for their messages (class "alert alert-danger", or an "alert-warning" box
    * whose id ends in Error / Message / Msg / Alert); when a page fills one and reveals
    * it, the text is shown as a toast and the box stays hidden. Informational notices
    * (ids containing notice / info / warning / setup / note / access) are left alone.
    */
    var SINK_ID = /(error|message|msg|alert)$/i;
    var NOTICE_ID = /(notice|info|warning|setup|note|access)/i;

    function sinkCandidate(element) {
        if (!element || element.nodeType !== 1 || !element.classList || !element.classList.contains("alert")) return false;
        if (element.hasAttribute("data-keep-inline")) return false;
        var id = element.id || "";
        if (element.classList.contains("alert-danger")) return !NOTICE_ID.test(id) || /error$/i.test(id);
        return element.classList.contains("alert-warning") && SINK_ID.test(id) && !NOTICE_ID.test(id);
    }

    /* Only boxes that start hidden are message sinks; always-visible notices stay as they are. */
    function markSinks(root) {
        if (!root || root.nodeType !== 1) return;
        var list = [];
        if (root.hasAttribute("hidden")) list.push(root);
        Array.prototype.push.apply(list, root.querySelectorAll(".alert[hidden]"));
        list.forEach(function (element) {
            if (sinkCandidate(element)) element.setAttribute("data-toast-sink", "1");
        });
    }

    function isErrorSink(element) {
        return !!element && element.nodeType === 1 && element.getAttribute("data-toast-sink") === "1";
    }

    function flushSink(element) {
        if (!isErrorSink(element) || element.hidden) return;
        var text = String(element.textContent || "").replace(/\s+/g, " ").trim();
        if (!text) return;
        element.hidden = true;
        showToast(text, {
            type: element.classList.contains("alert-danger") ? "danger" : "warning",
            duration: 6
        });
    }

    function sinkOf(node) {
        while (node && node.nodeType !== 1) node = node.parentNode;
        while (node && node !== document.body) {
            if (isErrorSink(node)) return node;
            node = node.parentNode;
        }
        return null;
    }

    function watchSinks() {
        if (!window.MutationObserver || !document.body || window.__toastSinkObserver) return;
        markSinks(document.body);
        window.__toastSinkObserver = new MutationObserver(function (records) {
            records.forEach(function (record) {
                Array.prototype.forEach.call(record.addedNodes || [], markSinks);
                var sink = sinkOf(record.target);
                if (sink) flushSink(sink);
            });
        });
        window.__toastSinkObserver.observe(document.body, {
            subtree: true, childList: true, characterData: true,
            attributes: true, attributeFilter: ["hidden"]
        });
        markSinks(document.body);
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", watchSinks);
    } else {
        watchSinks();
    }
})(window, document);
