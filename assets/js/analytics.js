/**
 * Denonbay - consent-aware Google Analytics 4 loader.
 * Only active when window.DENONBAY_GA4 (G-XXXXXXXXXX) is set by includes/seo-config.php.
 * Nothing is loaded or stored until the visitor accepts analytics cookies.
 *
 * Events: page_view (automatic), whatsapp_click, phone_click, email_click,
 *         generate_lead (booking request submitted / contact message sent).
 */
(function () {
  'use strict';
  var id = window.DENONBAY_GA4;
  if (!id) return;

  var KEY = 'denonbay_analytics_consent';
  var loaded = false;

  function stored() {
    try { return localStorage.getItem(KEY); } catch (e) { return null; }
  }
  function store(v) {
    try { localStorage.setItem(KEY, v); } catch (e) {}
  }

  window.dataLayer = window.dataLayer || [];
  function gtag() { window.dataLayer.push(arguments); }
  window.gtag = window.gtag || gtag;

  function track(name, params) {
    if (loaded) gtag('event', name, params || {});
  }

  function load() {
    if (loaded) return;
    loaded = true;
    gtag('js', new Date());
    gtag('config', id, { anonymize_ip: true });
    var s = document.createElement('script');
    s.async = true;
    s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
    document.head.appendChild(s);

    var path = location.pathname;
    var qs = new URLSearchParams(location.search);
    if (/booking-success\.php$/.test(path)) {
      track('generate_lead', { form: 'booking_enquiry', method: 'booking_form' });
    } else if (/contact(\.php)?$/.test(path) && qs.get('status') === 'success') {
      track('generate_lead', { form: 'contact_form', method: 'contact_form' });
    }
  }

  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a) return;
    var href = a.getAttribute('href') || '';
    if (href.indexOf('wa.me/') !== -1 || href.indexOf('api.whatsapp.com') !== -1) {
      track('whatsapp_click', { link_url: href.split('?')[0], page_path: location.pathname });
    } else if (href.indexOf('tel:') === 0) {
      track('phone_click', { page_path: location.pathname });
    } else if (href.indexOf('mailto:') === 0) {
      track('email_click', { page_path: location.pathname });
    }
  });

  function banner() {
    var d = document.createElement('div');
    d.setAttribute('role', 'dialog');
    d.setAttribute('aria-label', 'Cookie consent');
    d.style.cssText = 'position:fixed;left:12px;right:12px;bottom:12px;max-width:560px;margin:0 auto;z-index:99999;' +
      'background:#0B2A5B;color:#fff;padding:14px 16px;border-radius:12px;font:14px/1.45 system-ui,sans-serif;' +
      'box-shadow:0 8px 30px rgba(0,0,0,.3);display:flex;gap:12px;align-items:center;flex-wrap:wrap';
    d.innerHTML = '<span style="flex:1 1 240px">We use anonymous analytics cookies to understand how visitors use Denonbay\'s website. You can decline.</span>';
    function btn(label, val, primary) {
      var b = document.createElement('button');
      b.type = 'button';
      b.textContent = label;
      b.style.cssText = 'min-height:44px;padding:0 18px;border-radius:8px;border:1px solid #fff;cursor:pointer;font:inherit;' +
        (primary ? 'background:#fff;color:#0B2A5B' : 'background:transparent;color:#fff');
      b.onclick = function () { store(val); d.remove(); if (val === 'granted') load(); };
      return b;
    }
    d.appendChild(btn('Decline', 'denied', false));
    d.appendChild(btn('Accept', 'granted', true));
    document.body.appendChild(d);
  }

  var c = stored();
  if (c === 'granted') load();
  else if (c !== 'denied') {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', banner);
    else banner();
  }
})();
