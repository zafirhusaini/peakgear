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
      const response = await fetch(form.action, {
        method: 'POST', body: data, headers: {'X-Requested-With': 'XMLHttpRequest'}
      });
      const result = await response.json();
      if (!result.csrfHash || !Number.isInteger(result.count)) throw new Error();
      for (const field of document.getElementsByName(result.csrfName)) {
        field.value = result.csrfHash;
      }
      document.querySelectorAll('.cart-count').forEach(badge => badge.textContent = result.count);
      status.textContent = result.message;
    } catch {
      status.textContent = 'Could not confirm the update. Check your cart before trying again.';
    } finally {
      button.disabled = false;
    }
  });
});

document.querySelectorAll('article [data-book-item]').forEach(button => {
  const preview = button.closest('article').querySelector('.filters');
  preview.addEventListener('input', () => {
    button.disabled = true;
    button.textContent = 'Update preview to confirm';
  });
});
