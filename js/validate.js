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

  function showError(form, fieldId, message) {
    const slot = form.querySelector('.field-error[data-for="' + fieldId + '"]');
    const field = document.getElementById(fieldId);
    if (slot) slot.textContent = message;
    if (field) field.classList.add('has-error');
  }

  function clearErrors(form) {
    form.querySelectorAll('.field-error').forEach((el) => { el.textContent = ''; });
    form.querySelectorAll('.has-error').forEach((el) => el.classList.remove('has-error'));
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

    checkoutForm(form, step) {
      const errors = [];
      if (value('checkoutName').length < 2) errors.push(['checkoutName', 'Please enter your full name.']);
      if (!patterns.phone.test(value('checkoutPhone'))) errors.push(['checkoutPhone', 'Phone number must be 7 to 15 digits.']);
      if (value('checkoutRegion') === '') errors.push(['checkoutRegion', 'Please choose your region or city.']);
      if (value('checkoutAddress').length < 5) errors.push(['checkoutAddress', 'Please enter your delivery address.']);
      if (step !== 1 && document.getElementById('paymentMethodInput').value === 'momo' && !patterns.phone.test(value('momoNumber'))) {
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
      if (!patterns.wholeNumber.test(value('formProductStock'))) errors.push(['formProductStock', 'Stock must be a whole number (0 or more).']);
      if (!form.querySelector('input[name="sizes[]"]:checked')) errors.push(['sizes', 'Select at least one size.']);
      const namedColours = Array.from(form.querySelectorAll('input[name="color_name[]"]')).filter((i) => i.value.trim() !== '');
      if (namedColours.length === 0) errors.push(['colors', 'Add at least one colour with a name.']);
      if (value('formProductDesc') === '') errors.push(['formProductDesc', 'Please add a description.']);
      if (value('formProductDetails') === '') errors.push(['formProductDetails', 'Please add the fabric and care details.']);
      errors.push(...checkImage('mainImageInput'));
      errors.push(...checkImage('hoverImageInput'));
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
      return;
    }

    // Stop double submits and show that something is happening.
    // Skip it when another script already stopped this submit (e.g. the gift box closing animation,
    // or steps the gift box sends in the background).
    // Wishlist hearts and the product rows on Admin > Categories save in the background (main.js).
    if (e.defaultPrevented || form.classList.contains('js-wishlist-form') || form.classList.contains('js-quick-product')) return;
    const button = form.querySelector('button[type="submit"]:not(.qty-btn):not(.size-btn)');
    if (button && !form.classList.contains('inline-form')) {
      button.dataset.label = button.textContent;
      button.disabled = true;
      button.textContent = 'Please wait...';
    }
  });
})();
