document.addEventListener('submit', event => {
  const message=event.target.dataset.confirm;
  if(message && !window.confirm(message)) event.preventDefault();
});
document.querySelector('#show')?.addEventListener('click',event=>{
  const input=document.querySelector('#password');
  input.type=input.type==='password'?'text':'password';
  event.target.textContent=input.type==='password'?'Show':'Hide';
});
document.querySelector('[name=photo]')?.addEventListener('change',event=>{
  const file=event.target.files[0]; if(!file)return;
  const image=document.querySelector('#photo-preview'); image.src=URL.createObjectURL(file); image.hidden=false;
});
document.querySelector('#rental-dates')?.addEventListener('change',event=>{
  const form=event.currentTarget;
  form.due.min=form.pickup.value;
  if(form.due.value<form.pickup.value) form.due.value=form.pickup.value;
  if(form.checkValidity()) form.requestSubmit();
});
const toggle=document.querySelector('#toggle');
const side=document.querySelector('#side');
const mobileMenu=window.matchMedia('(max-width:800px)');
if(toggle){
  const update=()=>toggle.setAttribute('aria-expanded',String(mobileMenu.matches?side.classList.contains('open'):!side.classList.contains('collapsed')));
  toggle.addEventListener('click',()=>{side.classList.toggle(mobileMenu.matches?'open':'collapsed');update();});
  const close=()=>{side.classList.remove('open');update();};
  document.addEventListener('click',e=>{if(!side.contains(e.target)&&!toggle.contains(e.target))close();});
  document.addEventListener('keydown',e=>{if(e.key==='Escape'){close();toggle.focus();}});
  mobileMenu.addEventListener('change',close);update();
}
document.querySelectorAll('[data-demo-email]').forEach(button => {
  button.addEventListener('click', () => {
    document.querySelector('#email').value = button.dataset.demoEmail;
    document.querySelector('#password').value = button.dataset.demoPassword;
  });
});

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
        method: 'POST', body: new FormData(registration),
        headers: {'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json'}
      });
      const result = await response.json();
      if (response.ok && result.redirect) {
        window.location.assign(result.redirect);
        return;
      }
      if (response.status !== 422 || !result.errors) throw new Error();
      registration.elements.namedItem(result.csrfName).value = result.csrfHash;
      for (const [name, message] of Object.entries(result.errors)) {
        const field = registration.elements.namedItem(name);
        if (field) showError(field, message);
        else notice.textContent = message;
      }
      registration.querySelector('[aria-invalid="true"]')?.focus();
    } catch {
      notice.textContent = 'Could not confirm registration. Please try again.';
    } finally {
      button.disabled = false;
    }
  });
}

// Submit one addition at a time so every form uses the latest CSRF token.
let cartQueue = Promise.resolve();
document.addEventListener('submit', event => {
  const form = event.target;
  if (!form.matches('[data-cart-add]')) return;
  event.preventDefault();
  const button = form.querySelector('button');
  if (button.disabled) return;
  const quantity = form.elements.quantity.value;
  button.disabled = true;
  const status = form.querySelector('[role=status]');
  status.textContent = 'Adding…';
  cartQueue = cartQueue.then(async () => {
    try {
      const data = new FormData(form);
      data.set('quantity', quantity);
      const response = await fetch(form.getAttribute('action'), {
        method: 'POST', body: data, headers: {'X-Requested-With': 'XMLHttpRequest'}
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
  const updateAvailability = async () => {
    const request = ++requestNumber;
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
    const days = Math.max(1, (due.valueAsNumber - pickup.valueAsNumber) / 86400000);
    const cents = [...booking.elements].filter(field => field.name === 'selected[]')
      .reduce((sum, field) => sum + Number(field.dataset.cents), 0);
    document.querySelector('#booking-estimate').textContent = 'Booking total: RM ' +
      (cents * days / 100).toLocaleString('en-MY', {minimumFractionDigits: 2, maximumFractionDigits: 2}) +
      ' · ' + days + ' billing day(s)';
    items.forEach(item => item.querySelector('[data-availability]').textContent = 'Checking availability…');
    try {
      const url = new URL(booking.dataset.availabilityUrl, document.baseURI);
      url.search = new URLSearchParams({pickup: pickup.value, due: due.value});
      const response = await fetch(url, {cache: 'no-store', headers: {'Accept': 'application/json'}});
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
      button.disabled = !available;
    } catch {
      if (request !== requestNumber) return;
      items.forEach(item => item.querySelector('[data-availability]').textContent = 'Could not check availability. Change a date to retry.');
    }
  };
  booking.addEventListener('input', updateAvailability);
  updateAvailability();
}
