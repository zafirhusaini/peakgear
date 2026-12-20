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
  const {pickup, due} = booking.elements;
  const checkout = booking.querySelector('button');
  const retry = booking.querySelector('[data-retry]');
  const estimate = document.querySelector('#booking-estimate');
  const rows = [...document.querySelectorAll('[data-equipment-id]')];
  let revision = 0, pending, saving = false, uncertain = false, timer;
  const inputOf = row => row.querySelector('input[type=number]');
  const dirty = () => rows.some(row => inputOf(row).value !== inputOf(row).defaultValue);
  const datesValid = () => {
    due.min = pickup.value || pickup.min;
    const a = !pickup.value ? 'Choose your pickup date.' : !pickup.validity.valid ? 'Pickup must be today or later.' : '';
    const b = !due.value ? 'Choose your return date.' : due.value < pickup.value ? 'Return must be on or after pickup.' : !due.validity.valid ? 'Choose a valid return date.' : '';
    for (const [field,msg] of [[pickup,a],[due,b]]) {
      field.setAttribute('aria-invalid',String(!!msg));
      document.getElementById(field.name+'-error').textContent = msg;
    }
    return !a && !b;
  };
  const withinStock = row => !row.hasAttribute('data-stock') || Number(inputOf(row).value) <= Number(row.dataset.stock);
  const controls = () => rows.forEach(row => {
    const input = inputOf(row), count = Number(row.dataset.stock ?? 999999999);
    row.querySelector('[data-step="-1"]').disabled = uncertain || Number(input.value)<=1;
    row.querySelector('[data-step="1"]').disabled = uncertain || Number(input.value)>=count;
    input.readOnly = uncertain;
    const invalid = !input.validity.valid || !withinStock(row);
    input.setAttribute('aria-invalid',String(invalid));
    if (row.hasAttribute('data-stock')) {
      const label = row.querySelector('[data-availability]');
      label.textContent = !withinStock(row) ? (count === 0 ? 'Unavailable for these dates. Change dates or remove item.' : 'Only '+count+' available. Reduce quantity to '+count+' or change dates.') : count+' available';
      label.classList.toggle('text-danger',!withinStock(row));
    }
  });
  const refresh = async () => {
    const rev = ++revision;
    pending?.abort();
    checkout.disabled = true;
    retry.hidden = true;
    if (!datesValid()) { estimate.textContent = 'Check your rental dates'; return; }
    const days = Math.max(1,(due.valueAsNumber-pickup.valueAsNumber)/86400000);
    if (rows.some(row => !inputOf(row).validity.valid)) { estimate.textContent='Enter a whole quantity of at least 1'; return; }
    const cents = rows.reduce((sum,row)=>sum+BigInt(row.querySelector('[data-cents]').dataset.cents)*BigInt(inputOf(row).value),0n)*BigInt(days);
    const over = cents > 999999999999n;
    estimate.textContent = over ? 'Total exceeds booking limit' : 'RM '+(cents/100n).toLocaleString('en-MY')+'.'+String(cents%100n).padStart(2,'0')+' · '+days+(days===1?' day':' days');
    controls();
    if (saving || uncertain) return;
    pending = new AbortController();
    try {
      const url = new URL(booking.dataset.availabilityUrl,document.baseURI);
      url.search = new URLSearchParams({pickup:pickup.value,due:due.value});
      const response = await fetch(url,{cache:'no-store',signal:AbortSignal.any([pending.signal,AbortSignal.timeout(12000)]),headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
      if (!response.ok) throw Error();
      const result = await response.json();
      if (rev!==revision) return;
      let enough = true;
      for (const row of rows) {
        const count = result.items[row.dataset.equipmentId];
        if (!Number.isInteger(count)) throw Error();
        row.dataset.stock = count;
        const ok = count >= Number(inputOf(row).value);
        const label = row.querySelector('[data-availability]');
        label.textContent = ok ? count+' available' : count+' available · Reduce quantity or change dates';
        label.classList.toggle('text-danger',!ok);
        enough = enough && ok;
      }
      controls();
      if (rows.some(r=>inputOf(r).value!==inputOf(r).defaultValue && inputOf(r).validity.valid && withinStock(r))) { clearTimeout(timer); timer=setTimeout(save,500); }
      checkout.disabled = !enough || over || dirty() || saving || uncertain;
    } catch {
      if (rev!==revision) return;
      retry.hidden=false;
      rows.forEach(row=>row.querySelector('[data-availability]').textContent='Availability could not be checked');
    }
  };
  const save = async () => {
    if (saving || uncertain || !datesValid()) return;
    const row = rows.find(row=>inputOf(row).value!==inputOf(row).defaultValue && inputOf(row).validity.valid && withinStock(row));
    if (!row) { controls(); return; }
    const input = inputOf(row), form = input.form, msg = row.querySelector('.cart-item-message');
    if (!input.validity.valid) { msg.textContent='Enter a whole number of at least 1'; return; }
    saving=true; checkout.disabled=true; controls();
    msg.textContent='Saving…';
    const data = new FormData(form);
    data.set('pickup',pickup.value); data.set('due',due.value);
    const requested = input.value;
    try {
      const response = await fetch(form.action,{method:'POST',body:data,signal:AbortSignal.timeout(15000),headers:{'X-Requested-With':'XMLHttpRequest',Accept:'application/json'}});
      const result = await response.json();
      if (!result.csrfName || !result.csrfHash) throw Error();
      for (const field of document.getElementsByName(result.csrfName)) field.value=result.csrfHash;
      if (!response.ok) { if (input.value === requested) input.value=input.defaultValue; msg.textContent=result.message; }
      else {
        const latest = input.value;
        input.defaultValue=requested; input.value=latest; row.dataset.quantity=requested;
        row.querySelector('[data-units]').dataset.units=requested;
        row.querySelector('input[name^="quantities"]').value=requested;
        document.querySelectorAll('.cart-count').forEach(el=>el.textContent=result.count);
        msg.textContent='';
      }
    } catch { uncertain=true; msg.textContent='Could not confirm update. Refresh the cart before continuing.'; }
    finally { saving=false; controls(); refresh(); if (!uncertain && rows.some(r=>inputOf(r).value!==inputOf(r).defaultValue && inputOf(r).validity.valid && withinStock(r))) { clearTimeout(timer); timer=setTimeout(save,350); } }
  };
  const schedule = () => { clearTimeout(timer); controls(); refresh(); timer=setTimeout(save,500); };
  for (const row of rows) {
    const input=inputOf(row), form=input.form;
    row.querySelector('[data-manual]').hidden=true;
    for (const button of row.querySelectorAll('[data-step]')) {
      button.hidden=false;
      button.addEventListener('click',()=>{input.value=String(Math.max(1,Number(input.value||1)+Number(button.dataset.step))); schedule(); controls();});
    }
    input.addEventListener('input',schedule);
    form.addEventListener('submit',event=>{
      if(event.submitter?.value==='0') {
        if(saving||uncertain||!datesValid()){event.preventDefault();return;}
        form.elements.pickup.value=pickup.value;form.elements.due.value=due.value;
      } else {event.preventDefault();save();}
    });
  }
  pickup.addEventListener('change',()=>{if(pickup.validity.valid && due.value<pickup.value) due.value=pickup.value; rows.forEach(row=>delete row.dataset.stock);controls();schedule();});
  due.addEventListener('change',()=>{rows.forEach(row=>delete row.dataset.stock);controls();schedule();});
  retry.addEventListener('click',refresh);
  booking.addEventListener('submit',event=>{if(saving||dirty()||uncertain||!datesValid()||checkout.disabled)event.preventDefault();});
  window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
  controls();refresh();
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
  const manual = form.hasAttribute('data-manual-filters');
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
  if (!manual) {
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
  }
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
  submit.title = manual ? 'Apply selected filters' : 'Filters apply automatically; you can also apply them manually.';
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

// Prevent accidental duplicate confirmation while the booking is being processed.
const reviewConfirm = document.querySelector('#review-confirm');
if (reviewConfirm) {
  const submit = reviewConfirm.querySelector('button[type=submit]');
  const status = reviewConfirm.querySelector('[role=status]');
  let submitting = false;
  document.addEventListener('submit', event => {
    if (event.target !== reviewConfirm || event.defaultPrevented) return;
    if (submitting) { event.preventDefault(); return; }
    submitting = true; submit.disabled = true;
    submit.textContent = 'Confirming booking…';
    status.textContent = 'Please wait while we confirm your booking.';
  });
  window.addEventListener('pageshow', () => { submitting=false; submit.disabled=false; submit.textContent='Confirm rental booking'; status.textContent=''; });
}

// Return to the previous internal page when policy was opened outside checkout.
const policyBack = document.querySelector('[data-policy-back]');
if (policyBack && document.referrer) {
  try {
    const previous = new URL(document.referrer);
    if (previous.origin === location.origin && previous.pathname !== location.pathname && !/\/checkout(?:\/|$)/.test(previous.pathname)) policyBack.href = previous.href;
  } catch { /* Keep the safe fallback link. */ }
}

// Only return to a safe previous booking page, never a POST checkout or external site.
for (const back of document.querySelectorAll('[data-booking-back]')) {
  try {
    const previous = new URL(document.referrer);
    const list = new URL(back.href);
    if (previous.origin === list.origin && previous.pathname !== location.pathname && (previous.pathname === list.pathname || previous.pathname.startsWith(list.pathname + '/')) && !previous.pathname.endsWith('/pdf')) back.href = previous.href;
  } catch { /* Keep bookings fallback. */ }
}


const loginForm = document.querySelector('#login-form');
if (loginForm) {
  const submit = loginForm.querySelector('[type=submit]');
  loginForm.addEventListener('submit', event => {
    if (event.defaultPrevented) return;
    if (submit.disabled) { event.preventDefault(); return; }
    submit.disabled = true; submit.textContent = 'Signing in…';
  });
  window.addEventListener('pageshow', () => { submit.disabled = false; submit.textContent = 'Sign in'; });
}

/* Management forms: accessible native constraint feedback, without replacing server checks. */
if(document.querySelector('.layout .side')){
 let serial=0;
 for(const form of document.querySelectorAll('.layout form')){
 if(form.matches('.account-fields,#availability-filters,#report-filters,#utilisation-filters,#operations-rental-filters'))continue;
 const fields=[...form.elements].filter(el=>el.matches('input:not([type=hidden]):not([type=checkbox]):not([type=radio]),select,textarea'));
 const touched=new Set();
 function check(el){
 if(!el.willValidate)return true;
 let message='';
 if(el.required&&el.type!=='file'&&!el.value.trim())message='Please complete this field.';
 else if(el.name==='name'&&el.value.trim().length<2)message='Enter at least 2 characters.';
 else if(el.name==='daily_rate'&&el.value&&!/^\d{1,8}(\.\d{1,2})?$/.test(el.value))message='Enter a valid price with up to 2 decimal places.';
 else if(el.type==='file'&&el.files.length){const file=el.files[0];if(file.size>4194304)message='Choose an image of 4 MB or smaller.';else if(!/\.(jpe?g|png|webp)$/i.test(file.name))message='Choose a JPEG, PNG or WebP image.';}
 if(!message&&!el.validity.valid)message=el.validity.rangeUnderflow?'Enter a value of at least '+el.min+'.':el.validity.rangeOverflow?'Enter a value of '+el.max+' or less.':el.validity.stepMismatch?'Enter a valid number in the required format.':el.validationMessage;
 let note=el._adminError;
 if(!note&&message){note=document.createElement('small');note.id='admin-field-error-'+(++serial);note.className='admin-field-error';note.setAttribute('aria-live','polite');el.insertAdjacentElement('afterend',note);el._adminError=note;el.setAttribute('aria-describedby',[el.getAttribute('aria-describedby'),note.id].filter(Boolean).join(' '));}
 if(note){note.textContent=message;note.hidden=!message;}
 el.classList.toggle('admin-invalid',!!message);el.setAttribute('aria-invalid',String(!!message));return !message;
 }
 for(const el of fields){el.addEventListener('blur',()=>{touched.add(el);check(el);});el.addEventListener('input',()=>{if(touched.has(el))check(el);});el.addEventListener('change',()=>{touched.add(el);check(el);});el.addEventListener('invalid',()=>{touched.add(el);el.closest('details')?.setAttribute('open','');check(el);});}
 form.addEventListener('submit',e=>{const bad=fields.filter(el=>!check(el));if(bad.length){e.preventDefault();e.stopImmediatePropagation();bad[0].closest('details')?.setAttribute('open','');bad[0].focus();}},true);
 }
}


/* Homepage motion: static by default, reversible on desktop. */
(()=>{const track=document.querySelector('.home-portal-track'),hero=track?.querySelector('.home-portal');if(!hero)return;const motion=matchMedia('(prefers-reduced-motion: reduce)'),desktop=matchMedia('(min-width: 900px)');let frame=0;function paint(){frame=0;const enabled=!motion.matches&&desktop.matches;track.classList.toggle('is-portal',enabled);hero.classList.toggle('home-motion',enabled);const p=enabled?Math.max(0,Math.min(1,(82-track.getBoundingClientRect().top)/700)):1;hero.style.setProperty('--home-image-scale',String(1.08-.08*p));hero.style.setProperty('--home-title-scale',String(1+.035*p));hero.style.setProperty('--home-title-shift',String(-20*p)+'px');hero.style.setProperty('--home-tracking',String(-.045-.015*p)+'em');hero.style.setProperty('--home-panel-left',String(-105*p)+'%');hero.style.setProperty('--home-panel-right',String(105*p)+'%');}function schedule(){if(!frame)frame=requestAnimationFrame(paint);}window.addEventListener('scroll',schedule,{passive:true});window.addEventListener('resize',schedule,{passive:true});motion.addEventListener('change',schedule);desktop.addEventListener('change',schedule);paint();})();
(()=>{const deck=document.querySelector('.home-deck'),controls=document.querySelector('.home-deck-controls');if(!deck||!controls)return;const cards=[...deck.querySelectorAll('.gear-card-body')];if(cards.length<2)return;let index=0,drag=null;const status=controls.querySelector('[data-deck-status]');deck.classList.add('is-deck');deck.tabIndex=0;controls.hidden=false;function render(){cards.forEach((card,i)=>{const depth=(i-index+cards.length)%cards.length;card.inert=depth!==0;card.setAttribute('aria-hidden',String(depth!==0));card.style.setProperty('--deck-z',String(cards.length-depth));card.style.setProperty('--deck-x',depth*5+'px');card.style.setProperty('--deck-y',depth*7+'px');card.style.setProperty('--deck-r',depth*1.5+'deg');card.style.setProperty('--deck-s',String(1-depth*.025));});status.textContent=(index+1)+' / '+cards.length;}function step(n){if(cards[index].contains(document.activeElement))deck.focus();index=(index+n+cards.length)%cards.length;render();}controls.querySelector('[data-deck-prev]').addEventListener('click',()=>step(-1));controls.querySelector('[data-deck-next]').addEventListener('click',()=>step(1));deck.addEventListener('keydown',e=>{if(e.target!==deck)return;if(e.key==='ArrowLeft'||e.key==='ArrowRight'){e.preventDefault();step(e.key==='ArrowLeft'?-1:1);}});deck.addEventListener('pointerdown',e=>{if(e.button!==0||e.target.closest('a,button,input,form'))return;drag={id:e.pointerId,x:e.clientX,card:cards[index]};deck.setPointerCapture(e.pointerId);drag.card.classList.add('is-dragging');});deck.addEventListener('pointermove',e=>{if(!drag||drag.id!==e.pointerId)return;const dx=e.clientX-drag.x;drag.card.style.setProperty('--deck-x',dx+'px');drag.card.style.setProperty('--deck-r',dx/18+'deg');});function finish(e){if(!drag||drag.id!==e.pointerId)return;const dx=e.clientX-drag.x;drag.card.classList.remove('is-dragging');drag=null;if(e.type==='pointerup'&&Math.abs(dx)>deck.clientWidth*.1)step(dx<0?1:-1);else render();}deck.addEventListener('pointerup',finish);deck.addEventListener('pointercancel',finish);render();})();
