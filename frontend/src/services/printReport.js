// Keep printing in a separate browser tab: never print dashboard navigation,
// controls, scroll containers, or a single paginated table view.
export function openPrintReport({ title, preparing, printLabel }) {
  // Open synchronously inside the original click, before imports or network I/O.
  const tab = window.open("", "_blank");
  if (!tab || tab.closed) throw new Error("The print window was blocked. Allow pop-ups for BFP-Alert and try again.");
  try {
    tab.opener = null;
    const doc = tab.document;
    doc.title = title;
    doc.documentElement.lang = "en";
    const style = doc.createElement("style");
    style.textContent = `
      @page { size: A4; margin: 12mm; }
      * { box-sizing: border-box; }
      html { color-scheme: light; }
      body { font: 12px/1.45 Arial, sans-serif; color: #1f2937; background: #fff; margin: 0; }
      .toolbar { position: sticky; top: 0; display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 20px; border-bottom: 1px solid #ddd; background: #fff; }
      .toolbar button { font: inherit; font-weight: bold; background: #dc2626; color: #fff; border: 0; border-radius: 6px; padding: 8px 16px; cursor: pointer; }
      .report { max-width: 1100px; margin: 0 auto; padding: 24px; }
      h1 { color: #991b1b; font-size: 23px; margin: 0 0 8px; }
      h2 { color: #991b1b; font-size: 15px; margin: 18px 0 7px; overflow-wrap: anywhere; break-after: avoid; }
      p { margin: 4px 0 10px; overflow-wrap: anywhere; white-space: pre-line; }
      table { width: 100%; border-collapse: collapse; margin: 8px 0 15px; font-size: 10px; table-layout: fixed; }
      th, td { padding: 5px; border: 1px solid #cbd5e1; text-align: left; vertical-align: top; white-space: pre-line; overflow-wrap: anywhere; }
      th { background: #f3f4f6; font-weight: bold; }
      thead { display: table-header-group; }
      tr { break-inside: avoid; }
      figure { margin: 8px 0 16px; break-inside: avoid; }
      figure img { width: 100%; max-height: 105mm; object-fit: contain; display: block; }
      .record-start { break-before: page; }
      .warning { border: 1px solid #991b1b; padding: 8px; color: #991b1b; font-weight: bold; }
      @media print { .toolbar { display: none !important; } .report { max-width: none; padding: 0; } body { margin: 0; } }
    `;
    doc.head.appendChild(style);
    const toolbar = doc.createElement("div");
    toolbar.className = "toolbar";
    const status = doc.createElement("strong");
    status.textContent = preparing;
    const button = doc.createElement("button");
    button.type = "button";
    button.textContent = printLabel;
    button.disabled = true;
    button.addEventListener("click", () => { tab.focus(); tab.print(); });
    toolbar.append(status, button);
    const report = doc.createElement("main");
    report.className = "report";
    doc.body.replaceChildren(toolbar, report);
    const images = [];
    const append = (tag, value, className = "") => {
      const node = doc.createElement(tag);
      node.textContent = String(value ?? "—");
      if (className) node.className = className;
      report.appendChild(node);
      return node;
    };
    append("h1", title);
    return {
      heading(value, pageBreak = false) { append("h2", value, pageBreak ? "record-start" : ""); },
      text(value, warning = false) { append("p", value, warning ? "warning" : ""); },
      table({ head = [], body = [] }) {
        const table = doc.createElement("table");
        const thead = doc.createElement("thead");
        const tbody = doc.createElement("tbody");
        for (const [rows, target, tag] of [[head, thead, "th"], [body, tbody, "td"]]) {
          for (const row of rows) {
            const tr = doc.createElement("tr");
            for (const cell of row) {
              const td = doc.createElement(tag);
              td.textContent = String(cell ?? "—");
              if (tag === "th") td.scope = "col";
              tr.appendChild(td);
            }
            target.appendChild(tr);
          }
        }
        table.append(thead, tbody);
        report.appendChild(table);
      },
      chart(src, title) {
        if (!src) return;
        const figure = doc.createElement("figure");
        const img = doc.createElement("img");
        img.alt = title;
        img.src = src;
        images.push(img);
        figure.appendChild(img);
        report.appendChild(figure);
      },
      async finish() {
        if (tab.closed) throw new Error("The print window was closed.");
        await Promise.all(images.map(img => img.decode ? img.decode().catch(() => {}) : Promise.resolve()));
        if (tab.closed) throw new Error("The print window was closed.");
        status.textContent = title;
        button.disabled = false;
        tab.focus();
        // The visible Print button is also a fallback if automatic printing is blocked.
        try { tab.print(); } catch { /* User can print using the toolbar. */ }
      },
      close() { if (!tab.closed) tab.close(); },
    };
  } catch (error) {
    if (!tab.closed) tab.close();
    throw error;
  }
}
