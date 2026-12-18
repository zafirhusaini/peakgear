document.addEventListener('submit', event => {
  const message=event.target.dataset.confirm;
  if(message && !window.confirm(message)) event.preventDefault();
});
document.querySelector('[name=photo]')?.addEventListener('change',event=>{
  const image = document.querySelector('#photo-preview');
  if (!image.dataset.original) {
    image.dataset.original = image.src;
    image.dataset.hidden = String(image.hidden);
  }
  if (image.src.startsWith('blob:')) URL.revokeObjectURL(image.src);
  const file = event.target.files[0];
  const valid = file && ['image/jpeg','image/png','image/webp'].includes(file.type) && file.size <= 4194304;
  image.src = valid ? URL.createObjectURL(file) : image.dataset.original;
  image.hidden = !valid && image.dataset.hidden === 'true';
});
const toggle=document.querySelector('#toggle');
const side=document.querySelector('#side');
const mobileMenu=window.matchMedia('(max-width:800px)');
if(toggle){
  const update=()=>{side.inert=mobileMenu.matches&&!side.classList.contains('open');toggle.setAttribute('aria-expanded',String(mobileMenu.matches?side.classList.contains('open'):!side.classList.contains('collapsed')));};
  toggle.addEventListener('click',()=>{side.classList.toggle(mobileMenu.matches?'open':'collapsed');update();});
  const close=()=>{side.classList.remove('open');update();};
  document.addEventListener('click',e=>{if(!side.contains(e.target)&&!toggle.contains(e.target))close();});
  document.addEventListener('keydown',e=>{if(e.key==='Escape'){close();toggle.focus();}});
  mobileMenu.addEventListener('change',close);update();
}
for (const button of document.querySelectorAll('[data-show]')) {
  button.addEventListener('click', () => {
    const input = document.getElementById(button.dataset.show);
    input.type = input.type === 'password' ? 'text' : 'password';
    button.textContent = input.type === 'password' ? 'Show' : 'Hide';
  });
}

for (const form of document.querySelectorAll('[data-dates]')) {
  const {pickup, due, quantity} = form.elements;
  function refresh() {
    due.min = pickup.value;
    if (due.value < pickup.value) due.value = pickup.value;
    if (!form.dataset.estimate) return;
    const days = Math.max(1, (due.valueAsNumber - pickup.valueAsNumber) / 86400000);
    const output = form.querySelector('output');
    output.textContent = '';
    if (!Number.isInteger(days) || !quantity.validity.valid) return;
    const cents = BigInt(days) * BigInt(quantity.valueAsNumber) * BigInt(form.dataset.estimate);
    output.textContent = cents > 999999999999n ? 'Over limit'
      : 'Estimate RM ' + cents / 100n + '.' + String(cents % 100n).padStart(2,'0');
  }
  refresh();
  form.addEventListener('input', event => {
    refresh();
    if (form.dataset.estimate && event.target !== quantity) {
      form.querySelector('[data-stock]').textContent = 'Dates changed. Check availability again.';
    }
  });
}

const publicNav = document.querySelector('#public-nav');
if (publicNav) {
  publicNav.addEventListener('shown.bs.collapse', () => publicNav.querySelector('a').focus());
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && publicNav.classList.contains('show')) {
      bootstrap.Collapse.getInstance(publicNav).hide();
      document.querySelector('.menu').focus();
    }
  });
}
const registration = document.querySelector('#registration');
if (registration) {
  const confirmation = registration.elements.confirm;
  const clearError = field => {
    const message = document.getElementById(field.name + '-error');
    if (message) {
      message.textContent = '';
      field.setAttribute('aria-invalid', 'false');
    }
  };
  registration.addEventListener('input', event => {
    clearError(event.target);
    if (event.target === confirmation || event.target === registration.elements.password) {
      clearError(confirmation);
    }
  });
  registration.addEventListener('submit', async event => {
    event.preventDefault();
    const button = registration.querySelector('button[type=submit], button:not([type])');
    if (button.disabled) return;
    const notice = document.querySelector('#error');
    notice.textContent = '';
    Array.from(registration.elements).forEach(clearError);
    const showError = (field, message) => {
      field.setAttribute('aria-invalid', 'true');
      document.getElementById(field.name + '-error').textContent = message;
    };
    if (confirmation.value !== registration.elements.password.value) {
      showError(confirmation, 'Enter the same password in both fields.');
      confirmation.focus();
      return;
    }
    button.disabled = true;
    try {
      const response = await fetch(registration.action, {
        signal: AbortSignal.timeout(15000), method: 'POST', body: new FormData(registration),
        headers: {'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json'}
      });
      const result = await response.json();
      if (response.ok && result.redirect) {
        window.location.assign(result.redirect);
        return;
      }
      if (response.status !== 422 || !result.errors) throw new Error();
      for (const field of document.getElementsByName(result.csrfName)) field.value = result.csrfHash;
      // Keep password inputs in the current page so users can correct unrelated errors.
      for (const [name, message] of Object.entries(result.errors)) {
        const field = registration.elements.namedItem(name);
        if (field) showError(field, message);
        else notice.textContent = message;
      }
      registration.querySelector('[aria-invalid="true"]')?.focus();
    } catch {
      notice.textContent = 'Could not confirm registration. Try signing in before registering again.';
    } finally {
      button.disabled = false;
    }
  });
}

