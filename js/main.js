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

  // ---------- Checkout steps ----------
  const checkoutForm = $('#checkoutForm');
  if (checkoutForm) {
    const goToStep = (step) => {
      [1, 2].forEach((n) => {
        $('#stepPanel' + n).classList.toggle('active', n === step);
        $('#stepIndicator' + n).classList.toggle('active', n === step);
      });
      window.scrollTo({ top: 0, behavior: 'smooth' });
    };
    bind('#checkoutToStep2Btn', () => {
      if (!window.cyValidate || window.cyValidate(checkoutForm, 1)) goToStep(2);
    });
    bind('#checkoutBackToStep1Btn', () => goToStep(1));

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

    // If the server sent the shopper back with a payment-step error, reopen step 2.
    if ($('#momoNumber') && $('#momoNumber').value !== '' && $('#checkoutAddress').value !== '') goToStep(2);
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

  // ---------- Confirm before destructive actions ----------
  $$('form.js-confirm').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (!window.confirm(form.dataset.confirm || 'Are you sure?')) e.preventDefault();
    });
  });
})();
