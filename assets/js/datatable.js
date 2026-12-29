(function (window, $, document) {

    
    "use strict";

    var ACTION = Object.freeze({
        COPY: 5,
        CSV: 6,
        EXCEL: 7,
        PDF: 8,
        PRINT: 9
    });

    function has(actions, actionId) {
        return (actions || []).map(Number).indexOf(Number(actionId)) !== -1;
    }

    function ensureAvailable() {
        if (!$ || !$.fn || !$.fn.DataTable) {
            if (typeof window.showToast === "function") {
                window.showToast("DataTables library could not be loaded.", { type: "danger", duration: 5 });
            }
            return false;
        }
        return true;
    }

    function debounce(fn, wait) {
        var timer = null;
        return function () {
            var context = this;
            var args = arguments;
            window.clearTimeout(timer);
            timer = window.setTimeout(function () {
                fn.apply(context, args);
            }, wait || 300);
        };
    }

    function createElement(tag, className, text) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = text;
        return node;
    }


    /* Shared responsive list cards, maintained inside datatable.js.
       Applies each table's own <th> labels after every draw; no extra script. */
    function syncResponsiveLabels(tableElement) {
        if (!tableElement || tableElement.nodeName !== "TABLE" ||
            tableElement.getAttribute("data-no-responsive") === "1") return;

        // DataTables can move, hide or clone THEAD after initialization.
        // Read the original DataTables column definitions first.
        var labels = [];
        if ($ && $.fn && $.fn.dataTable && $.fn.dataTable.isDataTable(tableElement)) {
            try {
                var api = $(tableElement).DataTable();
                api.columns().every(function (index) {
                    var cell = this.header();
                    var label = cell ? (cell.getAttribute("data-label") || cell.textContent || "") : "";
                    labels[index] = label.replace(/\s+/g, " ").trim();
                });
            } catch (ignore) { /* Allow plain HTML tables, too. */ }
        }
        if (!labels.length && tableElement.tHead && tableElement.tHead.rows.length) {
            var headerRow = tableElement.tHead.rows[tableElement.tHead.rows.length - 1];
            Array.prototype.forEach.call(headerRow.cells, function (cell, index) {
                labels[index] = (cell.getAttribute("data-label") || cell.textContent || "")
                    .replace(/\s+/g, " ").trim();
            });
        }
        if (!tableElement.tBodies.length) return;
        Array.prototype.forEach.call(tableElement.tBodies[0].rows, function (row) {
            if (row.classList.contains("child")) return;
            Array.prototype.forEach.call(row.cells, function (cell, index) {
                if (cell.tagName !== "TD" || cell.colSpan !== 1) return;
                var label = labels[index] || cell.getAttribute("data-label") || "Column " + (index + 1);
                cell.setAttribute("data-label", label);
            });
        });
    }

    function syncAllResponsiveLabels() {
        document.querySelectorAll(".app-datatable table, table.data-table, table.dataTable").forEach(syncResponsiveLabels);
    }

    function buildShell(tableElement, options) {
        var existing = tableElement.closest(".app-datatable");
        if (existing && existing._appControls) return existing._appControls;

        var shell = createElement("div", "app-datatable");
        tableElement.parentNode.insertBefore(shell, tableElement);

        var searchRow = null;
        var searchInput = null;

        /*
         * Pages that already provide their own search/filter controls can set
         * appSearch:false. In that case AppDataTable must not render a second
         * search box. DataTables searching itself stays enabled so the page can
         * still call table.search(...).draw().
         */
        if (options.appSearch !== false) {
            searchRow = createElement("div", "app-table-search-row");
            var searchLabel = createElement("label", "app-table-search-label");
            var searchCaption = createElement("span", "app-table-search-caption", options.appSearchLabel || "Search");
            searchInput = createElement("input", "app-table-search-input");
            searchInput.type = "search";
            searchInput.autocomplete = "off";
            searchInput.placeholder = options.appSearchPlaceholder || "Search...";
            searchInput.setAttribute("aria-label", options.appSearchLabel || "Search");
            searchLabel.appendChild(searchCaption);
            searchLabel.appendChild(searchInput);
            searchRow.appendChild(searchLabel);
        }

        var toolbar = createElement("div", "app-table-toolbar");
        var toolbarLeft = createElement("div", "app-table-toolbar-left");
        var lengthWrap = createElement("label", "app-table-length d-inline-flex align-items-center gap-1");
        lengthWrap.appendChild(createElement("span", "app-table-length-prefix", "Show"));
        var lengthSelect = createElement("select", "form-select form-select-sm app-table-length-select");
        var lengths = options.appPageLengths || [10, 25, 50, 100];
        lengths.forEach(function (value) {
            var option = document.createElement("option");
            option.value = String(value);
            option.textContent = String(value);
            if (Number(value) === Number(options.pageLength || 10)) option.selected = true;
            lengthSelect.appendChild(option);
        });
        lengthWrap.appendChild(lengthSelect);
        lengthWrap.appendChild(createElement("span", "app-table-length-suffix", "entries"));

        var filters = createElement("div", "app-table-filters");
        toolbarLeft.appendChild(lengthWrap);
        toolbarLeft.appendChild(filters);

        var exports = createElement("div", "app-table-exports");
        toolbar.appendChild(toolbarLeft);
        toolbar.appendChild(exports);

        var frame = createElement("div", "app-table-frame");
        var loader = createElement("div", "app-table-loader");
        loader.hidden = true;
        loader.setAttribute("role", "status");
        loader.setAttribute("aria-live", "polite");
        var spinner = createElement("span", "app-table-loader-spinner");
        spinner.setAttribute("aria-hidden", "true");
        var loaderText = createElement("span", "app-table-loader-text", options.appLoaderText || "Loading data...");
        loader.appendChild(spinner);
        loader.appendChild(loaderText);

        var footer = createElement("div", "app-table-footer");
        var info = createElement("div", "app-table-info", "Showing 0 to 0 of 0 entries");
        info.setAttribute("aria-live", "polite");
        var pagination = createElement("nav", "app-table-pagination");
        pagination.setAttribute("aria-label", "Table pagination");
        footer.appendChild(info);
        footer.appendChild(pagination);

        frame.appendChild(tableElement);
        frame.appendChild(loader);
        if (searchRow) shell.appendChild(searchRow);
        shell.appendChild(toolbar);
        shell.appendChild(frame);
        shell.appendChild(footer);

        var controls = {
            shell: shell,
            searchRow: searchRow,
            searchInput: searchInput,
            toolbar: toolbar,
            toolbarLeft: toolbarLeft,
            lengthSelect: lengthSelect,
            filters: filters,
            exports: exports,
            frame: frame,
            loader: loader,
            loaderText: loaderText,
            footer: footer,
            info: info,
            pagination: pagination,
            exportButtons: {}
        };
        shell._appControls = controls;
        return controls;
    }

    function showLoader(controls, message) {
        if (!controls || !controls.loader) return;
        controls.loaderText.textContent = message || "Loading data...";
        controls.loader.hidden = false;
        controls.frame.classList.add("is-loading");
    }

    function hideLoader(controls) {
        if (!controls || !controls.loader) return;
        controls.loader.hidden = true;
        controls.frame.classList.remove("is-loading");
    }

    function makePageButton(label, pageIndex, current, disabled, onClick) {
        var button = createElement("button", "app-table-page-button", label);
        button.type = "button";
        if (current) {
            button.classList.add("is-current");
            button.setAttribute("aria-current", "page");
        }
        if (disabled) button.disabled = true;
        if (!disabled && typeof onClick === "function") {
            button.addEventListener("click", function () { onClick(pageIndex); });
        }
        return button;
    }

    function appendEllipsis(container) {
        var ellipsis = createElement("span", "app-table-page-ellipsis", "…");
        ellipsis.setAttribute("aria-hidden", "true");
        container.appendChild(ellipsis);
    }

    function renderFooter(table, controls) {
        if (!table || !controls || !controls.info || !controls.pagination) return;

        var pageInfo = table.page.info();
        var filtered = Number(pageInfo.recordsDisplay || 0);
        var total = Number(pageInfo.recordsTotal || 0);
        var start = filtered > 0 ? Number(pageInfo.start || 0) + 1 : 0;
        var end = filtered > 0 ? Number(pageInfo.end || 0) : 0;

        var text = "Showing " + start + " to " + end + " of " + filtered + " entries";
        if (filtered !== total) text += " (filtered from " + total + " total entries)";
        controls.info.textContent = text;

        var pagination = controls.pagination;
        pagination.innerHTML = "";
        var pages = Math.max(0, Number(pageInfo.pages || 0));
        var current = Math.max(0, Number(pageInfo.page || 0));

        function go(pageIndex) {
            if (pageIndex < 0 || pageIndex >= pages || pageIndex === current) return;
            table.page(pageIndex).draw("page");
        }

        pagination.appendChild(makePageButton("Previous", current - 1, false, pages === 0 || current <= 0, go));

        if (pages > 0) {
            var visible = [];

            // Compact pagination. Five pages or fewer are shown in full.
            // Larger sets use ellipses, e.g. 1 2 3 4 … 6 near the start,
            // and adapt around the current page for later pages.
            if (pages <= 5) {
                for (var i = 0; i < pages; i += 1) visible.push(i);
            } else if (current <= 3) {
                visible = [0, 1, 2, 3, -1, pages - 1];
            } else if (current >= pages - 3) {
                visible = [0, -1, pages - 4, pages - 3, pages - 2, pages - 1];
            } else {
                visible = [0, -1, current - 1, current, current + 1, -1, pages - 1];
            }

            visible.forEach(function (pageIndex) {
                if (pageIndex === -1) {
                    appendEllipsis(pagination);
                    return;
                }
                pagination.appendChild(makePageButton(String(pageIndex + 1), pageIndex, pageIndex === current, false, go));
            });
        }

        pagination.appendChild(makePageButton("Next", current + 1, false, pages === 0 || current >= pages - 1, go));
    }

    function buildExportControls(table, controls, buttonConfigs) {
        controls.exports.innerHTML = "";
        controls.exportButtons = {};
        if (!Array.isArray(buttonConfigs) || !buttonConfigs.length) {
            controls.exports.hidden = true;
            return;
        }

        controls.exports.hidden = false;
        var ids = [ACTION.COPY, ACTION.CSV, ACTION.EXCEL, ACTION.PDF, ACTION.PRINT];
        buttonConfigs.forEach(function (config, index) {
            var button = createElement("button", "btn btn-sm btn-outline-secondary app-table-export-button", config.text || "Export");
            button.type = "button";
            button.hidden = true; // Permission API decides which buttons become visible.
            button.setAttribute("data-export-index", String(index));
            button.addEventListener("click", function () {
                if (table && table.button) table.button(index).trigger();
            });
            controls.exports.appendChild(button);
            controls.exportButtons[ids[index] || (1000 + index)] = button;
        });
    }

    function bindControls(table, controls, options) {
        var searchDelay = Number(options.searchDelay || 350);
        if (controls.searchInput) {
            controls.searchInput.addEventListener("input", debounce(function () {
                table.search(controls.searchInput.value || "").draw();
            }, searchDelay));
        }

        controls.lengthSelect.addEventListener("change", function () {
            table.page.len(Number(controls.lengthSelect.value || 10)).draw();
        });

        table.on("draw", function () {
            hideLoader(controls);
            renderFooter(table, controls);
            syncResponsiveLabels(table.table().node());
            if (window.lucide && typeof window.lucide.createIcons === "function") window.lucide.createIcons();
        });

        table.on("xhr", function () {
            hideLoader(controls);
        });

        table.on("error", function () {
            hideLoader(controls);
        });
    }

    function serverSideExportAction(e, dt, button, config) {
        var self = this;
        var settings = dt.settings()[0];
        var oldStart = settings._iDisplayStart;
        dt.one("preXhr", function (e2, settings2, data) {
            data.start = 0;
            data.length = 100000;
            dt.one("preDraw", function () {
                var cls = button[0].className || "";
                if (cls.indexOf("buttons-copy") >= 0) $.fn.dataTable.ext.buttons.copyHtml5.action.call(self, e, dt, button, config);
                else if (cls.indexOf("buttons-csv") >= 0) $.fn.dataTable.ext.buttons.csvHtml5.action.call(self, e, dt, button, config);
                else if (cls.indexOf("buttons-excel") >= 0) $.fn.dataTable.ext.buttons.excelHtml5.action.call(self, e, dt, button, config);
                else if (cls.indexOf("buttons-pdf") >= 0) $.fn.dataTable.ext.buttons.pdfHtml5.action.call(self, e, dt, button, config);
                else if (cls.indexOf("buttons-print") >= 0) $.fn.dataTable.ext.buttons.print.action.call(self, e, dt, button, config);

                dt.one("preXhr", function (e3, settings3, data2) {
                    settings3._iDisplayStart = oldStart;
                    data2.start = oldStart;
                });
                window.setTimeout(function () { dt.ajax.reload(null, false); }, 0);
                return false;
            });
        });
        dt.ajax.reload();
    }

    function bindResponsiveAdjust(table) {
        if (!table || !table.columns) return;
        window.addEventListener((window.AppRuntime ? AppRuntime.event("layout-resize") : "amirtham:layout-resize"), function () {
            window.setTimeout(function () { table.columns.adjust(); }, 40);
        });
        document.addEventListener((window.AppRuntime ? AppRuntime.event("theme-loaded") : "amirtham:theme-loaded"), function () {
            window.setTimeout(function () { table.columns.adjust(); }, 40);
        });
    }

    function applyExportPermissions(table, actions, indexes) {
        if (!table || !table._appControls) return;
        indexes = indexes || { copy: 0, csv: 1, excel: 2, pdf: 3, print: 4 };
        var rules = [
            [indexes.copy, ACTION.COPY],
            [indexes.csv, ACTION.CSV],
            [indexes.excel, ACTION.EXCEL],
            [indexes.pdf, ACTION.PDF],
            [indexes.print, ACTION.PRINT]
        ];
        rules.forEach(function (rule) {
            if (rule[0] === undefined || rule[0] === null) return;
            var node = table._appControls.exportButtons[rule[1]];
            if (node) node.hidden = !has(actions, rule[1]);
        });

        var anyVisible = Object.keys(table._appControls.exportButtons).some(function (id) {
            return !table._appControls.exportButtons[id].hidden;
        });
        table._appControls.exports.hidden = !anyVisible;
    }

    function addFilter(table, config) {
        if (!table || !table._appControls || !config) return null;
        var wrap = createElement("label", "app-table-filter");
        if (config.label) wrap.appendChild(createElement("span", "app-table-filter-label", config.label));
        var select = createElement("select", "form-select form-select-sm app-table-filter-select");
        (config.options || []).forEach(function (item) {
            var option = document.createElement("option");
            if (typeof item === "object") {
                option.value = String(item.value === undefined ? "" : item.value);
                option.textContent = String(item.label === undefined ? item.value : item.label);
            } else {
                option.value = String(item);
                option.textContent = String(item);
            }
            select.appendChild(option);
        });
        if (config.value !== undefined) select.value = String(config.value);
        select.addEventListener("change", function () {
            if (typeof config.onChange === "function") config.onChange(select.value, table, select);
        });
        wrap.appendChild(select);
        table._appControls.filters.appendChild(wrap);
        return select;
    }

    /* ---- Shared export header (logo, business name, GST/Phone, red title, period) ---- */
    var exportHeader = null;
    var exportHeaderPromise = null;
    function loadExportHeader() {
        if (exportHeaderPromise) return exportHeaderPromise;
        exportHeaderPromise = (async function () {
            var h = { business_name: "", gst_number: "", phone: "", logo: "" };
            try {
                var r = await window.App.api("api/settings.php?section=export_header");
                var d = (r && r.data) || {};
                h.business_name = d.business_name || ""; h.gst_number = d.gst_number || ""; h.phone = d.phone || "";
                if (d.logo_url) {
                    try {
                        var res = await fetch(d.logo_url);
                        var blob = await res.blob();
                        if (!res.ok || !/^image\//.test(blob.type || "")) throw new Error("not an image");
                        // pdfmake only reads PNG/JPEG, so redraw any format (webp, svg, ...) as PNG.
                        var url = URL.createObjectURL(blob);
                        h.logo = await new Promise(function (ok) {
                            var img = new Image();
                            img.onload = function () {
                                try {
                                    var w = img.naturalWidth || 120, hh = img.naturalHeight || 120;
                                    var k = Math.min(1, 300 / Math.max(w, hh));
                                    var cv = document.createElement("canvas");
                                    cv.width = Math.max(1, Math.round(w * k)); cv.height = Math.max(1, Math.round(hh * k));
                                    cv.getContext("2d").drawImage(img, 0, 0, cv.width, cv.height);
                                    var out = cv.toDataURL("image/png");
                                    ok(/^data:image\/png;base64,/.test(out) ? out : "");
                                } catch (e) { ok(""); }
                                URL.revokeObjectURL(url);
                            };
                            img.onerror = function () { URL.revokeObjectURL(url); ok(""); };
                            img.src = url;
                        });
                    } catch (e) { h.logo = ""; }
                }
            } catch (e) { /* header is best effort; export still works */ }
            exportHeader = h;
            return h;
        })();
        return exportHeaderPromise;
    }
    function exportPeriod() {
        var f = document.getElementById("from"), t = document.getElementById("to");
        function dmy(v) { return String(v || "").split("-").reverse().join("-"); }
        if (f && t && f.value && t.value) return "Period: " + dmy(f.value) + " to " + dmy(t.value);
        if (t && t.value) return "As on: " + dmy(t.value);
        return "";
    }
    function escHtml(v) { return String(v == null ? "" : v).replace(/[&<>"]/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]; }); }
    // Put the logo into the xlsx: drawing part + relationships + content types. The Buttons zip writer only
    // accepts XML, so the PNG bytes ride in as a marker text and JSZip.file is patched for that one write.
    function addExcelLogo(x, sheet, dataUrl) {
        var parse = function (xml) { return new DOMParser().parseFromString(xml, "text/xml"); };
        var b64 = dataUrl.replace(/^data:image\/png;base64,/, "");
        var EMU = 9525 * 46;
        var drawing = parse('<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' +
            '<xdr:oneCellAnchor><xdr:from><xdr:col>0</xdr:col><xdr:colOff>38100</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>38100</xdr:rowOff></xdr:from><xdr:ext cx="' + EMU + '" cy="' + EMU + '"/>' +
            '<xdr:pic><xdr:nvPicPr><xdr:cNvPr id="2" name="Logo"/><xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr></xdr:nvPicPr>' +
            '<xdr:blipFill><a:blip r:embed="rId1"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill>' +
            '<xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' + EMU + '" cy="' + EMU + '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic><xdr:clientData/></xdr:oneCellAnchor></xdr:wsDr>');
        var relNs = "http://schemas.openxmlformats.org/package/2006/relationships";
        var drawingRels = parse('<Relationships xmlns="' + relNs + '"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/logo.png"/></Relationships>');
        var sheetRels = parse('<Relationships xmlns="' + relNs + '"><Relationship Id="rIdLogo" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/></Relationships>');
        x.xl.drawings = { "drawing1.xml": drawing, _rels: { "drawing1.xml.rels": drawingRels } };
        x.xl.media = { "logo.png": drawing.createTextNode("__DTLOGO__" + b64) };
        x.xl.worksheets._rels = x.xl.worksheets._rels || {};
        x.xl.worksheets._rels["sheet1.xml.rels"] = sheetRels;
        var dr = sheet.createElementNS(sheet.documentElement.namespaceURI, "drawing");
        dr.setAttributeNS("http://schemas.openxmlformats.org/officeDocument/2006/relationships", "r:id", "rIdLogo");
        sheet.documentElement.appendChild(dr);
        var ct = x["[Content_Types].xml"];
        var ctNs = ct.documentElement.namespaceURI;
        var def = ct.createElementNS(ctNs, "Default"); def.setAttribute("Extension", "png"); def.setAttribute("ContentType", "image/png");
        ct.documentElement.insertBefore(def, ct.documentElement.firstChild);
        var ov = ct.createElementNS(ctNs, "Override"); ov.setAttribute("PartName", "/xl/drawings/drawing1.xml");
        ov.setAttribute("ContentType", "application/vnd.openxmlformats-officedocument.drawing+xml");
        ct.documentElement.appendChild(ov);
        var Z = window.JSZip;
        if (Z && Z.prototype && !Z.prototype.__dtLogoPatched) {
            var orig = Z.prototype.file;
            Z.prototype.file = function (name, content, opts) {
                if (typeof content === "string" && content.indexOf("__DTLOGO__") === 0) return orig.call(this, name, content.slice(10), { base64: true });
                return orig.apply(this, arguments);
            };
            Z.prototype.__dtLogoPatched = true;
            window.setTimeout(function () { Z.prototype.file = orig; delete Z.prototype.__dtLogoPatched; }, 0);
        }
    }
    function customizeExport(kind, userCustomize) {
        return function (a, b, c) {
            var h = exportHeader || {};
            var title = (b && b.title) || (c && c.title) || "";
            if (typeof title === "function") { try { title = title(); } catch (e) { title = ""; } }
            title = String(title || "").replace(/\*/g, "");
            var period = exportPeriod();
            var lines = [h.business_name || "", h.gst_number ? "GST NO: " + h.gst_number : "", h.phone ? "Phone: " + h.phone : ""].filter(Boolean);
            if (kind === "csv" || kind === "copy") {
                var nl = String(a).indexOf("\r\n") >= 0 ? "\r\n" : "\n";
                var out = String(a);
                if (kind === "copy" && title) {
                    // Copy already prepends the title; the header block carries it instead.
                    var lead = title + nl + nl;
                    if (out.indexOf(lead) === 0) out = out.slice(lead.length);
                }
                var hl = [h.business_name, h.gst_number ? "GST NO: " + h.gst_number : "", h.phone ? "Phone: " + h.phone : "", title, period].filter(Boolean);
                if (hl.length) {
                    var q = (b && b.fieldBoundary) || '"';
                    var block = kind === "csv"
                        ? hl.map(function (t) { return q + String(t).split(q).join(q + q) + q; }).join(nl)
                        : hl.join(nl);
                    out = block + nl + (kind === "copy" ? nl : "") + out;
                }
                a = out;
            } else if (kind === "pdf") {
                var doc = a;
                var content = doc.content;
                // Drop the default centred title paragraph; the header carries it.
                content = (content || []).filter(function (n) { return !(n && (n.style === "title" || (typeof n.text === "string" && n.text === title))); });
                // Fit the table to the page: landscape, even column widths, compact text.
                var tbl = null;
                content.forEach(function (n) { if (n && n.table && !tbl) tbl = n; });
                if (tbl) {
                    var cols = (tbl.table.body[0] || []).length;
                    tbl.table.widths = new Array(cols).fill("*");
                    tbl.layout = tbl.layout || undefined;
                    if (cols > 5) doc.pageOrientation = "landscape";
                    doc.pageMargins = [18, 18, 18, 18];
                    doc.defaultStyle = Object.assign({}, doc.defaultStyle, { fontSize: cols > 10 ? 6.5 : cols > 7 ? 7.5 : 9 });
                }
                var nameStack = [];
                if (h.business_name) nameStack.push({ text: h.business_name, bold: true, fontSize: 16, alignment: "center" });
                if (h.gst_number) nameStack.push({ text: "GST NO: " + h.gst_number, alignment: "center", fontSize: 10 });
                if (h.phone) nameStack.push({ text: "Phone: " + h.phone, alignment: "center", fontSize: 10 });
                if (title) nameStack.push({ text: title, color: "#d00000", bold: true, fontSize: 13, alignment: "center", margin: [0, 2, 0, 0] });
                if (period) nameStack.push({ text: period, alignment: "center", fontSize: 10 });
                // One block: the logo sits beside all lines, so empty GST/Phone leave no gap.
                var head = [];
                if (h.logo) head.push({ columns: [{ image: h.logo, fit: [46, 46], width: 50 }, { stack: nameStack, width: "*" }, { text: "", width: 50 }], margin: [0, 0, 0, 6] });
                else head.push({ stack: nameStack, margin: [0, 0, 0, 6] });
                doc.content = head.concat(content || []);
            } else if (kind === "print") {
                var win = a;
                var body = win.document.body;
                // The page's mobile "card" table CSS must not apply to the print copy: force a normal table.
                var ptable = body.querySelector("table");
                if (ptable) {
                    ptable.setAttribute("data-no-responsive", "1");
                    ptable.removeAttribute("class");
                    ptable.style.cssText = "width:100%;border-collapse:collapse;table-layout:auto;display:table";
                    var pcols = (ptable.tHead && ptable.tHead.rows[0]) ? ptable.tHead.rows[0].cells.length : 0;
                    var st = win.document.createElement("style");
                    st.textContent = (pcols > 5 ? "@page{size:landscape;margin:10mm}" : "@page{margin:10mm}") +
                        "table{width:100%;border-collapse:collapse;font-size:" + (pcols > 10 ? "9px" : pcols > 7 ? "11px" : "13px") + "}" +
                        "thead{display:table-header-group!important}tbody{display:table-row-group!important}tfoot{display:table-footer-group!important}" +
                        "tr{display:table-row!important}th,td{display:table-cell!important;border:1px solid #999;padding:4px 6px;text-align:left}" +
                        "td::before{content:none!important}th{background:#2c3e50;color:#fff}";
                    win.document.head.appendChild(st);
                }
                var old = body.querySelector("h1");
                if (old) old.remove();
                var box = win.document.createElement("div");
                box.style.cssText = "text-align:center;margin-bottom:6px;line-height:1.25";
                box.innerHTML = (h.logo ? '<img src="' + h.logo + '" style="float:left;height:46px">' : "") +
                    (h.business_name ? '<div style="font-size:20px;font-weight:bold">' + escHtml(h.business_name) + "</div>" : "") +
                    (h.gst_number ? "<div>GST NO: " + escHtml(h.gst_number) + "</div>" : "") +
                    (h.phone ? "<div>Phone: " + escHtml(h.phone) + "</div>" : "") +
                    (title ? '<div style="color:#d00000;font-weight:bold;font-size:16px;margin-top:2px">' + escHtml(title) + "</div>" : "") +
                    (period ? "<div>" + escHtml(period) + "</div>" : "") + '<div style="clear:both"></div>';
                body.insertBefore(box, body.firstChild);
            } else if (kind === "excel") {
                var sheet = a.xl.worksheets["sheet1.xml"];
                var styles = a.xl["styles.xml"];
                var sns = styles.documentElement.namespaceURI;
                function addFont(inner) {
                    var fs = styles.getElementsByTagName("fonts")[0];
                    var f = styles.createElementNS(sns, "font"); f.innerHTML = inner; fs.appendChild(f);
                    fs.setAttribute("count", fs.children.length);
                    return fs.children.length - 1;
                }
                function addXf(fontId, wrap) {
                    var xs = styles.getElementsByTagName("cellXfs")[0];
                    var x = styles.createElementNS(sns, "xf");
                    x.setAttribute("numFmtId", "0"); x.setAttribute("fontId", String(fontId)); x.setAttribute("fillId", "0");
                    x.setAttribute("borderId", "0"); x.setAttribute("xfId", "0"); x.setAttribute("applyFont", "1"); x.setAttribute("applyFill", "1"); x.setAttribute("applyBorder", "1"); x.setAttribute("applyAlignment", "1");
                    var al = styles.createElementNS(sns, "alignment"); al.setAttribute("horizontal", "center"); al.setAttribute("vertical", "center"); if (wrap) al.setAttribute("wrapText", "1");
                    x.appendChild(al); xs.appendChild(x);
                    xs.setAttribute("count", xs.children.length);
                    return String(xs.children.length - 1);
                }
                var sBlock = addXf(addFont('<sz val="11"/><name val="Arial"/>'), true);
                var data = sheet.getElementsByTagName("sheetData")[0];
                var existing = Array.prototype.slice.call(data.getElementsByTagName("row"));
                if (existing.length && title && existing[0].textContent.indexOf(title) === 0) data.removeChild(existing.shift());
                var oldMerge = sheet.getElementsByTagName("mergeCells")[0];
                if (oldMerge && oldMerge.parentNode) oldMerge.parentNode.removeChild(oldMerge);
                var ncols = 1;
                existing.forEach(function (row) { ncols = Math.max(ncols, row.getElementsByTagName("c").length); });
                var headerRows = [];
                if (h.business_name) headerRows.push({ t: h.business_name, b: 1, sz: 16, ht: 24 });
                if (h.gst_number) headerRows.push({ t: "GST NO: " + h.gst_number, sz: 11, ht: 16 });
                if (h.phone) headerRows.push({ t: "Phone: " + h.phone, sz: 11, ht: 16 });
                if (title) headerRows.push({ t: title, b: 1, sz: 13, red: 1, ht: 20 });
                if (period) headerRows.push({ t: period, sz: 11, ht: 16 });
                var shift = headerRows.length;
                var firstR = existing.length ? Number(existing[0].getAttribute("r")) : 1;
                existing.forEach(function (row) {
                    var nr = Number(row.getAttribute("r")) - firstR + 1 + shift;
                    row.setAttribute("r", nr);
                    Array.prototype.forEach.call(row.getElementsByTagName("c"), function (cell) {
                        cell.setAttribute("r", cell.getAttribute("r").replace(/\d+$/, String(nr)));
                    });
                });
                var ns = "http://schemas.openxmlformats.org/spreadsheetml/2006/main";
                var ref = data.firstChild;
                var lastCol = ""; (function () { var n = ncols; while (n > 0) { var m = (n - 1) % 26; lastCol = String.fromCharCode(65 + m) + lastCol; n = Math.floor((n - 1) / 26); } })();
                var mergeXml = "";
                // One merged block (A1 .. last column, last header row); every line is a rich-text run inside A1.
                var runs = headerRows.map(function (hr, i) {
                    return "<r><rPr>" + (hr.b ? "<b/>" : "") + '<sz val="' + hr.sz + '"/>' + (hr.red ? '<color rgb="FFD00000"/>' : "") +
                        '<rFont val="Arial"/></rPr><t xml:space="preserve">' + escHtml(hr.t) + (i < headerRows.length - 1 ? "\n" : "") + "</t></r>";
                }).join("");
                headerRows.forEach(function (hr, i) {
                    var row = sheet.createElementNS(ns, "row"); row.setAttribute("r", String(i + 1));
                    row.setAttribute("ht", String(hr.ht)); row.setAttribute("customHeight", "1");
                    if (i === 0) {
                        var cell = sheet.createElementNS(ns, "c"); cell.setAttribute("r", "A1"); cell.setAttribute("t", "inlineStr"); cell.setAttribute("s", sBlock);
                        var is = sheet.createElementNS(ns, "is"); is.innerHTML = runs;
                        cell.appendChild(is); row.appendChild(cell);
                    }
                    data.insertBefore(row, ref);
                });
                if (headerRows.length && (ncols > 1 || headerRows.length > 1)) {
                    var mc = sheet.createElementNS(ns, "mergeCells"); mc.innerHTML = '<mergeCell ref="A1:' + lastCol + headerRows.length + '"/>';
                    mc.setAttribute("count", "1");
                    var after = data.nextSibling;
                    if (after && after.nodeName === "autoFilter") after = after.nextSibling;
                    data.parentNode.insertBefore(mc, after);
                }
                if (h.logo && /^data:image\/png;base64,/.test(h.logo)) {
                    try { addExcelLogo(a, sheet, h.logo); } catch (e) { /* export continues without the logo */ }
                }
            }
            if (typeof userCustomize === "function") userCustomize.apply(this, arguments);
            if (kind === "csv" || kind === "copy") return a;
        };
    }
    function withExportHeader(config) {
        if (!config || typeof config !== "object") return config;
        var kind = { pdfHtml5: "pdf", excelHtml5: "excel", print: "print", csvHtml5: "csv", copyHtml5: "copy" }[config.extend] || null;
        if (!kind) return config;
        var copy = $.extend({}, config);
        copy.customize = customizeExport(kind, config.customize);
        var origAction = config.action;
        copy.action = function () {
            var self = this, args = arguments;
            loadExportHeader().then(function () {
                if (typeof origAction === "function") origAction.apply(self, args);
                else $.fn.dataTable.ext.buttons[config.extend].action.apply(self, args);
            });
        };
        return copy;
    }

    function init(selector, options) {
        if (!ensureAvailable()) return null;
        options = options || {};
        var tableElement = typeof selector === "string" ? document.querySelector(selector) : selector;
        if (!tableElement) return null;

        var controls = buildShell(tableElement, options);
        showLoader(controls, options.appLoaderText || "Loading data...");

        var originalAjax = options.ajax;
        var buttonConfigs = Array.isArray(options.buttons) ? options.buttons.slice().map(withExportHeader) : [];
        options = $.extend({}, options, { buttons: buttonConfigs });
        var defaults = {
            processing: false, // Never render the DataTables default processing UI.
            serverSide: true,
            searching: true,
            searchDelay: 350,
            pageLength: 10,
            lengthMenu: [[10,25,50,100],[10,25,50,100]],
            autoWidth: false,
            lengthChange: false,
            // DataTables is the engine only. B stays hidden; info/pagination are rendered by AppDataTable outside the table frame.
            dom: '<"dt-engine-buttons"B>t'
        };

        var merged = $.extend(true, {}, defaults, options);
        merged.processing = false;
        merged.lengthChange = false;
        merged.dom = defaults.dom;

        if (typeof originalAjax === "function") {
            merged.ajax = function (data, callback, settings) {
                showLoader(controls, options.appLoaderText || "Loading data...");
                var completed = false;
                function done(json) {
                    if (completed) return;
                    completed = true;
                    hideLoader(controls);
                    callback(json);
                }
                try {
                    var result = originalAjax.call(this, data, done, settings);
                    if (result && typeof result.catch === "function") {
                        result.catch(function () { hideLoader(controls); });
                    }
                    return result;
                } catch (error) {
                    hideLoader(controls);
                    throw error;
                }
            };
        }

        var table = $(tableElement).DataTable(merged);
        table._appControls = controls;
        buildExportControls(table, controls, buttonConfigs);
        bindControls(table, controls, merged);
        bindResponsiveAdjust(table);
        renderFooter(table, controls);
        syncResponsiveLabels(tableElement);
        return table;
    }

    // Also support list pages that initialize jQuery DataTables directly.
    $(document).on("draw.dt", function (event, settings) {
        if (settings && settings.nTable) syncResponsiveLabels(settings.nTable);
    });
    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", syncAllResponsiveLabels);
    } else {
        syncAllResponsiveLabels();
    }

    window.AppDataTable = {
        ACTION: ACTION,
        has: has,
        init: init,
        addFilter: addFilter,
        ensureAvailable: ensureAvailable,
        serverSideExportAction: serverSideExportAction,
        applyExportPermissions: applyExportPermissions,
        showLoader: function (table, message) {
            if (table && table._appControls) showLoader(table._appControls, message);
        },
        hideLoader: function (table) {
            if (table && table._appControls) hideLoader(table._appControls);
        }
    };
})(window, window.jQuery, document);