// Submit one addition at a time so every form uses the latest CSRF token.
// Preserve the release's sequential add requests.
let cartQueue = Promise.resolve();
document.addEventListener('submit', event => {
  const form = event.target;
  if (!form.matches('[data-cart-add]') && !event.submitter?.hasAttribute('data-add')) return;
  event.preventDefault();
  const button = event.submitter || form.querySelector('button');
  if (button.disabled) return;
  const quantity = form.elements.quantity.value;
  button.disabled = true;
  const status = form.querySelector('[role=status]');
  status.textContent = 'Adding…';
  cartQueue = cartQueue.then(async () => {
    try {
      const data = new FormData(form, button);
      data.set('action','add');
      data.set('quantity', quantity);
      const response = await fetch(button.getAttribute('formaction') || form.getAttribute('action'), {
        signal: AbortSignal.timeout(15000), method: 'POST', body: data, headers: {'X-Requested-With': 'XMLHttpRequest'}
      });
      const type = response.headers.get('content-type') || '';
      if (!type.includes('application/json')) {
        status.textContent = response.redirected
          ? 'Your session may have expired. Refresh the page and sign in again.'
          : 'The cart could not be updated. Refresh the page and try again.';
        return;
      }
      const result = await response.json();
      if (result.csrfName && result.csrfHash) {
        for (const field of document.getElementsByName(result.csrfName)) {
          field.value = result.csrfHash;
        }
      }
      if (!response.ok) {
        status.textContent = result.message || 'The cart could not be updated.';
        return;
      }
      const count = Number(result.count);
      if (!Number.isFinite(count)) {
        status.textContent = 'Check your cart to see the updated quantity.';
        return;
      }
      document.querySelectorAll('.cart-count').forEach(badge => badge.textContent = count);
      status.textContent = result.message || 'Added to cart.';
      const popup = document.querySelector('#cart-popup');
      if (popup && typeof popup.showModal === 'function') {
        const message = popup.querySelector('[data-cart-message]');
        if (message) message.textContent = status.textContent;
        if (!popup.open) popup.showModal();
      }
    } catch {
      status.textContent = 'Could not confirm the update. Check your cart before trying again.';
    } finally {
      button.disabled = false;
    }
  });
});

const booking = document.querySelector('#group-booking');
if (booking) {
  let requestNumber = 0;
  const retry = booking.querySelector('[data-retry]');
  let pending;
  const quantities = [...document.querySelectorAll('[data-equipment-id] input[type=number]')];
  const dirty = () => quantities.some(input => input.value !== input.defaultValue);
  for (const input of quantities) input.addEventListener('input', () => {
    booking.querySelector('button').disabled = true;
    document.querySelector('#booking-estimate').textContent = 'Update the item quantity before checkout.';
    if (!dirty()) updateAvailability();
  });
  const updateAvailability = async () => {
    const request = ++requestNumber;
    retry.hidden = true;
    pending?.abort();
    pending = new AbortController();
    const {pickup, due} = booking.elements;
    const button = booking.querySelector('button');
    const items = [...document.querySelectorAll('[data-equipment-id]')];
    due.min = pickup.value;
    const valid = pickup.validity.valid && due.validity.valid && due.value >= pickup.value;
    button.disabled = true;
    if (!valid) {
      document.querySelector('#booking-estimate').textContent = 'Choose valid dates to see the total.';
      items.forEach(item => item.querySelector('[data-availability]').textContent = 'Choose valid dates to check availability.');
      return;
    }
    for (const row of items) {
      row.querySelector('[name=pickup]').value = pickup.value;
      row.querySelector('[name=due]').value = due.value;
    }
    const days = Math.max(1, (due.valueAsNumber - pickup.valueAsNumber) / 86400000);
    const cents = [...booking.elements].filter(field => field.name === 'selected[]')
      .reduce((sum, field) => sum + BigInt(field.dataset.cents) * BigInt(field.dataset.units), 0n) * BigInt(days);
    const over = cents > 999999999999n;
    document.querySelector('#booking-estimate').textContent = over ? 'Total exceeds booking limit.' :
      'Total RM ' + (cents / 100n).toLocaleString('en-MY') + '.' + String(cents % 100n).padStart(2,'0') + ' · ' + days + ' billing day(s)';
    items.forEach(item => item.querySelector('[data-availability]').textContent = 'Checking availability…');
    try {
      const url = new URL(booking.dataset.availabilityUrl, document.baseURI);
      url.search = new URLSearchParams({pickup: pickup.value, due: due.value});
      const response = await fetch(url, {
        cache: 'no-store', signal: AbortSignal.any([pending.signal, AbortSignal.timeout(12000)]),
        headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}
      });
      if (!response.ok) throw new Error();
      const result = await response.json();
      if (request !== requestNumber) return;
      let available = true;
      items.forEach(item => {
        const count = result.items[item.dataset.equipmentId];
        if (!Number.isInteger(count)) throw new Error();
        const enough = count >= Number(item.dataset.quantity);
        const label = item.querySelector('[data-availability]');
        label.textContent = count + ' available for these dates' + (enough ? '' : ' · Reduce quantity or change dates');
        label.classList.toggle('text-danger', !enough);
        available = available && enough;
      });
      button.disabled = !available || over || dirty();
    } catch {
      if (request !== requestNumber) return;
      retry.hidden = false;
      items.forEach(item => item.querySelector('[data-availability]').textContent = 'Could not check availability. Retry or sign in again.');
    }
  };
  retry.addEventListener('click', updateAvailability);
  booking.addEventListener('input', updateAvailability);
  updateAvailability();
}

