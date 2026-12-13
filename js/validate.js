/**
 * Client-side form validation (lab requirement). The server checks everything again;
 * this only gives quick feedback before a form is sent.
 */
(function () {
  'use strict';

  const patterns = {
    email: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
    phone: /^[0-9+\-\s]{7,15}$/,
    password: /^(?=.*\d).{8,}$/,
    money: /^\d+(\.\d{1,2})?$/,
    wholeNumber: /^\d+$/,
  };

  const MAX_IMAGE_BYTES = 5 * 1024 * 1024;
  const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

  /**
   * The shop's own "Are you sure?" box, used instead of the browser's confirm().
   * Returns a promise: true for the main button, false for Go back, Esc or a click outside.
   */
  let confirmBox = null;
  window.cyConfirm = function (message, okText) {
    if (!confirmBox) {
      confirmBox = document.createElement('div');
      confirmBox.className = 'cy-confirm';
      confirmBox.hidden = true;
      confirmBox.innerHTML =
        '<div class="cy-confirm-box" role="alertdialog" aria-modal="true" aria-labelledby="cyConfirmText">' +
        '<p class="cy-confirm-text" id="cyConfirmText"></p>' +
        '<div class="cy-confirm-actions">' +
        '<button type="button" class="cy-confirm-cancel">Go back</button>' +
        '<button type="button" class="cy-confirm-ok"></button>' +
        '</div></div>';
      document.body.appendChild(confirmBox);
    }
    const ok = confirmBox.querySelector('.cy-confirm-ok');
    const cancel = confirmBox.querySelector('.cy-confirm-cancel');
    const lastFocus = document.activeElement;
    confirmBox.querySelector('.cy-confirm-text').textContent = message;
    ok.textContent = okText || 'Yes, continue';
    confirmBox.hidden = false;
    requestAnimationFrame(() => confirmBox.classList.add('is-open'));
    cancel.focus();

    return new Promise((resolve) => {
      const close = (answer) => {
        confirmBox.classList.remove('is-open');
        confirmBox.hidden = true;
        ok.removeEventListener('click', onOk);
        cancel.removeEventListener('click', onCancel);
        confirmBox.removeEventListener('click', onBackdrop);
        document.removeEventListener('keydown', onKey, true);
        if (lastFocus && lastFocus.focus) lastFocus.focus();
        resolve(answer);
      };
      const onOk = () => close(true);
      const onCancel = () => close(false);
      const onBackdrop = (e) => { if (e.target === confirmBox) close(false); };
      const onKey = (e) => {
        if (e.key === 'Escape') { e.preventDefault(); close(false); }
        // Keep Tab inside the two buttons.
        if (e.key === 'Tab') { e.preventDefault(); (document.activeElement === ok ? cancel : ok).focus(); }
      };
      ok.addEventListener('click', onOk);
      cancel.addEventListener('click', onCancel);
      confirmBox.addEventListener('click', onBackdrop);
      document.addEventListener('keydown', onKey, true);
    });
  };

  /** Stop a form, ask first, then send it again with the same button if the shopper agrees. */
  window.cyConfirmSubmit = function (e, form, message, okText) {
    if (form.dataset.cyConfirmed === '1') {
      delete form.dataset.cyConfirmed;
      return false;
    }
    e.preventDefault();
    const submitter = e.submitter || undefined;
    window.cyConfirm(message, okText).then((yes) => {
      if (!yes) return;
      form.dataset.cyConfirmed = '1';
      form.requestSubmit(submitter);
    });
    return true;
  };

  function showError(form, fieldId, message) {
    const slot = form.querySelector('.field-error[data-for="' + fieldId + '"]');
    const field = document.getElementById(fieldId);
    if (slot) {
      slot.textContent = message;
      slot.classList.remove('is-hint');
    }
    if (field) {
      field.classList.add('has-error');
      field.setAttribute('aria-invalid', 'true');
    }
  }

  function clearError(form, fieldId) {
    const slot = form.querySelector('.field-error[data-for="' + fieldId + '"]');
    const field = document.getElementById(fieldId);
    if (slot) slot.textContent = '';
    if (field) {
      field.classList.remove('has-error');
      field.removeAttribute('aria-invalid');
    }
  }

  function clearErrors(form) {
    form.querySelectorAll('.field-error').forEach((el) => { el.textContent = ''; });
    form.querySelectorAll('.has-error').forEach((el) => { el.classList.remove('has-error'); el.removeAttribute('aria-invalid'); });
  }

  function value(id) {
    const el = document.getElementById(id);
    return el ? el.value.trim() : '';
  }

  /** Each rule returns a list of [fieldId, message] problems. */
  const rules = {
    registerForm() {
      const errors = [];
      if (value('registerFirstName').length < 2) errors.push(['registerFirstName', 'Please enter your first name.']);
      if (value('registerLastName').length < 2) errors.push(['registerLastName', 'Please enter your last name.']);
      if (!patterns.phone.test(value('registerPhone'))) errors.push(['registerPhone', 'Phone number must be 7 to 15 digits.']);
      if (!patterns.email.test(value('registerEmail'))) errors.push(['registerEmail', 'Please enter a valid email address.']);
      if (!patterns.password.test(document.getElementById('registerPassword').value)) {
        errors.push(['registerPassword', 'At least 8 characters, including a number.']);
      }
      if (document.getElementById('registerPassword').value !== document.getElementById('registerConfirmPassword').value) {
        errors.push(['registerConfirmPassword', 'Passwords do not match.']);
      }
      return errors;
    },

    loginForm() {
      const errors = [];
      if (!patterns.email.test(value('loginEmail'))) errors.push(['loginEmail', 'Please enter a valid email address.']);
      if (document.getElementById('loginPassword').value === '') errors.push(['loginPassword', 'Please enter your password.']);
      return errors;
    },

    signupCodeForm(form) {
      const code = Array.from(form.querySelectorAll('.code-box')).map((i) => i.value).join('');
      return /^\d{6}$/.test(code) ? [] : [['signupCode', 'Enter the 6-digit code from the email.']];
    },

    forgotForm() {
      return patterns.email.test(value('forgotEmail')) ? [] : [['forgotEmail', 'Please enter a valid email address.']];
    },

    resetForm() {
      const errors = [];
      if (!patterns.password.test(document.getElementById('resetPassword').value)) {
        errors.push(['resetPassword', 'At least 8 characters, including a number.']);
      }
      if (document.getElementById('resetPassword').value !== document.getElementById('resetConfirm').value) {
        errors.push(['resetConfirm', 'Passwords do not match.']);
      }
      return errors;
    },

    profileForm() {
      const errors = [];
      if (value('profileFirstName').length < 2) errors.push(['profileFirstName', 'Please enter your first name.']);
      if (value('profileLastName').length < 2) errors.push(['profileLastName', 'Please enter your last name.']);
      if (value('profilePhone') !== '' && !/^[0-9+\-\s]{7,20}$/.test(value('profilePhone'))) {
        errors.push(['profilePhone', 'Please enter a valid phone number.']);
      }
      errors.push(...checkImage('avatarFileInput', false));
      return errors;
    },

    passwordForm() {
      const errors = [];
      const current = document.getElementById('currentPassword').value;
      const next = document.getElementById('newPassword').value;
      if (current === '') errors.push(['currentPassword', 'Please enter your current password.']);
      if (!patterns.password.test(next)) errors.push(['newPassword', 'At least 8 characters, including a number.']);
      else if (next === current) errors.push(['newPassword', 'Choose a password different from your current one.']);
      if (next !== document.getElementById('confirmNewPassword').value) errors.push(['confirmNewPassword', 'Passwords do not match.']);
      return errors;
    },

    deleteAccountForm() {
      const field = document.getElementById('confirmDelete');
      if (field.value.trim() === '') {
        return [['confirmDelete', field.type === 'email' ? 'Type your email address to confirm.' : 'Enter your password to confirm.']];
      }
      return [];
    },

    checkoutForm(form, step) {
      const errors = [];
      if (value('checkoutName').length < 2) errors.push(['checkoutName', 'Please enter your full name.']);
      if (!patterns.phone.test(value('checkoutPhone'))) errors.push(['checkoutPhone', 'Phone number must be 7 to 15 digits.']);
      if (document.getElementById('checkoutEmail') && !patterns.email.test(value('checkoutEmail'))) {
        errors.push(['checkoutEmail', 'Please enter a valid email address for your receipt.']);
      }
      const pickup = !!form.querySelector('input[name="fulfilment"][value="pickup"]:checked');
      if (!pickup && value('checkoutRegion') === '') errors.push(['checkoutRegion', 'Please choose your region or city.']);
      if (!pickup && value('checkoutAddress').length < 5) errors.push(['checkoutAddress', 'Please enter your delivery address.']);
      if (step !== 1 && document.getElementById('momoNumber') && document.getElementById('paymentMethodInput').value === 'momo' && !patterns.phone.test(value('momoNumber'))) {
        errors.push(['momoNumber', 'Please enter the Mobile Money number to charge.']);
      }
      return errors;
    },

    adminProductForm(form) {
      const errors = [];
      if (value('formProductName') === '') errors.push(['formProductName', 'Please enter a product name.']);
      if (value('formProductCategory') === '') errors.push(['formProductCategory', 'Please choose a category.']);
      const price = value('formProductPrice');
      if (!patterns.money.test(price) || parseFloat(price) <= 0) errors.push(['formProductPrice', 'Enter a price such as 185 or 185.00.']);
      const oldPrice = value('formProductOriginalPrice');
      if (oldPrice !== '' && (!patterns.money.test(oldPrice) || parseFloat(oldPrice) <= parseFloat(price))) {
        errors.push(['formProductOriginalPrice', 'Must be higher than the price, or left empty.']);
      }
      if (!form.querySelector('input[name="sizes[]"]:checked')) errors.push(['sizes', 'Select at least one size.']);
      const badStock = Array.from(form.querySelectorAll('.size-stock.is-on .size-stock-qty')).find((i) => !patterns.wholeNumber.test(i.value.trim()));
      if (badStock) errors.push(['sizes', 'Enter how many you have of each ticked size (0 or more).']);
      const namedColours = Array.from(form.querySelectorAll('input[name="color_name[]"]')).filter((i) => i.value.trim() !== '');
      if (namedColours.length === 0) errors.push(['colors', 'Add at least one colour with a name.']);
      if (value('formProductDesc') === '') errors.push(['formProductDesc', 'Please add a description.']);
      if (value('formProductDetails') === '') errors.push(['formProductDetails', 'Please add the fabric and care details.']);
      errors.push(...checkImage('mainImageInput'));
      errors.push(...checkImage('hoverImageInput'));
      errors.push(...checkExtraImages(form));
      return errors;
    },
  };

  /** Check an image input's type and size. Required when its data-required is "1" (or forced). */
  function checkImage(inputId, required) {
    const input = document.getElementById(inputId);
    if (!input) return [];
    const isRequired = required === undefined ? input.dataset.required === '1' : required;
    const file = input.files && input.files[0];
    if (!file) return isRequired ? [[inputId, 'Please choose an image.']] : [];
    if (!IMAGE_TYPES.includes(file.type)) return [[inputId, 'Only JPG, PNG, GIF or WEBP images are allowed.']];
    if (file.size > MAX_IMAGE_BYTES) return [[inputId, 'Images must be 5 MB or smaller.']];
    return [];
  }

  /** The "More photos" picker: type, size and count of each file, and the total size of the submit. */
  function checkExtraImages(form) {
    const input = document.getElementById('extraImagesInput');
    if (!input || !input.files) return [];
    const files = Array.from(input.files);
    const box = input.closest('[data-gallery]');
    const max = parseInt(box ? box.dataset.max : '6', 10);
    const keeping = form.querySelectorAll('.pf-gallery-remove:not(:checked)').length;
    if (files.length > max - keeping) {
      const left = Math.max(0, max - keeping);
      return [['extraImagesInput', left ? 'You can add ' + left + ' more photo' + (left === 1 ? '' : 's') + ' (up to ' + max + ' in all).' : 'This product already has ' + max + ' extra photos. Remove one to add another.']];
    }
    if (files.some((f) => !IMAGE_TYPES.includes(f.type))) return [['extraImagesInput', 'Only JPG, PNG, GIF or WEBP images are allowed.']];
    if (files.some((f) => f.size > MAX_IMAGE_BYTES)) return [['extraImagesInput', 'Each photo must be 5 MB or smaller.']];
    const limit = parseInt(form.dataset.postMax || '0', 10);
    if (limit > 0) {
      let total = files.reduce((sum, f) => sum + f.size, 0);
      form.querySelectorAll('input[type="file"]:not([multiple])').forEach((i) => { if (i.files && i.files[0]) total += i.files[0].size; });
      if (total > limit * 0.95) {
        return [['extraImagesInput', 'These photos add up to ' + (total / 1048576).toFixed(1) + ' MB, more than the server takes at once (' + Math.floor(limit / 1048576) + ' MB). Save with fewer photos, then add the rest.']];
      }
    }
    return [];
  }

  /** Validate a form by id. Returns true when there are no problems. Exposed for the checkout steps. */
  window.cyValidate = function (form, step) {
    const rule = rules[form.id];
    if (!rule) return true;
    clearErrors(form);
    const errors = rule(form, step);
    errors.forEach(([id, msg]) => showError(form, id, msg));
    if (errors.length) {
      const first = document.getElementById(errors[0][0]);
      if (first && first.focus) first.focus();
    }
    return errors.length === 0;
  };

  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;

    // The small login form in the header dropdown has no error slots, so use the browser's own messages.
    if (form.classList.contains('js-login-form') && form.id !== 'loginForm') {
      const email = form.querySelector('input[name="email"]');
      if (!patterns.email.test(email.value.trim())) {
        e.preventDefault();
        email.setCustomValidity('Please enter a valid email address.');
        email.reportValidity();
        email.addEventListener('input', () => email.setCustomValidity(''), { once: true });
      }
      return;
    }

    if (rules[form.id] && !window.cyValidate(form)) {
      e.preventDefault();
      form.dataset.tried = '1';
      return;
    }
    // Asked only once the form is filled in correctly (e.g. "Delete my account").
    if (form.dataset.confirmAfter && window.cyConfirmSubmit(e, form, form.dataset.confirmAfter, form.dataset.confirmOk)) {
      return;
    }
    if (!rules[form.id] && isLiveForm(form) && !checkGenericForm(form)) {
      e.preventDefault();
      form.dataset.tried = '1';
      return;
    }

    // Stop double submits. Quick actions show nothing; a small spinner appears only if the page takes a moment.
    // Skip it when another script already stopped this submit (e.g. the gift box closing animation,
    // or steps the gift box sends in the background).
    // Wishlist hearts and the product rows on Admin > Categories save in the background (main.js).
    if (e.defaultPrevented || form.classList.contains('js-wishlist-form') || form.classList.contains('js-quick-product')) return;
    const button = form.querySelector('button[type="submit"]:not(.qty-btn):not(.size-btn)');
    if (button && !form.classList.contains('inline-form')) {
      // Disable on the next tick so the browser still sends the button's own name/value.
      setTimeout(() => { button.disabled = true; }, 0);
      button.dataset.slowTimer = String(setTimeout(() => button.classList.add('is-busy'), 400));
    }
  });

  // Coming back with the Back button: buttons work again.
  window.addEventListener('pageshow', () => {
    document.querySelectorAll('button.is-busy, button[data-slow-timer]').forEach((b) => {
      clearTimeout(Number(b.dataset.slowTimer));
      delete b.dataset.slowTimer;
      b.classList.remove('is-busy');
      b.disabled = false;
    });
  });

  // ---- Live feedback ---------------------------------------------------------------
  // Fields are checked when the shopper leaves them, and re-checked as they type once a message shows.
  // Characters that can never be right (letters in a phone number, digits in a name) are not let in,
  // and a short note says why. The server checks everything again.

  /** Fields that hold a person's name. */
  const NAME_FIELDS = '#registerFirstName, #registerLastName, #profileFirstName, #profileLastName, #checkoutName, #tailorName';
  const NAME_OK = /^\p{L}[\p{L}\s'.\-]*$/u;

  const FILTERS = [
    { sel: 'input[type="tel"]', bad: /[^0-9+\-\s]/g, msg: 'Phone numbers can only have digits, spaces, + and -.' },
    { sel: NAME_FIELDS, bad: /[^\p{L}\s'.\-]/gu, msg: 'Names can only have letters, spaces, hyphens (-) and apostrophes (\').' },
    { sel: 'input[type="email"]', bad: /\s/g, msg: 'Email addresses can\'t have spaces.' },
  ];

  /** Forms that get live messages. Small inline forms (hearts, quick edits, the header login) keep their own handling. */
  function isLiveForm(form) {
    if (!form || (form.getAttribute('method') || '').toLowerCase() !== 'post') return false;
    if (form.matches('.inline-form, .js-wishlist-form, .js-quick-product, .notify-form, .js-confirm, .js-stock-sheet')) return false;
    return !(form.classList.contains('js-login-form') && form.id !== 'loginForm');
  }

  /** The message slot under a field, made when the page has none. */
  function slotFor(field) {
    if (!field.id) field.id = 'cyf' + Math.random().toString(36).slice(2, 9);
    const form = field.form;
    let slot = form.querySelector('.field-error[data-for="' + field.id + '"]');
    if (!slot) {
      slot = document.createElement('small');
      slot.className = 'field-error';
      slot.dataset.for = field.id;
      const wrap = field.closest('.float-field, label') || field;
      wrap.insertAdjacentElement('afterend', slot);
    }
    if (!slot.id) slot.id = field.id + 'Msg';
    slot.setAttribute('aria-live', 'polite');
    const described = (field.getAttribute('aria-describedby') || '').split(' ');
    if (!described.includes(slot.id)) field.setAttribute('aria-describedby', described.concat(slot.id).join(' ').trim());
    return slot;
  }

  /** A short note that fades on its own (e.g. "Numbers only"), unless a real problem replaces it. */
  function flash(field, message) {
    if (!isLiveForm(field.form)) return;
    const slot = slotFor(field);
    slot.textContent = message;
    slot.classList.add('is-hint');
    clearTimeout(slot.hintTimer);
    slot.hintTimer = setTimeout(() => {
      if (slot.classList.contains('is-hint')) {
        slot.textContent = '';
        slot.classList.remove('is-hint');
      }
    }, 2600);
  }

  function isShown(field) {
    return !field.disabled && field.type !== 'hidden' && field.offsetParent !== null;
  }

  /** What's wrong with one field on a form without its own rules, or '' when it's fine. */
  function fieldProblem(field) {
    if (!isShown(field) || field.readOnly || /^(submit|button|file|checkbox|radio|color|range)$/.test(field.type)) return '';
    const v = field.value.trim();
    const validity = field.validity;
    if (field.type === 'number' && validity.badInput) return 'Numbers only, please.';
    if (v === '') {
      if (!field.required) return '';
      return field.tagName === 'SELECT' ? 'Please choose an option.' : 'Please fill in this field.';
    }
    if (field.type === 'tel') {
      const digits = v.replace(/\D/g, '').length;
      if (digits < 7 || digits > 15) return 'Phone number must be 7 to 15 digits.';
    }
    if (field.type === 'email' && !patterns.email.test(v)) return 'Please enter a valid email address, like name@example.com.';
    if (field.matches(NAME_FIELDS)) {
      if (v.length < 2) return 'Please enter at least 2 letters.';
      if (!NAME_OK.test(v)) return 'Names can only have letters, spaces, hyphens (-) and apostrophes (\').';
    }
    if (field.type === 'number') {
      if (validity.rangeUnderflow) return 'Must be at least ' + field.min + '.';
      if (validity.rangeOverflow) return 'Must be ' + field.max + ' or less.';
      if (validity.stepMismatch) {
        const step = field.getAttribute('step') || '1';
        if (step === '1') return 'Whole numbers only.';
        if (step === '0.5') return 'Use whole or half numbers, e.g. 92 or 92.5.';
        return 'Use no more than 2 decimal places.';
      }
    }
    if (validity.tooLong) return 'Too long: ' + field.maxLength + ' characters at most.';
    return '';
  }

  function checkGenericField(field) {
    const problem = fieldProblem(field);
    if (problem) {
      slotFor(field);
      showError(field.form, field.id, problem);
    } else if (field.id) {
      clearError(field.form, field.id);
    }
    return problem === '';
  }

  /** Every field on a generic form. Returns true when all are fine; otherwise focuses the first problem. */
  function checkGenericForm(form) {
    let first = null;
    Array.from(form.elements).forEach((field) => {
      if (!(field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement || field instanceof HTMLSelectElement)) return;
      if (!checkGenericField(field) && !first) first = field;
    });
    if (first) first.focus();
    return first === null;
  }

  /** Forms with their own rules: show only the messages for fields already visited (all after a send attempt). */
  function checkRuleForm(form) {
    const touched = form.cyTouched || new Set();
    const tried = form.dataset.tried === '1';
    const errors = rules[form.id](form);
    const bad = new Map(errors.map(([id, msg]) => [id, msg]));
    form.querySelectorAll('.field-error[data-for]').forEach((slot) => {
      const id = slot.dataset.for;
      if (!tried && !touched.has(id)) return;
      if (bad.has(id)) showError(form, id, bad.get(id)); else clearError(form, id);
    });
  }

  function liveField(target) {
    return (target instanceof HTMLInputElement || target instanceof HTMLTextAreaElement || target instanceof HTMLSelectElement)
      && isLiveForm(target.form) ? target : null;
  }

  // Leaving a field: check it.
  document.addEventListener('focusout', (e) => {
    const field = liveField(e.target);
    if (!field || field.closest('.code-boxes')) return;
    const form = field.form;
    if (rules[form.id]) {
      if (!field.id || form.id === 'signupCodeForm') return;
      if (field.value.trim() === '' && form.dataset.tried !== '1') return;   // don't scold an empty field just for tabbing past
      (form.cyTouched = form.cyTouched || new Set()).add(field.id);
      checkRuleForm(form);
    } else if (field.value.trim() !== '' || form.dataset.tried === '1') {
      checkGenericField(field);
    }
  });

  // Typing: drop characters that can't be right, then refresh any message already showing.
  const recheck = (field) => {
    const form = field.form;
    if (rules[form.id]) {
      if (form.id === 'signupCodeForm') return;
      if (field.classList.contains('has-error') || form.dataset.tried === '1') {
        if (field.id) (form.cyTouched = form.cyTouched || new Set()).add(field.id);
        checkRuleForm(form);
      }
    } else if (field.classList.contains('has-error') || form.dataset.tried === '1') {
      checkGenericField(field);
    }
  };

  document.addEventListener('input', (e) => {
    const field = e.target;
    if (!(field instanceof HTMLInputElement)) {
      if (liveField(field)) recheck(field);
      return;
    }
    const filter = FILTERS.find((f) => field.matches(f.sel));
    if (filter && field.form) {
      filter.bad.lastIndex = 0;
      if (filter.bad.test(field.value)) {
        const pos = field.selectionStart;
        const before = field.value.length;
        field.value = field.value.replace(filter.bad, '');
        const back = Math.max(0, (pos || 0) - (before - field.value.length));
        try { field.setSelectionRange(back, back); } catch (err) { /* email inputs have no caret API */ }
        flash(field, filter.msg);
        return;
      }
    }
    if (liveField(field)) recheck(field);
  });

  document.addEventListener('change', (e) => {
    const field = liveField(e.target);
    if (field && (field.tagName === 'SELECT' || field.type === 'checkbox' || field.type === 'radio')) recheck(field);
  });

  // Number boxes: browsers let "e", "+" and "-" in; only digits (and a point where decimals make sense) belong.
  document.addEventListener('keydown', (e) => {
    const field = e.target;
    if (!(field instanceof HTMLInputElement) || field.type !== 'number') return;
    if (e.ctrlKey || e.metaKey || e.altKey || e.key.length !== 1) return;
    if (/\d/.test(e.key)) return;
    const step = field.getAttribute('step') || '1';
    const allowsDecimal = step !== '1';
    const allowsMinus = field.min === '' || parseFloat(field.min) < 0;
    if (e.key === '.' && allowsDecimal && !field.value.includes('.')) return;
    if (e.key === '-' && allowsMinus) return;
    e.preventDefault();
    flash(field, allowsDecimal ? 'Numbers only, e.g. 185 or 185.50.' : 'Whole numbers only.');
  });

  // Pasting text into a number box.
  document.addEventListener('paste', (e) => {
    const field = e.target;
    if (!(field instanceof HTMLInputElement) || field.type !== 'number') return;
    const text = (e.clipboardData || window.clipboardData).getData('text').trim();
    if (!/^-?\d*\.?\d*$/.test(text)) {
      e.preventDefault();
      flash(field, 'Only numbers can be pasted here.');
    }
  });

  // ---- Sign up extras ---------------------------------------------------------------

  /** Big providers, for "Did you mean ...?" (same list as core/email_check.php). */
  const COMMON_DOMAINS = [
    'gmail.com', 'yahoo.com', 'hotmail.com', 'outlook.com', 'icloud.com', 'live.com',
    'ymail.com', 'aol.com', 'googlemail.com', 'yahoo.co.uk', 'hotmail.co.uk', 'me.com',
  ];

  function editDistance(a, b) {
    const row = Array.from({ length: b.length + 1 }, (_, j) => j);
    for (let i = 1; i <= a.length; i++) {
      let prev = row[0];
      row[0] = i;
      for (let j = 1; j <= b.length; j++) {
        const keep = row[j];
        row[j] = Math.min(row[j] + 1, row[j - 1] + 1, prev + (a[i - 1] === b[j - 1] ? 0 : 1));
        prev = keep;
      }
    }
    return row[b.length];
  }

  /** "ama@gmial.com" -> "ama@gmail.com", or null when it looks fine. */
  function suggestEmail(email) {
    const at = email.lastIndexOf('@');
    if (at < 1) return null;
    const domain = email.slice(at + 1).toLowerCase();
    if (!domain.includes('.') || COMMON_DOMAINS.includes(domain)) return null;
    const good = COMMON_DOMAINS.find((d) => editDistance(domain, d) <= 2);
    return good ? email.slice(0, at + 1) + good : null;
  }

  const registerEmail = document.getElementById('registerEmail');
  if (registerEmail) {
    const hint = document.createElement('small');
    hint.className = 'auth-hint email-suggestion';
    hint.hidden = true;
    registerEmail.closest('.auth-field').appendChild(hint);
    const check = () => {
      const suggestion = suggestEmail(registerEmail.value.trim());
      hint.hidden = !suggestion;
      hint.innerHTML = '';
      if (!suggestion) return;
      const fix = document.createElement('button');
      fix.type = 'button';
      fix.className = 'auth-link-btn';
      fix.textContent = suggestion;
      fix.addEventListener('click', () => {
        registerEmail.value = suggestion;
        hint.hidden = true;
        registerEmail.focus();
      });
      hint.append('Did you mean ', fix, '?');
    };
    registerEmail.addEventListener('blur', check);
    registerEmail.addEventListener('input', () => { if (!hint.hidden) check(); });
    if (registerEmail.value) check();
  }

  // Six code boxes: typing moves to the next box, backspace goes back, pasting fills them all,
  // and the form sends itself once all six are filled.
  const codeBoxes = Array.from(document.querySelectorAll('.code-box'));
  if (codeBoxes.length) {
    const form = codeBoxes[0].form;
    const button = form.querySelector('.auth-verify-btn');
    const code = () => codeBoxes.map((b) => b.value).join('');
    const refresh = () => {
      codeBoxes.forEach((b) => b.classList.toggle('filled', b.value !== ''));
      button.disabled = code().length !== 6;
      if (code().length === 6) form.requestSubmit();
    };
    const fill = (start, text) => {
      const digits = text.replace(/\D/g, '').split('');
      let i = start;
      digits.forEach((d) => { if (i < codeBoxes.length) codeBoxes[i++].value = d; });
      codeBoxes[Math.min(i, codeBoxes.length - 1)].focus();
      refresh();
    };
    button.disabled = true;
    codeBoxes.forEach((box, i) => {
      box.addEventListener('input', () => {
        const typed = box.value.replace(/\D/g, '');
        box.value = '';
        if (typed) fill(i, typed); else refresh();   // several digits = autofill from the email
      });
      box.addEventListener('keydown', (e) => {
        if (e.key === 'Backspace' && box.value === '' && i > 0) {
          codeBoxes[i - 1].value = '';
          codeBoxes[i - 1].focus();
          refresh();
          e.preventDefault();
        } else if (e.key === 'ArrowLeft' && i > 0) {
          codeBoxes[i - 1].focus();
        } else if (e.key === 'ArrowRight' && i < codeBoxes.length - 1) {
          codeBoxes[i + 1].focus();
        }
      });
      box.addEventListener('paste', (e) => {
        e.preventDefault();
        fill(i, (e.clipboardData || window.clipboardData).getData('text'));
      });
      box.addEventListener('focus', () => box.select());
    });
  }

  // "Send a new code" waits a minute after the last one.
  const resendBtn = document.querySelector('[data-resend-wait]');
  if (resendBtn) {
    let left = parseInt(resendBtn.dataset.resendWait, 10) || 0;
    const label = resendBtn.textContent;
    const tick = () => {
      resendBtn.disabled = left > 0;
      resendBtn.textContent = left > 0 ? label + ' (' + left + 's)' : label;
      if (left-- > 0) setTimeout(tick, 1000);
    };
    tick();
  }
})();
