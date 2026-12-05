(function () {
  'use strict';

  const RESULTS = {
    clear: {
      label: t('Clear'),
      title: t('No theft report on file'),
      body: t('This device is registered to a verified owner. Ask the seller to start an ownership transfer before you pay.')
    },
    stolen: {
      label: t('Stolen'),
      title: t('This device has been reported stolen'),
      body: t('Do not buy this device. If you have information, contact the police or the case officer on the report.')
    },
    flagged: {
      label: t('Flagged'),
      title: t('This device is under review'),
      body: t('A case officer is reviewing this serial. Wait until the review is closed before buying.')
    },
    not_found: {
      label: t('Not found'),
      title: t('Serial not registered'),
      body: t('No record matches this serial. That does not confirm the device is clean. Ask the seller for proof of purchase.')
    }
  };

  const isArabic = document.documentElement.lang === 'ar';

  function formatDate(isoDate) {
    const date = new Date(isoDate + 'T12:00:00');
    if (isNaN(date)) return isoDate;
    const locale = isArabic ? 'ar-SA-u-ca-gregory-nu-latn' : 'en-GB';
    return date.toLocaleDateString(locale, { day: 'numeric', month: 'short', year: 'numeric' });
  }

  function formatTime(isoTime) {
    const date = isoTime ? new Date(isoTime) : new Date();
    return date.toLocaleTimeString(isArabic ? 'ar-SA-u-nu-latn' : [], { hour: '2-digit', minute: '2-digit' });
  }

  function renderLookupResult(card, result) {
    function field(name) {
      return card.querySelector('[data-field="' + name + '"]');
    }

    const status = RESULTS[result.status] ? result.status : 'not_found';
    const text = RESULTS[status];

    field('serial').textContent = result.serial;
    field('badge').className = 'badge badge--' + status;
    field('badge').textContent = text.label;
    field('title').textContent = text.title;
    field('body').textContent = text.body;

    const device = result.device;
    field('facts').hidden = !device;
    if (device) {
      field('device').textContent = device.model;
      field('type').textContent = t(device.type);
      field('ref').textContent = t(device.reference);
    }

    const report = result.report;
    field('report').hidden = !report;
    if (report) {
      field('theft-date').textContent = formatDate(report.theft_date);
      field('region').textContent = t(report.region);
    }

    field('time').textContent = formatTime(result.checked_at);

  }

  window.renderLookupResult = renderLookupResult;
})();
