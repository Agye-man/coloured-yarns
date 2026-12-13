/**
 * Page behaviour only: drawers, sliders, accordions, option pickers, checkout steps, messages.
 * All data changes go through normal forms to PHP actions.
 */
(function () {
  'use strict';

  const $ = (sel, root) => (root || document).querySelector(sel);
  const $$ = (sel, root) => Array.from((root || document).querySelectorAll(sel));

  // ---------- Messages, shown where they belong (flash() in core.php) ----------
  // at = a field id: the message goes under that field, like the browser-side checks.
  // at = a form / area id (or data-notice="..."): a small note at the top of that block.
  // at = an element (from script on this page): a note just after it, or inside at the top with where = 'prepend'.
  // Nothing (or nothing found): a note under the page title.
  const reveal = (el) => {
    const r = el.getBoundingClientRect();
    if (r.top < 90 || r.bottom > window.innerHeight) el.scrollIntoView({ block: 'center', behavior: 'smooth' });
  };
  function placeNotice(message, type, at, where) {
    if (!message) return;
    type = type || 'info';
    const slot = typeof at === 'string' && at !== '' && document.querySelector('.field-error[data-for="' + CSS.escape(at) + '"]');
    if (slot) {
      slot.textContent = message;
      slot.classList.toggle('is-hint', type !== 'error');
      const field = document.getElementById(at);
      if (field && type === 'error') {
        field.classList.add('has-error');
        field.setAttribute('aria-invalid', 'true');
        field.addEventListener('input', () => {
          slot.textContent = '';
          field.classList.remove('has-error');
          field.removeAttribute('aria-invalid');
        }, { once: true });
      }
      reveal(slot);
      return;
    }

    let host = at instanceof Element ? at
      : (typeof at === 'string' && at !== '' ? (document.getElementById(at) || $('[data-notice="' + CSS.escape(at) + '"]')) : null);
    let place = at instanceof Element ? (where || 'after') : 'prepend';
    // A field with no error slot under it: the note goes just below the field's own group.
    if (host && host.matches('input, select, textarea')) {
      if (type === 'error') host.classList.add('has-error');
      host = host.closest('.checkout-form-group, .form-group-admin, .cr-qty, label, .form-group, .catx-field') || host;
      place = 'after';
    }
    if (!host) host = $('[data-notice="page"]');
    if (!host) {
      // Under the page title (and the line under it, if there is one).
      const title = $('main h1, .page-container h1, .admin-content h1, h1');
      if (title) {
        host = title.nextElementSibling && title.nextElementSibling.matches('.page-lead, p') ? title.nextElementSibling : title;
        place = 'after';
      }
    }
    if (!host) host = $('main') || document.body;

    const icons = { error: 'ri-error-warning-line', info: 'ri-information-line', success: 'ri-checkbox-circle-line' };
    const note = document.createElement('div');
    note.className = 'cy-notice is-' + type;
    note.setAttribute('role', type === 'error' ? 'alert' : 'status');
    const icon = document.createElement('i');
    icon.className = icons[type] || icons.info;
    icon.setAttribute('aria-hidden', 'true');
    const text = document.createElement('span');
    text.textContent = message;
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'cy-notice-close';
    close.setAttribute('aria-label', 'Dismiss');
    close.innerHTML = '<i class="ri-close-line" aria-hidden="true"></i>';
    close.addEventListener('click', () => note.remove());
    note.append(icon, text, close);

    // One note per block: a newer one replaces the last.
    const old = place === 'after' ? host.nextElementSibling : host.firstElementChild;
    if (old && old.classList.contains('cy-notice')) old.remove();
    if (place === 'after') host.after(note); else host.prepend(note);
    reveal(note);
    if (type !== 'error') setTimeout(() => note.classList.add('is-fading'), 7000);
    if (type !== 'error') setTimeout(() => note.remove(), 7600);
  }
  window.cyNotice = placeNotice;
  (window.CY_FLASHES || []).forEach((f) => placeNotice(f.message, f.type, f.at));

  // ---------- Header ----------
  const header = $('#mainHeader');
  if (header) {
    const onScroll = () => header.classList.toggle('scrolled', window.scrollY > 50);
    window.addEventListener('scroll', onScroll);
    onScroll();
  }

  // ---------- Drawers ----------
  const backdrop = $('#drawerBackdrop');
  const drawers = { cart: $('#cartDrawer'), menu: $('#mobileMenuDrawer'), filter: $('#filterDrawer') };

  // While a drawer is open the page behind it stays still: only the drawer scrolls.
  // The scrollbar's width is kept as padding so the page doesn't jump sideways when it disappears.
  function lockPage(on) {
    const root = document.documentElement;
    if (on) {
      if (root.classList.contains('scroll-locked')) return;
      const bar = window.innerWidth - root.clientWidth;
      if (bar > 0) document.body.style.paddingRight = bar + 'px';
      root.classList.add('scroll-locked');
    } else {
      root.classList.remove('scroll-locked');
      document.body.style.paddingRight = '';
    }
  }
  function openDrawer(name) {
    Object.values(drawers).forEach((d) => d && d.classList.remove('active'));
    if (drawers[name]) drawers[name].classList.add('active');
    if (backdrop) backdrop.classList.add('active');
    lockPage(true);
  }
  function closeDrawers() {
    Object.values(drawers).forEach((d) => d && d.classList.remove('active'));
    if (backdrop) backdrop.classList.remove('active');
    lockPage(false);
    // Drop ?cart=open so a refresh doesn't reopen the bag.
    if (window.location.search.includes('cart=open')) {
      const u = new URL(window.location.href);
      u.searchParams.delete('cart');
      history.replaceState(null, '', u.toString());
    }
  }

  const bind = (sel, fn) => { const el = $(sel); if (el) el.addEventListener('click', fn); };
  bind('#cartToggleBtn', () => openDrawer('cart'));
  bind('#menuToggleBtn', () => openDrawer('menu'));
  bind('#filterOpenBtn', () => openDrawer('filter'));
  bind('#cartDrawerCloseBtn', closeDrawers);
  bind('#mobileMenuCloseBtn', closeDrawers);
  bind('#filterDrawerCloseBtn', closeDrawers);
  if (backdrop) backdrop.addEventListener('click', closeDrawers);
  // Escape closes the drawer, unless a dialog on top of it (e.g. "Remove from your bag?") takes it first.
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !document.querySelector('dialog[open]')) closeDrawers(); });
  // The bag can arrive already open (after adding to it, ?cart=open): lock the page then too.
  if (Object.values(drawers).some((d) => d && d.classList.contains('active'))) lockPage(true);

  // ---------- Carousels (home page New in): arrows scroll by a page of cards, and switch off at each end ----------
  $$('[data-carousel]').forEach((carousel) => {
    const track = $('[data-carousel-track]', carousel);
    const prev = $('[data-carousel-prev]', carousel);
    const next = $('[data-carousel-next]', carousel);
    if (!track || !prev || !next) return;
    const update = () => {
      const max = track.scrollWidth - track.clientWidth - 2;
      prev.disabled = track.scrollLeft <= 2;
      next.disabled = track.scrollLeft >= max;
    };
    const page = (dir) => track.scrollBy({ left: dir * track.clientWidth, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    prev.addEventListener('click', () => page(-1));
    next.addEventListener('click', () => page(1));
    track.addEventListener('scroll', update, { passive: true });
    track.addEventListener('keydown', (e) => {
      if (e.target !== track) return;
      if (e.key === 'ArrowRight') { e.preventDefault(); page(1); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); page(-1); }
    });
    window.addEventListener('resize', update);
    update();
  });

  // ---------- Policy pages: "On this page" links, built from the section headings ----------
  const toc = $('[data-toc]');
  if (toc) {
    const heads = $$('.pg-body h2');
    const links = heads.map((h, i) => {
      if (!h.id) h.id = 'section-' + (i + 1);
      const a = document.createElement('a');
      a.href = '#' + h.id;
      a.textContent = h.textContent.replace(/^\d+\.\s*/, '');
      toc.appendChild(a);
      return a;
    });
    if (heads.length) toc.hidden = false;
    // Highlight the section currently at the top of the screen.
    const mark = () => {
      let at = 0;
      heads.forEach((h, i) => { if (h.getBoundingClientRect().top < 160) at = i; });
      links.forEach((a, i) => a.classList.toggle('is-current', i === at));
    };
    window.addEventListener('scroll', mark, { passive: true });
    mark();
  }

  // ---------- Admin on phones: the Menu button opens and closes the list of pages ----------
  const adminMenuBtn = $('[data-admin-menu]');
  if (adminMenuBtn) {
    adminMenuBtn.addEventListener('click', () => {
      const open = adminMenuBtn.closest('.admin-sidebar').classList.toggle('is-open');
      adminMenuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // ---------- Accordions (filters and product page) ----------
  $$('.filter-accordion-header, .purchase-accordion-header').forEach((h) => {
    h.addEventListener('click', () => {
      h.classList.toggle('active');
      if (h.nextElementSibling) h.nextElementSibling.classList.toggle('active');
    });
  });

  // ---------- Shop filters ----------
  $$('.js-auto-submit').forEach((el) => el.addEventListener('change', () => el.form.submit()));
  const slider = $('#priceRangeSlider');
  const maxInput = $('#priceMaxInput');
  if (slider && maxInput) {
    slider.addEventListener('input', () => { maxInput.value = slider.value; });
    maxInput.addEventListener('change', () => { slider.value = maxInput.value; });
  }
  // Sidebar filters apply straight away on desktop; on small screens the
  // panel stays open and the "View results" button applies them.
  const desktopFilters = window.matchMedia('(min-width: 993px)');
  $$('.js-filter-auto').forEach((el) => el.addEventListener('change', () => {
    if (desktopFilters.matches && el.form) el.form.submit();
  }));

  // Admin product form: "Custom orders" dropdown. Colours only matter when custom orders are on.
  const customToggle = $('[data-custom-toggle]');
  const customColours = $('[data-custom-colours]');
  const customRows = $('#customColourRows');
  const customTemplate = $('#customColourTemplate');
  const customSummary = $('[data-custom-summary]');
  const updateCustomSummary = () => {
    if (!customSummary || !customToggle) return;
    const n = customRows ? $$('input[name="custom_colour_name[]"]', customRows).filter((i) => i.value.trim() !== '').length : 0;
    customSummary.textContent = !customToggle.checked ? 'Off'
      : n ? n + ' colour' + (n === 1 ? '' : 's') + ' customers can ask for' : 'On · no colours added yet';
  };
  if (customToggle && customColours) {
    customToggle.addEventListener('change', () => { customColours.hidden = !customToggle.checked; updateCustomSummary(); });
  }
  if (customRows && customTemplate) {
    bind('#addCustomColourBtn', () => {
      customRows.appendChild(customTemplate.content.cloneNode(true));
      $$('input[type="text"]', customRows).pop().focus();
    });
    customRows.addEventListener('click', (e) => {
      const btn = e.target.closest('.js-remove-custom-colour');
      if (!btn) return;
      btn.closest('.color-row').remove();
      updateCustomSummary();
    });
    customRows.addEventListener('input', updateCustomSummary);
  }

  // ---------- Product page ----------
  // Sold out: tap the bell to be emailed when it's back. The bell shakes on every tap.
  const notify = $('[data-notify]');
  if (notify) {
    const form = $('.notify-form', notify);
    const bell = $('[data-notify-bell]', notify);
    const input = $('input[name="email"]', notify);
    const field = $('.notify-field', notify);
    const error = $('.notify-error', notify);
    const known = notify.hasAttribute('data-notify-known');
    // Shake the bell (restarts if tapped again mid-shake).
    const ring = () => {
      notify.classList.remove('is-ringing');
      void notify.offsetWidth;
      notify.classList.add('is-ringing');
      clearTimeout(ring.t);
      ring.t = setTimeout(() => notify.classList.remove('is-ringing'), 900);
    };
    const fail = (msg) => {
      notify.classList.add('is-open');
      error.textContent = msg;
      field.classList.remove('has-error');
      void field.offsetWidth;
      field.classList.add('has-error');
      input.focus();
    };
    input.addEventListener('input', () => { error.textContent = ''; field.classList.remove('has-error'); });

    bell.addEventListener('click', (e) => {
      if (notify.classList.contains('is-done')) { e.preventDefault(); ring(); return; }   // just for fun once on the list
      if (known) { ring(); return; }   // signed in: the form sends with their account email
      e.preventDefault();
      ring();
      notify.classList.add('is-open');
      setTimeout(() => input.focus(), 50);
    });

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value.trim())) { fail('Please enter a valid email address.'); return; }
      notify.classList.add('is-sending');
      try {
        const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
        const data = await res.json();
        if (!data.success) { fail(data.error || 'Something went wrong. Please try again.'); return; }
        $('[data-notify-email]', notify).textContent = data.email;
        notify.classList.remove('is-open', 'is-sending');
        notify.classList.add('is-done');
        bell.setAttribute('aria-label', 'You will be emailed when it is back');
        ring();
      } catch (err) {
        form.submit();   // fall back to a normal post
      } finally {
        notify.classList.remove('is-sending');
      }
    });

    bind('[data-notify-change]', () => {
      notify.classList.remove('is-done');
      notify.classList.add('is-open');
      bell.setAttribute('aria-label', "Notify me when it's back");
      input.select();
      input.focus();
    });
  }

  const mainImage = $('#purchaseMainImage');
  $$('.purchase-thumbnail').forEach((th) => {
    th.addEventListener('click', () => {
      $$('.purchase-thumbnail').forEach((t) => t.classList.remove('active'));
      th.classList.add('active');
      if (mainImage) mainImage.src = th.dataset.src;
    });
  });

  // Colour and size pickers are radio buttons inside labels; keep the "active" look and the label text in sync.
  function bindPicker(selector, labelId, textFrom) {
    const options = $$(selector);
    options.forEach((opt) => {
      const radio = $('input[type="radio"]', opt);
      if (!radio) return;
      radio.addEventListener('change', () => {
        options.forEach((o) => o.classList.remove('active'));
        opt.classList.add('active');
        const label = document.getElementById(labelId);
        if (label) label.textContent = textFrom(opt, radio);
      });
    });
  }
  bindPicker('.purchase-swatch', 'selectedColorNameLabel', (opt) => opt.dataset.name);
  bindPicker('.purchase-size-btn', 'selectedSizeLabel', (opt, radio) => radio.value);

  const qtyBox = $('.purchase-qty-selector');
  if (qtyBox) {
    let max = parseInt(qtyBox.dataset.max, 10) || 1;
    const price = parseFloat(qtyBox.dataset.price) || 0;
    const valEl = $('#purchaseQtyVal');
    const input = $('#purchaseQtyInput');
    const addBtn = $('#purchaseAddToCartBtn');
    const symbol = addBtn ? addBtn.textContent.trim().split('•')[1].trim().replace(/[\d.,]+$/, '') : '';
    const setQty = (q) => {
      input.value = q;
      valEl.textContent = q;
      if (addBtn) addBtn.textContent = 'Add to Cart • ' + symbol + (price * q).toFixed(2);
    };
    bind('#purchaseQtyDec', () => { if (+input.value > 1) setQty(+input.value - 1); });
    bind('#purchaseQtyInc', () => {
      if (+input.value >= max) { placeNotice('Only ' + max + ' available in this size.', 'info', $('#purchaseQtyInc').parentElement); return; }
      setQty(+input.value + 1);
    });

    // Stock is per size: picking a size sets how many can be added and the "Only N left" note.
    const note = $('#sizeStockNote');
    $$('.purchase-size-btn input[type="radio"]').forEach((radio) => {
      radio.addEventListener('change', () => {
        const left = parseInt(radio.closest('.purchase-size-btn').dataset.stock, 10) || 0;
        max = Math.max(1, left);
        if (+input.value > max) setQty(max);
        if (note) {
          note.hidden = left >= (parseInt(note.dataset.low, 10) || 0);
          note.textContent = 'Only ' + left + ' left in size ' + radio.value + '.';
        }
      });
    });
  }

  const sizeGuide = $('#sizeGuideModal');
  const modalBackdrop = $('#modalBackdrop');
  if (sizeGuide) {
    const toggleGuide = (open) => {
      sizeGuide.classList.toggle('active', open);
      if (modalBackdrop) modalBackdrop.classList.toggle('active', open);
    };
    bind('#sizeGuideOpenBtn', () => toggleGuide(true));
    bind('#sizeGuideCloseBtn', () => toggleGuide(false));
    if (modalBackdrop) modalBackdrop.addEventListener('click', () => toggleGuide(false));
  }

  // ---------- Mobile search (the header search box is hidden below 1150px) ----------
  const mobileSearch = $('#mobileSearchBar');
  const mobileSearchToggle = $('#mobileSearchToggle');
  if (mobileSearch && mobileSearchToggle) {
    const setSearch = (open) => {
      mobileSearch.hidden = !open;
      mobileSearchToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) mobileSearch.querySelector('input').focus();
    };
    mobileSearchToggle.addEventListener('click', () => setSearch(mobileSearch.hidden));
    bind('#mobileSearchClose', () => setSearch(false));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !mobileSearch.hidden) setSearch(false); });
  }

  // ---------- Admin product form: stock per size ----------
  // Ticking a size opens its stock box; the total under the grid adds up the ticked sizes.
  const sizeGrid = $('#sizeStockGrid');
  if (sizeGrid) {
    const total = $('#sizeStockTotal');
    const recount = () => {
      let sum = 0;
      $$('.size-stock.is-on .size-stock-qty', sizeGrid).forEach((i) => { sum += Math.max(0, parseInt(i.value, 10) || 0); });
      if (total) total.textContent = sum;
    };
    $$('.size-stock', sizeGrid).forEach((cell) => {
      const box = $('input[type="checkbox"]', cell);
      const qty = $('.size-stock-qty', cell);
      box.addEventListener('change', () => {
        cell.classList.toggle('is-on', box.checked);
        qty.disabled = !box.checked;
        if (box.checked && qty.value === '') qty.value = '0';
        if (box.checked) qty.focus();
        recount();
      });
      qty.addEventListener('input', recount);
    });
  }

  // ---------- Checkout: delivery, then payment (one page, accordion) ----------
  // Delivery is open first and payment is locked below it. "Continue to Payment" checks the delivery
  // fields, folds them into a short summary with an Edit button, and opens payment.
  const checkoutForm = $('#checkoutForm');
  if (checkoutForm) {
    const delivery = $('#coDelivery');
    const payment = $('#coPayment');
    const summary = $('#coDeliverySummary');
    const editBtn = $('#coEditDelivery');
    const esc = (s) => s.replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));

    // Delivery is priced by area: update the delivery line, the total and the area hint.
    const regionSelect = $('#checkoutRegion');
    const isPickup = () => !!$('input[name="fulfilment"][value="pickup"]:checked', checkoutForm);
    const updateDelivery = () => {
      const pickup = isPickup();
      const opt = regionSelect.options[regionSelect.selectedIndex];
      const chosen = pickup || (!!opt && opt.value !== '');
      const cur = regionSelect.dataset.currency || '';
      const money = (n) => cur + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      const free = regionSelect.dataset.free === '1';
      const fee = chosen && !free && !pickup ? parseFloat(opt.dataset.fee) || 0 : 0;
      const subtotal = parseFloat(regionSelect.dataset.subtotal) || 0;
      const label = $('[data-checkout-delivery-label]');
      if (label) label.textContent = pickup ? 'Store pickup' : 'Delivery';
      $$('[data-checkout-delivery]').forEach((el) => {
        el.textContent = pickup ? 'FREE' : (!chosen && !free ? 'Choose your location' : (fee > 0 ? money(fee) : 'FREE'));
      });
      $$('[data-checkout-total]').forEach((el) => { el.textContent = money(subtotal + fee); });
      const hint = $('#checkoutZoneAreas');
      if (hint && chosen && !pickup) hint.textContent = opt.dataset.areas || hint.dataset.default || '';
    };
    regionSelect.addEventListener('change', updateDelivery);

    // Delivery or store pickup: pickup needs no address, so those fields fold away.
    const setFulfilment = () => {
      const pickup = isPickup();
      $('#coShipFields').hidden = pickup;
      $('#coPickupInfo').hidden = !pickup;
      updateDelivery();
    };
    $$('input[name="fulfilment"]', checkoutForm).forEach((r) => r.addEventListener('change', setFulfilment));

    const fillSummary = () => {
      const region = $('#checkoutRegion');
      const regionText = region.selectedIndex > 0 ? region.value : '';
      const pickup = isPickup();
      const notes = pickup ? '' : $('#checkoutNotes').value.trim();
      const where = pickup
        ? 'Store pickup · ' + $('.co-pickup-place').textContent.trim()
        : [$('#checkoutAddress').value.trim(), regionText].filter(Boolean).join(', ');
      summary.innerHTML =
        '<strong>' + esc($('#checkoutName').value.trim()) + '</strong>' +
        '<span>' + esc($('#checkoutPhone').value.trim()) + '</span>' +
        ($('#checkoutEmail') ? '<span>' + esc($('#checkoutEmail').value.trim()) + '</span>' : '') +
        '<span>' + esc(where) + '</span>' +
        (notes ? '<span class="co-done-note">Rider: ' + esc(notes) + '</span>' : '');
    };

    const showPayment = (open, scroll) => {
      if (open) fillSummary();
      delivery.classList.toggle('is-done', open);
      delivery.classList.toggle('is-open', !open);
      summary.hidden = !open;
      editBtn.hidden = !open;
      payment.classList.toggle('is-open', open);
      payment.classList.toggle('is-locked', !open);
      if (scroll) {
        const target = open ? payment : delivery;
        const top = target.getBoundingClientRect().top + window.scrollY - 110;
        window.scrollTo({ top, behavior: 'smooth' });
      }
    };

    checkoutForm.classList.add('js-steps');
    bind('#checkoutToStep2Btn', () => {
      if (!window.cyValidate || window.cyValidate(checkoutForm, 1)) showPayment(true, true);
    });
    bind('#coEditDelivery', () => showPayment(false, true));

    const methodInput = $('#paymentMethodInput');
    $$('.payment-tab').forEach((tab) => {
      tab.addEventListener('click', () => {
        const method = tab.dataset.method;
        methodInput.value = method;
        $$('.payment-tab').forEach((t) => t.classList.toggle('active', t === tab));
        $('#payPanelMomo').classList.toggle('active', method === 'momo');
        $('#payPanelCard').classList.toggle('active', method === 'card');
      });
    });

    // If the server sent the shopper back with a payment-step error, open payment again.
    const momoField = $('#momoNumber');
    const cameBackFromPayment = !!momoField && momoField.value !== '' && (isPickup() || $('#checkoutAddress').value !== '');
    showPayment(cameBackFromPayment && (!window.cyValidate || window.cyValidate(checkoutForm, 1)), false);
  }

  // ---------- Custom order request: show sizes or measurements ----------
  const customForm = $('#customOrderForm');
  if (customForm) {
    customForm.classList.add('js-modes');
    const showMode = () => {
      const mode = ($('input[name="size_mode"]:checked', customForm) || {}).value || 'standard';
      $$('.cr-mode-panel', customForm).forEach((panel) => panel.classList.toggle('is-active', panel.dataset.mode === mode));
    };
    $$('input[name="size_mode"]', customForm).forEach((radio) => radio.addEventListener('change', showMode));
    showMode();

    // Set prices: shop price + extras for a new colour, a size we don't stock, or made to measure (same sums as the server).
    const priceBox = $('#crPrice');
    if (priceBox) {
      const d = customForm.dataset;
      const fmt = (n) => d.currency + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      const line = (key, on) => { $('[data-price-line="' + key + '"]', priceBox).hidden = !on; return on ? parseFloat(d['price' + key[0].toUpperCase() + key.slice(1)]) : 0; };
      const updatePrice = () => {
        const mode = ($('input[name="size_mode"]:checked', customForm) || {}).value || 'standard';
        const colour = ($('input[name="colour"]:checked', customForm) || $('input[name="colour"]', customForm) || {}).value || '';
        const sizeInput = $('input[name="size"]:checked', customForm);
        const newSize = mode === 'standard' && !!sizeInput && !!sizeInput.closest('.cr-size.is-new');
        if (newSize) $('[data-price-size-name]', priceBox).textContent = sizeInput.value;
        const unit = parseFloat(d.priceBase) + line('colour', colour !== '') + line('measure', mode === 'measure') + line('size', newSize);
        const qtyInput = $('#crQty');
        const qty = Math.min(Math.max(parseInt(qtyInput && qtyInput.value, 10) || 1, 1), parseInt(qtyInput ? qtyInput.max : '1', 10) || 1);
        $('[data-price-total]', priceBox).textContent = fmt(unit * qty);
        const qtyNote = $('[data-price-qty]', priceBox);
        qtyNote.hidden = qty < 2;
        qtyNote.textContent = qty + ' × ' + fmt(unit);
      };
      customForm.addEventListener('change', updatePrice);
      customForm.addEventListener('input', updatePrice);
      updatePrice();
    }
  }

  // ---------- Admin: selects that apply straight away (dashboard period) ----------
  $$('select.js-autosubmit').forEach((select) => {
    select.addEventListener('change', () => select.form.submit());
  });

  // ---------- Admin Reports: period picker ----------
  // A preset applies straight away; "Custom dates" shows two date boxes and an Apply button.
  const repPeriod = $('#repPeriod');
  if (repPeriod) {
    const dates = $('#repDates');
    repPeriod.addEventListener('change', () => {
      if (repPeriod.value === 'custom') {
        dates.hidden = false;
        $('#repFrom').focus();
      } else {
        dates.hidden = true;
        repPeriod.form.submit();
      }
    });
    repPeriod.form.addEventListener('submit', (e) => {
      if (repPeriod.value !== 'custom') return;
      const from = $('#repFrom').value;
      const to = $('#repTo').value;
      if (!from || !to) { e.preventDefault(); placeNotice('Please choose both a start and an end date.', 'error', repPeriod.form, 'prepend'); return; }
      if (to < from) { e.preventDefault(); placeNotice('The end date must be on or after the start date.', 'error', repPeriod.form, 'prepend'); }
    });
  }

  // ---------- Admin dashboard: sales chart crosshair + tooltip ----------
  // The crosshair snaps to the nearest day / week / month; arrow keys do the same when the chart has focus.
  // Every value is also in the "View as table" list under the chart.
  const salesChart = $('#salesChart');
  if (salesChart) {
    const svg = $('svg', salesChart);
    const points = JSON.parse($('.dash-chart-data', salesChart).textContent || '[]');
    const cross = $('.dash-crosshair', salesChart);
    const dot = $('.dash-dot', salesChart);
    const tip = $('.dash-tooltip', salesChart);
    const live = $('.dash-chart-live', salesChart);
    const viewW = svg.viewBox.baseVal.width;
    let current = -1;

    const show = (i) => {
      if (!points.length) return;
      current = Math.max(0, Math.min(points.length - 1, i));
      const p = points[current];
      cross.setAttribute('x1', p.x);
      cross.setAttribute('x2', p.x);
      dot.setAttribute('cx', p.x);
      dot.setAttribute('cy', p.y);
      $('strong', tip).textContent = p.value;
      $('span', tip).textContent = p.label;
      const scale = svg.getBoundingClientRect().width / viewW;
      tip.style.left = (p.x * scale) + 'px';
      tip.style.top = (p.y * scale) + 'px';
      salesChart.classList.add('is-active');
    };
    const hide = () => { salesChart.classList.remove('is-active'); };
    const nearest = (clientX) => {
      const box = svg.getBoundingClientRect();
      const x = (clientX - box.left) * (viewW / box.width);
      let best = 0;
      points.forEach((p, i) => { if (Math.abs(p.x - x) < Math.abs(points[best].x - x)) best = i; });
      return best;
    };

    svg.addEventListener('pointermove', (e) => show(nearest(e.clientX)));
    svg.addEventListener('pointerleave', hide);
    svg.addEventListener('focus', () => show(current < 0 ? points.length - 1 : current));
    svg.addEventListener('blur', hide);
    svg.addEventListener('keydown', (e) => {
      if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
      e.preventDefault();
      show(current + (e.key === 'ArrowRight' ? 1 : -1));
      live.textContent = points[current].label + ': ' + points[current].value;
    });
  }

  // ---------- Password show / hide ----------
  $$('.password-toggle-icon[data-toggle]').forEach((icon) => {
    icon.addEventListener('click', () => {
      const input = document.getElementById(icon.dataset.toggle);
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      icon.innerHTML = show ? '<i class="ri-eye-line"></i>' : '<i class="ri-eye-off-line"></i>';
    });
  });

  // ---------- Profile photo preview ----------
  const avatarInput = $('#avatarFileInput');
  if (avatarInput) {
    bind('#changePhotoBtn', () => avatarInput.click());
    avatarInput.addEventListener('change', () => {
      const file = avatarInput.files[0];
      if (file && file.type.startsWith('image/')) $('#profileAvatarImg').src = URL.createObjectURL(file);
    });
  }

  // ---------- Admin: colour rows and image previews ----------
  const colorRows = $('#colorRows');
  const colorTemplate = $('#colorRowTemplate');
  if (colorRows && colorTemplate) {
    bind('#addColorBtn', () => colorRows.appendChild(colorTemplate.content.cloneNode(true)));
    colorRows.addEventListener('click', (e) => {
      const btn = e.target.closest('.js-remove-color');
      if (!btn) return;
      if ($$('.color-row', colorRows).length > 1) {
        btn.closest('.color-row').remove();
      } else {
        $('input[name="color_name[]"]', colorRows).value = '';
      }
    });
  }
  $$('.js-image-input').forEach((input) => {
    input.addEventListener('change', () => {
      const file = input.files[0];
      const img = $('.upload-preview', input.closest('.image-upload-zone'));
      if (file && file.type.startsWith('image/') && img) {
        img.src = URL.createObjectURL(file);
        img.classList.add('show');
      }
    });
  });

  // ---------- Header: Shop menu ----------
  // Mouse: opens on hover (CSS). Touch: the first tap opens it, a second tap follows the link.
  // Keyboard: opens on focus (CSS); Escape closes it. aria-expanded follows the panel.
  const mega = $('[data-mega]');
  if (mega) {
    const megaLink = $('[data-mega-link]', mega);
    const setOpen = (open) => {
      mega.classList.toggle('is-open', open);
      megaLink.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    mega.addEventListener('mouseenter', () => megaLink.setAttribute('aria-expanded', 'true'));
    mega.addEventListener('mouseleave', () => { if (!mega.classList.contains('is-open')) megaLink.setAttribute('aria-expanded', 'false'); });
    megaLink.addEventListener('click', (ev) => {
      const touch = window.matchMedia('(hover: none)').matches;
      if (touch && !mega.classList.contains('is-open')) {
        ev.preventDefault();
        setOpen(true);
      }
    });
    document.addEventListener('click', (ev) => { if (!mega.contains(ev.target)) setOpen(false); });
    document.addEventListener('keydown', (ev) => {
      if (ev.key === 'Escape' && (mega.classList.contains('is-open') || mega.contains(document.activeElement))) {
        setOpen(false);
        megaLink.focus();
        megaLink.blur();
      }
    });
  }

  // ---------- Admin collections: choosing the pieces ----------
  const picker = $('[data-pick]');
  if (picker) {
    const items = Array.from(picker.querySelectorAll('[data-pick-item]'));
    const search = $('[data-pick-search]');
    const onlyChosen = $('[data-pick-only]');
    const count = $('[data-pick-count]');
    const refresh = () => {
      const q = (search.value || '').trim().toLowerCase();
      let chosen = 0;
      items.forEach((item) => {
        const on = item.querySelector('input').checked;
        if (on) chosen++;
        item.classList.toggle('is-on', on);
        item.hidden = (q !== '' && !item.dataset.name.includes(q)) || (onlyChosen.checked && !on);
      });
      count.textContent = chosen + ' chosen';
    };
    picker.addEventListener('change', refresh);
    search.addEventListener('input', refresh);
    // Enter in the search box shouldn't submit the whole form
    search.addEventListener('keydown', (ev) => { if (ev.key === 'Enter') ev.preventDefault(); });
    onlyChosen.addEventListener('change', refresh);
    refresh();
  }

  // ---------- Admin product form: "More photos" ----------
  // Saved photos toggle "remove" when clicked; newly chosen files show as previews before saving.
  const gallery = $('[data-gallery]');
  if (gallery) {
    const grid = $('[data-gallery-grid]', gallery);
    const addTile = $('[data-gallery-add]', gallery);
    const input = $('#extraImagesInput');
    const note = $('[data-gallery-note]', gallery);
    const max = parseInt(gallery.dataset.max, 10) || 6;
    const refresh = () => {
      const keeping = gallery.querySelectorAll('.pf-gallery-remove:not(:checked)').length;
      const chosen = input.files ? input.files.length : 0;
      const left = max - keeping - chosen;
      note.textContent = chosen
        ? chosen + ' new photo' + (chosen === 1 ? '' : 's') + ' will be added when you save' + (left < 0 ? ' (too many: ' + (max - keeping) + ' allowed)' : '') + '.'
        : (left > 0 ? left + ' more photo' + (left === 1 ? '' : 's') + ' can be added.' : 'Remove a photo to add another.');
      addTile.classList.toggle('is-full', keeping >= max && chosen === 0);
    };
    gallery.querySelectorAll('.pf-gallery-remove').forEach((box) => {
      box.addEventListener('change', () => {
        box.closest('.pf-gallery-item').classList.toggle('is-removing', box.checked);
        refresh();
      });
    });
    input.addEventListener('change', () => {
      grid.querySelectorAll('[data-gallery-new]').forEach((tile) => tile.parentNode.removeChild(tile));
      Array.from(input.files || []).forEach((file) => {
        if (!file.type.startsWith('image/')) return;
        const tile = document.createElement('div');
        tile.className = 'pf-gallery-item is-new';
        tile.setAttribute('data-gallery-new', '');
        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        img.alt = '';
        const tag = document.createElement('span');
        tag.className = 'pf-gallery-tag';
        tag.textContent = 'New';
        tile.append(img, tag);
        grid.insertBefore(tile, addTile);
      });
      refresh();
    });
    refresh();
  }

  // ---------- Gift box builder ----------
  // Adding, removing, resizing and starting over are sent in the background: the server saves the step,
  // we fetch the updated page and swap in just the parts that changed, so the shopper stays where they are.
  // Without JavaScript every button is a normal form, so the builder still works.
  const giftPage = $('#giftBoxPage');
  if (giftPage) {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Step 2 (note & delivery): the lid drops onto the box as the page opens, then the tag follows.
    // The tag shows only the names as they are typed; the note itself goes inside the box.
    const initFinish = () => {
      const giftStage = $('#gbStage');
      const giftForm = $('#gbFinishForm');
      if (!giftStage || !giftForm) return;
      const message = $('#gbMessage');
      const counter = $('#gbNoteCount');
      const toInput = $('#gbTo');
      const fromInput = $('#gbFrom');
      const tagTo = $('#gbTagTo');
      const tagFrom = $('#gbTagFrom');

      const syncNote = () => {
        // The tag reads "To: … / From: …"; an empty name leaves the line blank to write on.
        tagTo.textContent = toInput.value.trim();
        tagFrom.textContent = fromInput.value.trim();
        if (counter) counter.textContent = message.value.length;
      };
      [message, toInput, fromInput].forEach((el) => el.addEventListener('input', syncNote));

      // The page is rendered closed (so it looks right without JavaScript); open it, then close it on screen.
      if (!reduceMotion) {
        giftStage.classList.add('gb-instant');
        giftStage.classList.remove('is-closed');
        void giftStage.offsetWidth; // jump to the open state without animating it
        giftStage.classList.remove('gb-instant');
        setTimeout(() => giftStage.classList.add('is-closed'), 450);
      }
    };
    initFinish();

    // Copy the changed parts of a freshly rendered gift page into this one.
    const applyGiftPage = (html) => {
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const freshPage = doc.getElementById('giftBoxPage');
      if (!freshPage) return false;

      const panel = $('#giftBoxPanel');
      const freshPanel = doc.getElementById('giftBoxPanel');
      if (panel && freshPanel) {
        panel.replaceWith(freshPanel);
        [['.gb-steps'], ['.gb-picker-head .gb-h2']].forEach(([sel]) => {
          const here = $(sel, giftPage);
          const there = freshPage.querySelector(sel);
          if (here && there) here.replaceWith(there);
        });
        // Add buttons change between "Add to box", "Box is full" and "Sold out"; the shopper's chosen
        // colour and size in each card are left alone.
        $$('.gb-product', giftPage).forEach((card) => {
          const id = card.querySelector('input[name="product_id"]').value;
          const freshCard = freshPage.querySelector('.gb-product input[name="product_id"][value="' + id + '"]');
          const freshBtn = freshCard && freshCard.form ? freshCard.form.querySelector('.gb-add-btn') : null;
          const btn = card.querySelector('.gb-add-btn');
          if (btn && freshBtn) btn.replaceWith(freshBtn);
        });
      } else {
        // The page moved to another step: the layout itself changes, so swap the whole page.
        giftPage.innerHTML = freshPage.innerHTML;
        window.scrollTo({ top: giftPage.offsetTop - 20, behavior: reduceMotion ? 'auto' : 'smooth' });
      }
      initFinish();

      // Show the messages the server set for this step.
      const flashScript = Array.from(doc.scripts).find((sc) => sc.textContent.includes('CY_FLASHES'));
      if (flashScript) {
        const match = flashScript.textContent.match(/CY_FLASHES = (\[.*?\]);/s);
        if (match) {
          try { JSON.parse(match[1]).forEach((f) => placeNotice(f.message, f.type, f.at)); } catch (err) { /* ignore */ }
        }
      }
      return true;
    };

    giftPage.addEventListener('submit', async (e) => {
      const form = e.target;
      const op = form.querySelector('input[name="op"]');
      if (!op || op.value === 'finish' || !form.action.includes('gift_box_action')) return;
      e.preventDefault();

      const button = e.submitter || form.querySelector('button[type="submit"]');
      if (button && button.dataset.confirmReset && !(await window.cyConfirm(button.dataset.confirmReset, button.dataset.confirmOk))) return;
      if (giftPage.classList.contains('is-busy')) return;

      giftPage.classList.add('is-busy');
      if (button) button.disabled = true;
      try {
        const res = await fetch(form.action, {
          method: 'POST',
          body: new FormData(form),
          credentials: 'same-origin',
          headers: { 'X-Requested-With': 'fetch' },
        });
        // The action redirects back to the gift page; fetch follows it and returns that page.
        if (!res.ok || !applyGiftPage(await res.text())) window.location.href = res.url;
      } catch (err) {
        form.submit(); // network trouble: fall back to a normal page load
      } finally {
        giftPage.classList.remove('is-busy');
        if (button && document.body.contains(button)) button.disabled = false;
      }
    });
  }

  // ---------- Wishlist hearts: save in the background, no page reload ----------
  // Works for the card hearts and the "Add to Wishlist" button on the product page.
  // The heart changes straight away; if saving fails it changes back and a message shows.
  function paintWishlist(form, on, skipTwins) {
    const btn = $('button', form);
    const icon = $('i', btn);
    const label = $('span', btn);
    icon.className = on ? 'ri-heart-fill' : 'ri-heart-line';
    icon.style.color = on ? 'var(--accent-terracotta)' : '';
    btn.title = on ? 'Remove from wishlist' : 'Add to wishlist';
    btn.setAttribute('aria-pressed', on ? 'true' : 'false');
    if (label) label.textContent = on ? 'In Wishlist' : 'Add to Wishlist';
    if (skipTwins) return;
    // The same product can show twice on one page (e.g. home sliders): keep every copy in step.
    const id = $('input[name="product_id"]', form).value;
    $$('form.js-wishlist-form').forEach((other) => {
      if (other !== form && $('input[name="product_id"]', other).value === id) paintWishlist(other, on, true);
    });
  }
  function paintHeaderHeart(count) {
    $$('.header-wishlist-link i').forEach((i) => { i.className = count > 0 ? 'ri-heart-fill' : 'ri-heart-line'; });
    $$('.js-wishlist-count').forEach((el) => { el.textContent = count; el.hidden = count < 1; });
  }
  document.addEventListener('submit', async (e) => {
    const form = e.target.closest('form.js-wishlist-form');
    if (!form || !window.fetch) return;
    e.preventDefault();
    if (form.dataset.busy === '1') return; // one save at a time per heart
    const wasOn = $('button i', form).classList.contains('ri-heart-fill');
    form.dataset.busy = '1';
    paintWishlist(form, !wasOn);
    try {
      const res = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
      });
      const data = await res.json();
      if (data.login && data.url) {
        // Guests sign in first; the piece is saved for them after they do.
        paintWishlist(form, wasOn);
        window.location.href = data.url;
        return;
      }
      if (!data.ok) throw new Error(data.message);
      // No message: the filled heart (and the header heart) already show it was saved.
      paintWishlist(form, data.added);
      paintHeaderHeart(data.count);
    } catch (err) {
      paintWishlist(form, wasOn);
      // On the product page the note sits under the button; on a product card, under the page title.
      placeNotice((err && err.message) || 'Could not update your wishlist. Please try again.', 'error', form.closest('.purchase-form, #purchaseForm') ? form : null);
    } finally {
      form.dataset.busy = '';
    }
  });

  // ---------- Bag: "Remove" asks whether to remove the piece or move it to the wishlist ----------
  // Both the Remove link and "-" at quantity 1 open the dialog. Without <dialog> support (or JavaScript)
  // the original form is sent as it is and the piece is simply removed.
  const bagDialog = $('#bagRemoveDialog');
  if (bagDialog && typeof bagDialog.showModal === 'function') {
    const moveBtn = $('#bagRemoveMove');
    const hint = $('#bagRemoveHint');
    document.addEventListener('submit', (e) => {
      const form = e.target.closest('form.js-bag-remove');
      if (!form) return;
      e.preventDefault();
      const wished = form.dataset.wished === '1';
      $('#bagRemoveId').value = form.dataset.cartId;
      $('#bagRemoveName').textContent = form.dataset.title;
      $('#bagRemoveImg').src = form.dataset.img;
      // Already saved (or a guest, who has no wishlist): there is nothing to move, so offer just Remove.
      const guest = bagDialog.dataset.guest === '1';
      moveBtn.hidden = wished || guest;
      hint.hidden = guest;
      hint.textContent = wished
        ? "It's already in your wishlist, so you can find it again later."
        : 'Not ready to buy? Move it to your wishlist and find it again later.';
      bagDialog.showModal();
    });
    // Which button was pressed goes in a hidden field (a disabled "Please wait" button wouldn't send its own value).
    $$('[data-move]', bagDialog).forEach((btn) => btn.addEventListener('click', () => { $('#bagRemoveMoveField').value = btn.dataset.move; }));
    bind('#bagRemoveCancel', () => bagDialog.close());
    // Clicking the dimmed area outside the card closes it too.
    bagDialog.addEventListener('click', (e) => { if (e.target === bagDialog) bagDialog.close(); });
  }

  // ---------- Admin Stock sheet ----------
  // Totals follow as you type, changed cells are marked, Enter moves down a row, and only changed cells are sent.
  const stockForm = $('#stockSheetForm');
  if (stockForm && $('.stk-table', stockForm)) {
    const low = parseInt(stockForm.dataset.low, 10) || 0;
    const inputs = $$('.stk-input', stockForm);
    const dirtyNote = $('#stkDirty');
    const num = (input) => (/^\d+$/.test(input.value.trim()) ? parseInt(input.value, 10) : 0);
    const changed = () => inputs.filter((i) => i.value.trim() !== i.dataset.orig);

    const recount = () => {
      const grandCols = {};
      let grand = 0;
      $$('.stk-cat', stockForm).forEach((tbody) => {
        const cols = {};
        let catTotal = 0;
        $$('.stk-row', tbody).forEach((row) => {
          let rowTotal = 0;
          $$('.stk-input', row).forEach((i) => {
            const n = num(i);
            rowTotal += n;
            cols[i.dataset.size] = (cols[i.dataset.size] || 0) + n;
          });
          $('[data-stk-row-total]', row).textContent = rowTotal;
          catTotal += rowTotal;
        });
        $$('[data-stk-col]', tbody).forEach((td) => {
          const size = td.dataset.stkCol;
          td.textContent = cols[size] || 0;
          grandCols[size] = (grandCols[size] || 0) + (cols[size] || 0);
        });
        $('[data-stk-cat-total]', tbody).textContent = catTotal;
        grand += catTotal;
      });
      $$('[data-stk-grand-col]', stockForm).forEach((td) => { td.textContent = grandCols[td.dataset.stkGrandCol] || 0; });
      $$('[data-stk-grand]', stockForm).forEach((el) => { el.textContent = grand; });
      const n = changed().length;
      dirtyNote.textContent = n ? n + ' unsaved change' + (n === 1 ? '' : 's') : 'No changes yet';
      dirtyNote.classList.toggle('is-dirty', n > 0);
    };

    const mark = (input) => {
      const v = input.value.trim();
      const bad = !/^\d{1,5}$/.test(v);
      input.classList.toggle('is-changed', v !== input.dataset.orig);
      input.classList.toggle('has-error', bad);
      input.classList.toggle('is-out', !bad && parseInt(v, 10) === 0);
      input.classList.toggle('is-low', !bad && parseInt(v, 10) > 0 && parseInt(v, 10) < low);
    };

    inputs.forEach((input) => {
      input.addEventListener('input', () => { mark(input); recount(); });
      input.addEventListener('focus', () => input.select());
      input.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        // Down to the same size on the next visible row (Shift+Enter goes up).
        const same = inputs.filter((i) => i.dataset.size === input.dataset.size && i.closest('tr').offsetParent !== null);
        const next = same[same.indexOf(input) + (e.shiftKey ? -1 : 1)];
        if (next) next.focus();
      });
    });

    // Find a product / only pieces running low.
    const search = $('#stkSearch');
    const lowOnly = $('#stkLowOnly');
    const filter = () => {
      const q = search.value.trim().toLowerCase();
      $$('.stk-cat', stockForm).forEach((tbody) => {
        let shown = 0;
        $$('.stk-row', tbody).forEach((row) => {
          const isLow = $$('.stk-input', row).some((i) => num(i) < low);
          const show = (!q || row.dataset.name.includes(q)) && (!lowOnly.checked || isLow);
          row.hidden = !show;
          if (show) shown++;
        });
        tbody.hidden = shown === 0;
      });
    };
    search.addEventListener('input', filter);
    lowOnly.addEventListener('change', filter);
    if (lowOnly.checked) filter();

    let saving = false;
    stockForm.addEventListener('submit', (e) => {
      const todo = changed();
      if (!todo.length) {
        e.preventDefault();
        placeNotice('No changes to save yet.', 'info', stockForm, 'prepend');
        return;
      }
      const bad = todo.find((i) => !/^\d{1,5}$/.test(i.value.trim()));
      if (bad) {
        e.preventDefault();
        bad.closest('tr').hidden = false;
        bad.closest('tbody').hidden = false;
        bad.focus();
        placeNotice('Stock must be a whole number (0 or more).', 'error', stockForm, 'prepend');
        return;
      }
      // Send only the changed cells.
      inputs.forEach((i) => { if (!todo.includes(i)) i.disabled = true; });
      saving = true;
    });
    window.addEventListener('pageshow', () => { inputs.forEach((i) => { i.disabled = false; }); saving = false; });
    window.addEventListener('beforeunload', (e) => {
      if (!saving && changed().length) { e.preventDefault(); e.returnValue = ''; }
    });
  }

  // ---------- Admin Settings: on/off switches (each label follows its own switch) ----------
  $$('.set-switch input[type="checkbox"]').forEach((input) => {
    const label = $('.set-switch-label', input.closest('.set-switch'));
    input.addEventListener('change', () => { label.textContent = input.checked ? 'On' : 'Off'; });
  });
  const festiveOn = $('#festiveOn');
  if (festiveOn) {
    const sync = () => $('#festiveParts').classList.toggle('is-off', !festiveOn.checked);
    festiveOn.addEventListener('change', sync);
    sync();
  }

  // ---------- Admin Categories: quick edit of a product row, saved without reloading ----------
  // A row lights up when something in it changed; Save sends it in the background.
  // Moving a product to another category reloads the page so it shows under its new category.
  const quickRows = $$('form.js-quick-product');
  if (quickRows.length) {
    const fields = (form) => $$('input:not([type="hidden"]), select', form);
    const remember = (form) => fields(form).forEach((f) => { f.dataset.saved = f.value; });
    const markDirty = (form) => {
      let dirty = false;
      fields(form).forEach((f) => {
        const changed = f.value !== f.dataset.saved;
        f.closest('.catx-field').classList.toggle('is-changed', changed);
        f.closest('.catx-field').classList.remove('is-invalid');
        dirty = dirty || changed;
      });
      form.classList.toggle('is-dirty', dirty);
      form.classList.remove('is-saved');
    };
    quickRows.forEach((form) => {
      remember(form);
      form.addEventListener('input', () => markDirty(form));
      form.addEventListener('change', () => markDirty(form));
    });

    document.addEventListener('submit', async (e) => {
      const form = e.target.closest('form.js-quick-product');
      if (!form || !window.fetch) return;
      e.preventDefault();
      if (!form.classList.contains('is-dirty')) { placeNotice('Nothing changed on this row.', 'info', form); return; }
      const bad = fields(form).find((f) => !f.checkValidity());
      if (bad) {
        bad.closest('.catx-field').classList.add('is-invalid');
        bad.focus();
        placeNotice('Please check the ' + bad.closest('.catx-field').querySelector('span').textContent.toLowerCase() + '.', 'error', form);
        return;
      }
      form.classList.add('is-busy');
      try {
        const res = await fetch(form.action, {
          method: 'POST',
          body: new FormData(form),
          headers: { Accept: 'application/json' },
          credentials: 'same-origin',
        });
        const data = await res.json();
        if (!data.ok) throw new Error(data.message);
        if (data.moved) { window.location.href = data.reload; return; }
        $('.catx-field.is-low', form)?.classList.remove('is-low');
        const stockField = $('input[name="stock"]', form)?.closest('.catx-field') || $('.catx-field--sizes', form);
        if (data.low && stockField) stockField.classList.add('is-low');
        remember(form);
        markDirty(form);
        form.classList.add('is-saved');
        $('.catx-save', form).textContent = 'Saved';
        setTimeout(() => { form.classList.remove('is-saved'); $('.catx-save', form).textContent = 'Save'; }, 1800);
        // No message: the button itself says "Saved".
      } catch (err) {
        placeNotice((err && err.message) || 'Could not save. Please refresh the page and try again.', 'error', form);
      } finally {
        form.classList.remove('is-busy');
      }
    });
  }

  // Admin Categories: Open all / Close all
  const toggleAll = $('#catxToggleAll');
  if (toggleAll) {
    const sync = () => { toggleAll.textContent = $$('details.catx').every((d) => d.open) ? 'Close all' : 'Open all'; };
    toggleAll.addEventListener('click', () => {
      const open = toggleAll.textContent === 'Open all';
      $$('details.catx').forEach((d) => { d.open = open; });
      sync();
    });
    $$('details.catx').forEach((d) => d.addEventListener('toggle', sync));
    sync();
  }

  // ---------- Confirm before destructive actions ----------
  $$('form.js-confirm').forEach((form) => {
    form.addEventListener('submit', (e) => {
      window.cyConfirmSubmit(e, form, form.dataset.confirm || 'Are you sure?', form.dataset.confirmOk);
    });
  });

  // ---------- Ring carousel ([data-ring]: the collections on the home page) ----------
  // Each slide gets --d, its shortest distance round the ring from the one in the middle, so after
  // the last comes the first again (both ways). Swipe/drag, the arrows, the arrow keys, the dots or a
  // tap on a side slide turn it; a tap on the middle slide follows its link.
  $$('[data-ring]').forEach((ring) => {
    const slides = Array.from(ring.firstElementChild.children);
    const dots = $$('[data-ring-go]', ring);
    const n = slides.length;
    if (!n) return;
    let current = 0;

    const show = (i, pop = true) => {
      current = ((i % n) + n) % n;
      slides.forEach((slide, k) => {
        let d = k - current;
        if (d > n / 2) d -= n;          // the short way round
        if (d < -n / 2) d += n;
        slide.style.setProperty('--d', d);
        slide.classList.toggle('is-active', d === 0);
        slide.classList.toggle('is-near', Math.abs(d) === 1);
        slide.classList.toggle('is-far', Math.abs(d) === 2);
        slide.setAttribute('aria-hidden', d === 0 ? 'false' : 'true');
        slide.tabIndex = d === 0 ? 0 : -1;
        slide.classList.remove('is-pop');
      });
      if (pop && n > 1) {
        void slides[current].offsetWidth;   // restart the pop animation
        slides[current].classList.add('is-pop');
      }
      dots.forEach((dot, k) => {
        dot.classList.toggle('is-active', k === current);
        dot.setAttribute('aria-current', k === current ? 'true' : 'false');
      });
    };

    ring.classList.add('is-ring');
    ring.tabIndex = 0;
    show(0, false);

    $$('[data-ring-step]', ring).forEach((b) => b.addEventListener('click', () => show(current + Number(b.dataset.ringStep))));
    dots.forEach((b) => b.addEventListener('click', () => show(Number(b.dataset.ringGo))));
    ring.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowRight') { e.preventDefault(); show(current + 1); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); show(current - 1); }
    });

    // Swipe / drag. A short tap still follows the link (middle slide) or brings a side slide in.
    let startX = null;
    let moved = 0;
    ring.addEventListener('pointerdown', (e) => {
      if (n < 2 || e.button !== 0 || e.target.closest('button')) return;
      startX = e.clientX;
      moved = 0;
    });
    ring.addEventListener('pointermove', (e) => {
      if (startX === null) return;
      moved = e.clientX - startX;
      if (Math.abs(moved) > 6) {
        ring.classList.add('is-dragging');
        ring.style.setProperty('--drag', moved + 'px');
      }
    });
    const endDrag = () => {
      if (startX === null) return;
      startX = null;
      ring.classList.remove('is-dragging');
      ring.style.removeProperty('--drag');
      if (moved < -50) show(current + 1);
      else if (moved > 50) show(current - 1);
    };
    ring.addEventListener('pointerup', endDrag);
    ring.addEventListener('pointercancel', endDrag);
    ring.addEventListener('pointerleave', endDrag);
    slides.forEach((slide, k) => slide.addEventListener('click', (e) => {
      if (Math.abs(moved) > 6) { e.preventDefault(); return; }   // it was a swipe, not a tap
      if (k !== current) { e.preventDefault(); show(k); }
    }));
  });
})();