const filtersButton = document.querySelector('.mobile-filter');
if (filtersButton) {
  const filters = document.querySelector('#filters');
  const small = matchMedia('(max-width:900px)');
  function showFilters(show) {
    filters.hidden = !show;
    filtersButton.setAttribute('aria-expanded', String(show));
  }
  filtersButton.addEventListener('click', () => showFilters(filters.hidden));
  small.addEventListener('change', () => showFilters(!small.matches));
  showFilters(!small.matches);
}

// Native POST forms keep the submitter value (notably the Remove button).
document.addEventListener('submit', event => {
  const form = event.target;
  if (event.defaultPrevented || form.method !== 'post') return;
  if (form.hasAttribute('aria-busy')) {
    event.preventDefault();
    return;
  }
  form.setAttribute('aria-busy', 'true');
  setTimeout(() => form.removeAttribute('aria-busy'), 15000);
});
window.addEventListener('pageshow', () => {
  document.querySelectorAll('form[aria-busy]').forEach(form => form.removeAttribute('aria-busy'));
});


// Restore scroll and filter focus after a native GET navigation.
const filterScrollKey = 'peakgear:filter-scroll';
try {
  const saved = JSON.parse(sessionStorage.getItem(filterScrollKey) || 'null');
  sessionStorage.removeItem(filterScrollKey);
  if (saved && saved.path === location.pathname && saved.query === new URLSearchParams(location.search).toString() && Date.now() - saved.time < 30000) {
    const restore = () => {
      const form = document.querySelector('form.filters');
      if (form && saved.open && form.hidden) {
        form.hidden = false;
        document.querySelector('.mobile-filter')?.setAttribute('aria-expanded', 'true');
      }
      if (saved.focus) form?.elements.namedItem(saved.focus)?.focus?.({preventScroll:true});
      window.scrollTo({top:saved.y, left:saved.x, behavior:'instant'});
    };
    requestAnimationFrame(restore);
  }
} catch { /* Storage may be disabled; native navigation still works. */ }

// Read-only list filters: keep native GET submission as the no-JS fallback.
for (const form of document.querySelectorAll('form.filters')) {
  if (form.method !== 'get' || form.hasAttribute('data-confirm')) continue;
  const submit = form.querySelector('button[type=submit], button:not([type])');
  if (!submit || submit.name || submit.hasAttribute('formaction')) continue;
  let timer;
  let navigating = false;
  const fields = form.elements;
  const signature = () => new URLSearchParams(new FormData(form)).toString();
  const initial = signature();
  const ordered = (first, last, numeric = false) => {
    const a = fields.namedItem(first), b = fields.namedItem(last);
    if (!a || !b || !a.value || !b.value) return true;
    return numeric ? a.valueAsNumber <= b.valueAsNumber : a.value <= b.value;
  };
  const apply = () => {
    clearTimeout(timer);
    if (navigating || signature() === initial || !form.checkValidity()) return;
    if (!ordered('pickup', 'due') || !ordered('from', 'until') || !ordered('min', 'max', true)) return;
    form.requestSubmit(submit);
  };
  const isTyping = field => field.matches('input:not([type]), input[type=text], input[type=search], input[type=number]');
  const schedule = () => {
    clearTimeout(timer);
    timer = setTimeout(apply, 600);
  };
  form.addEventListener('input', event => {
    if (event.isComposing || !event.target.name) return;
    if (isTyping(event.target)) schedule();
  });
  form.addEventListener('compositionend', event => {
    if (isTyping(event.target)) schedule();
  });
  form.addEventListener('change', event => {
    const field = event.target;
    if (!field.name) return;
    if (isTyping(field)) schedule();
    else if (field.matches('select, input[type=date], input[type=checkbox], input[type=radio]')) apply();
  });
  form.addEventListener('submit', event => {
    clearTimeout(timer);
    if (navigating || !ordered('pickup', 'due') || !ordered('from', 'until') || !ordered('min', 'max', true)) {
      event.preventDefault();
      return;
    }
    navigating = true;
    try {
      const target = new URL(form.action, location.href);
      sessionStorage.setItem(filterScrollKey, JSON.stringify({
        path: target.pathname, query: signature(), x: window.scrollX, y: window.scrollY,
        focus: form.contains(document.activeElement) ? document.activeElement.name : '',
        open: !form.hidden, time: Date.now()
      }));
    } catch { /* Native navigation remains available. */ }
  });
  window.addEventListener('pageshow', () => { navigating = false; });
  // Retain the manual action for invalid ranges and as an accessible fallback.
  submit.textContent = 'Apply filters';
  submit.title = 'Filters apply automatically; you can also apply them manually.';
  if (form.classList.contains('catalogue-filters')) {
    submit.hidden = true;
    for (const field of form.elements) {
      if (!form.contains(field)) field.addEventListener('change', apply);
    }
  }
}

