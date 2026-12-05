// Opens receipts and CR documents in a popup on the same page instead of a new tab.
// Links opt in with data-doc-viewer="<title>"; their href still works without JavaScript,
// and Ctrl/Cmd/Shift/middle click still opens a new tab as usual.
(function () {
  'use strict';

  const tr = (text) => (typeof window.t === 'function' ? window.t(text) : text);
  let dialog, titleEl, bodyEl, openLink, downloadLink, lastTrigger;

  function build() {
    dialog = document.createElement('dialog');
    dialog.className = 'doc-viewer';
    dialog.setAttribute('aria-labelledby', 'doc-viewer-title');

    const head = document.createElement('div');
    head.className = 'doc-viewer__head';

    titleEl = document.createElement('h2');
    titleEl.id = 'doc-viewer-title';
    titleEl.className = 'doc-viewer__title';

    const actions = document.createElement('div');
    actions.className = 'doc-viewer__actions';

    openLink = document.createElement('a');
    openLink.className = 'btn btn--ghost btn--sm';
    openLink.target = '_blank';
    openLink.rel = 'noopener';
    openLink.textContent = tr('Open in new tab');

    downloadLink = document.createElement('a');
    downloadLink.className = 'btn btn--ghost btn--sm';
    downloadLink.textContent = tr('Download');

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn btn--dark btn--sm';
    close.textContent = tr('Close');
    close.addEventListener('click', () => dialog.close());

    actions.append(openLink, downloadLink, close);
    head.append(titleEl, actions);

    bodyEl = document.createElement('div');
    bodyEl.className = 'doc-viewer__body';

    dialog.append(head, bodyEl);
    document.body.appendChild(dialog);

    // Click on the dimmed backdrop closes the popup.
    dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
    dialog.addEventListener('close', () => {
      bodyEl.replaceChildren();
      document.documentElement.classList.remove('doc-viewer-open');
      if (lastTrigger) lastTrigger.focus();
    });
  }

  function message(text, withOpen) {
    const box = document.createElement('div');
    box.className = 'doc-viewer__message';
    const p = document.createElement('p');
    p.textContent = text;
    box.append(p);
    if (withOpen) {
      const a = openLink.cloneNode(true);
      a.className = 'btn btn--dark btn--sm';
      box.append(a);
    }
    bodyEl.replaceChildren(box);
  }

  async function show(url, title) {
    if (!dialog) build();
    titleEl.textContent = title;
    openLink.href = url;
    downloadLink.href = url;
    downloadLink.setAttribute('download', ''); // server's filename, e.g. receipt.pdf
    message(tr('Loading…'), false);
    document.documentElement.classList.add('doc-viewer-open');
    dialog.showModal();

    let type = '';
    try {
      const response = await fetch(url, { method: 'HEAD', credentials: 'same-origin' });
      if (!response.ok) throw new Error(String(response.status));
      type = (response.headers.get('Content-Type') || '').split(';')[0].trim();
    } catch (error) {
      message(tr('This document could not be loaded.'), false);
      return;
    }
    if (!dialog.open) return;

    if (type.startsWith('image/')) {
      const img = document.createElement('img');
      img.className = 'doc-viewer__image';
      img.alt = title;
      img.src = url;
      bodyEl.replaceChildren(img);
    } else if (type === 'application/pdf' && navigator.pdfViewerEnabled !== false) {
      const frame = document.createElement('iframe');
      frame.className = 'doc-viewer__frame';
      frame.title = title;
      frame.src = url;
      bodyEl.replaceChildren(frame);
    } else {
      // Phones without a built-in PDF viewer (e.g. Chrome on Android) can't show it inline.
      message(tr("This device can't show PDFs inside the page. Open it in a new tab or download it."), true);
    }
  }

  document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-doc-viewer]');
    if (!link || event.defaultPrevented || event.button !== 0 ||
        event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
      return;
    }
    if (typeof HTMLDialogElement !== 'function') return; // very old browsers: keep the new tab
    event.preventDefault();
    lastTrigger = link;
    show(link.href, link.dataset.docViewer || link.textContent.trim());
  });
})();
