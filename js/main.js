/**
 * Page behaviour only: drawers, sliders, accordions, option pickers, checkout steps, toasts.
 * All data changes go through normal forms to PHP actions.
 */
(function () {
  'use strict';

  const $ = (sel, root) => (root || document).querySelector(sel);
  const $$ = (sel, root) => Array.from((root || document).querySelectorAll(sel));

  // ---------- Toasts (flash messages from PHP) ----------
  function showToast(message, type) {
    const container = $('#toastContainer');
    if (!container || !message) return;
    const icons = { error: 'ri-error-warning-line', info: 'ri-information-line', success: 'ri-checkbox-circle-line' };
    const toast = document.createElement('div');
    toast.className = 'toast ' + (type || 'success');
    const icon = document.createElement('i');
    icon.className = (icons[type] || icons.success) + ' toast-icon';
    const text = document.createElement('span');
    text.className = 'toast-message';
    text.textContent = message;
    toast.append(icon, text);
    container.appendChild(toast);
    setTimeout(() => toast.classList.add('show'), 10);
    setTimeout(() => {
      toast.classList.remove('show');
      setTimeout(() => toast.remove(), 400);
    }, 4500);
  }
  (window.CY_FLASHES || []).forEach((f) => showToast(f.message, f.type));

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

  function openDrawer(name) {
    Object.values(drawers).forEach((d) => d && d.classList.remove('active'));
    if (drawers[name]) drawers[name].classList.add('active');
    if (backdrop) backdrop.classList.add('active');
  }
  function closeDrawers() {
    Object.values(drawers).forEach((d) => d && d.classList.remove('active'));
    if (backdrop) backdrop.classList.remove('active');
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
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeDrawers(); });

  // ---------- Hero slider ----------
  const slides = $$('.hero-slide');
  if (slides.length > 1) {
    const dots = $$('#heroDotsContainer .dot');
    let index = 0;
    let timer = null;
    const go = (i) => {
      index = (i + slides.length) % slides.length;
      slides.forEach((s, n) => s.classList.toggle('active', n === index));
      dots.forEach((d, n) => d.classList.toggle('active', n === index));
      restart();
    };
    const restart = () => { clearInterval(timer); timer = setInterval(() => go(index + 1), 7000); };
    bind('#heroPrevBtn', () => go(index - 1));
    bind('#heroNextBtn', () => go(index + 1));
    dots.forEach((d, n) => d.addEventListener('click', () => go(n)));
    restart();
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

  // ---------- Product page ----------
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
    const max = parseInt(qtyBox.dataset.max, 10) || 1;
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
      if (+input.value >= max) { showToast('Only ' + max + ' available in stock.', 'info'); return; }
      setQty(+input.value + 1);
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

    const fillSummary = () => {
      const region = $('#checkoutRegion');
      const regionText = region.selectedIndex > 0 ? region.options[region.selectedIndex].text : '';
      const notes = $('#checkoutNotes').value.trim();
      summary.innerHTML =
        '<strong>' + esc($('#checkoutName').value.trim()) + '</strong>' +
        '<span>' + esc($('#checkoutPhone').value.trim()) + '</span>' +
        '<span>' + esc([$('#checkoutAddress').value.trim(), regionText].filter(Boolean).join(', ')) + '</span>' +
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
    const cameBackFromPayment = $('#momoNumber').value !== '' && $('#checkoutAddress').value !== '';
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
  }

  // ---------- Admin: selects that apply straight away (dashboard period) ----------
  $$('select.js-autosubmit').forEach((select) => {
    select.addEventListener('change', () => select.form.submit());
  });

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
      const hidePrices = $('#gbHidePrices');
      const tagTo = $('#gbTagTo');
      const tagFrom = $('#gbTagFrom');
      const tagNote = $('#gbTagNote');
      const tagPrices = $('#gbTagPrices');

      const syncNote = () => {
        const to = toInput.value.trim();
        const from = fromInput.value.trim();
        tagTo.textContent = to !== '' ? 'For ' + to : tagTo.dataset.empty;
        tagFrom.textContent = from !== '' ? 'With love from ' + from : tagFrom.dataset.empty;
        tagNote.hidden = message.value.trim() === '';
        tagPrices.hidden = !hidePrices.checked;
        if (counter) counter.textContent = message.value.length;
      };
      [message, toInput, fromInput].forEach((el) => el.addEventListener('input', syncNote));
      hidePrices.addEventListener('change', syncNote);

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
        // Moving between "choose a box" and "fill it": the layout itself changes, so swap the whole page.
        giftPage.innerHTML = freshPage.innerHTML;
        window.scrollTo({ top: giftPage.offsetTop - 20, behavior: reduceMotion ? 'auto' : 'smooth' });
      }
      initFinish();

      // Show the toasts the server set for this step.
      const flashScript = Array.from(doc.scripts).find((sc) => sc.textContent.includes('CY_FLASHES'));
      if (flashScript) {
        const match = flashScript.textContent.match(/CY_FLASHES = (\[.*?\]);/s);
        if (match) {
          try { JSON.parse(match[1]).forEach((f) => showToast(f.message, f.type)); } catch (err) { /* ignore */ }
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
      if (button && button.dataset.confirmReset && !window.confirm(button.dataset.confirmReset)) return;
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

  // ---------- Confirm before destructive actions ----------
  $$('form.js-confirm').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (!window.confirm(form.dataset.confirm || 'Are you sure?')) e.preventDefault();
    });
  });
})();