// Present the national number beside the fixed country indicator; accept pasted full numbers.
for (const field of document.querySelectorAll('.account-field input[type=tel]')) {
  const national = value => value.trim().replace(/^\+60[ -]*/, '').replace(/^0(?=[1-9])/, '');
  if (/^(?:\+60|0)?[0-9 ()-]+$/.test(field.value)) field.value = national(field.value);
  field.addEventListener('blur', () => { field.value = national(field.value); });
}

// Accessible field-level guidance, with native validation as the no-JS fallback.
for (const form of document.querySelectorAll('.account-fields')) {
  const fields = [...form.querySelectorAll('.account-field input')];
  const touched = new Set();
  const summary = document.createElement('div');
  summary.className = 'account-validation-summary';
  summary.setAttribute('role','alert');
  summary.hidden = true;
  form.prepend(summary);
  const check = field => {
    const v = field.value, key = field.name;
    let message = '';
    if (!v.trim()) message = 'Please enter ' + ({fullname:'your full name',email:'your email address',phone:'your phone number',emergency:'an emergency contact number',current:'your current password',password:'your password',confirm:'your password again'}[key] || 'a value') + '.';
    else if (key === 'fullname' && v.trim().length < 2) message = 'Enter at least 2 characters for your name.';
    else if (key === 'email' && (field.validity.typeMismatch || !/^[^\s@]+@(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/i.test(v))) message = 'Enter an email in the format name@example.com';
    else if (field.type === 'tel') {
      const n = v.replace(/[ ()-]/g,'').replace(/^(?:\+60|0)/,'');
      if (!/^(?:11[0-9]{8}|1[02-9][0-9]{7}|3[0-9]{8}|[4-79][0-9]{7}|8[0-9]{7})$/.test(n) && !(form.classList.contains('account-profile') && v === field.dataset.initial)) message = 'Use a Malaysian number, e.g. 12 345 6789 or 11 1234 5678.';
    } else if (key === 'password' && field.autocomplete === 'new-password' && (v.length < 8 || new TextEncoder().encode(v).length > 72)) message = 'Use at least 8 characters within the 72-byte limit.';
    else if (key === 'confirm' && v !== form.elements.password?.value) message = 'Passwords do not match. Repeat your new password.';
    if (!message && !field.validity.valid) message = 'Check the format or length of this field.';
    field.setAttribute('aria-invalid', String(!!message));
    field.closest('.account-field').classList.toggle('has-error', !!message);
    document.getElementById(key+'-error').textContent = message;
    return !message;
  };
  fields.forEach(field => {
    field.dataset.initial = field.value;
    field.addEventListener('blur', () => { touched.add(field); check(field); });
    field.addEventListener('input', () => { if (touched.has(field)) check(field); if (field.name === 'password' && touched.has(form.elements.confirm)) check(form.elements.confirm); if (!summary.hidden && !fields.some(f => f.getAttribute('aria-invalid') === 'true')) summary.hidden = true; });
  });
  form.noValidate = true;
  form.addEventListener('submit', event => {
    const invalid = fields.filter(field => { touched.add(field); return !check(field); });
    summary.hidden = !invalid.length;
    if (invalid.length) {
      event.preventDefault(); event.stopImmediatePropagation();
      summary.textContent = 'Please correct '+invalid.length+' highlighted '+(invalid.length === 1 ? 'field' : 'fields')+' to continue.';
      invalid[0].focus();
    }
  }, true);
}
