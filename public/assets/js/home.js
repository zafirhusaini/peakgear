// The static layout is also the reduced-motion and short-screen version.
const track = document.querySelector('.home-portal-track');
const hero = track.querySelector('.home-portal');
const motion = matchMedia('(prefers-reduced-motion: no-preference)');
const desktop = matchMedia('(min-width: 900px) and (min-height: 740px)');
let frame = 0;

function paintPortal() {
  frame = 0;
  const start = document.querySelector('.mast').offsetHeight;
  const active = motion.matches && desktop.matches && hero.querySelector('.home-hero-copy').offsetHeight <= window.innerHeight - start;
  track.classList.toggle('is-portal', active);
  hero.classList.toggle('home-motion', active);
  const progress = active ? Math.max(0, Math.min(1, (start - track.getBoundingClientRect().top) / 700)) : 0;
  hero.style.setProperty('--home-image-scale', active ? 1.08 - .08 * progress : 1);
  hero.style.setProperty('--home-title-scale', 1 + .035 * progress);
  hero.style.setProperty('--home-title-shift', -2.5 * progress + 'vw');
  hero.style.setProperty('--home-tracking', (-.045 - .015 * progress) + 'em');
  hero.style.setProperty('--home-panel-left', -105 * progress + '%');
  hero.style.setProperty('--home-panel-right', 105 * progress + '%');
}

function schedulePaint() {
  if (!frame) frame = requestAnimationFrame(paintPortal);
}
window.addEventListener('scroll', schedulePaint, {passive: true});
window.addEventListener('resize', schedulePaint);
motion.addEventListener('change', schedulePaint);
paintPortal();

function setupDeck(deck) {
  const cards = [...deck.querySelectorAll('.gear-card-body')];
  if (cards.length < 2) return;
  const controls = deck.nextElementSibling;
  const status = controls.querySelector('[data-deck-status]');
  let index = 0;
  let drag = null;
  let throwing = false;
  let suppressClick = false;
  const compact = matchMedia('(max-width: 639px)');
  function syncLayout() {
    const stacked = compact.matches;
    deck.classList.toggle('is-deck', stacked);
    controls.hidden = controls.nextElementSibling.hidden = !stacked;
    if (stacked) {
      const focused = cards.findIndex(card => card.contains(document.activeElement));
      if (focused >= 0) index = focused;
      deck.tabIndex = 0;
      render();
    } else {
      deck.removeAttribute('tabindex');
      drag = null;
      suppressClick = false;
      for (const card of cards) {
        card.inert = false;
        card.classList.remove('is-dragging');
      }
    }
  }

  function render() {
    cards.forEach((card, i) => {
      const depth = (i - index + cards.length) % cards.length;
      card.inert = depth !== 0;
      card.style.setProperty('--deck-z', cards.length - depth);
      card.style.setProperty('--deck-x', depth * 4 + 'px');
      card.style.setProperty('--deck-y', depth * 7 + 'px');
      card.style.setProperty('--deck-r', depth * 1.4 + 'deg');
      card.style.setProperty('--deck-s', 1 - depth * .025);
    });
    status.textContent = (index + 1) + ' / ' + cards.length;
  }

  async function step(direction) {
    if (!compact.matches || throwing || drag) return;
    throwing = true;
    const card = cards[index];
    if (card.contains(document.activeElement)) deck.focus({preventScroll: true});
    if (motion.matches && card.animate) {
      const fly = card.animate([
        {transform: getComputedStyle(card).transform},
        {transform: 'translate(' + (-direction * 110) + '%, -9%) rotate(' + (-direction * 14) + 'deg)', opacity: 0}
      ], {duration: 260, easing: 'ease-in', fill: 'forwards'});
      try { await fly.finished; } catch { /* Finish re-stacking if interrupted. */ }
      fly.cancel();
    }
    if (!compact.matches) { throwing = false; return; }
    index = (index + direction + cards.length) % cards.length;
    render();
    card.classList.remove('is-dragging');
    throwing = false;
  }

  controls.querySelector('[data-deck-prev]').addEventListener('click', () => step(-1));
  controls.querySelector('[data-deck-next]').addEventListener('click', () => step(1));
  deck.addEventListener('keydown', event => {
    if (!compact.matches) return;
    if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
    event.preventDefault();
    step(event.key === 'ArrowLeft' ? -1 : 1);
  });
  deck.addEventListener('dragstart', event => { if (compact.matches) event.preventDefault(); });
  deck.addEventListener('click', event => {
    if (suppressClick && event.detail) {
      event.preventDefault();
      event.stopPropagation();
    }
  }, true);
  deck.addEventListener('pointerdown', event => {
    suppressClick = false;
    if (!compact.matches || throwing || drag || !event.isPrimary || event.button !== 0 || event.target.closest('.card-actions')) return;
    drag = {id: event.pointerId, x: event.clientX, card: cards[index]};
    // Capture on the pressed element so tapping a product link still opens it.
    event.target.setPointerCapture(event.pointerId);
  });
  deck.addEventListener('pointermove', event => {
    if (drag?.id !== event.pointerId) return;
    const dx = event.clientX - drag.x;
    if (!suppressClick && Math.abs(dx) < 6) return;
    suppressClick = true;
    drag.card.classList.add('is-dragging');
    drag.card.style.setProperty('--deck-x', dx + 'px');
    if (motion.matches) {
      drag.card.style.setProperty('--deck-r', dx / 18 + 'deg');
      drag.card.style.setProperty('--deck-s', 1.015);
    }
  });
  function finish(event) {
    if (drag?.id !== event.pointerId) return;
    const dx = event.clientX - drag.x;
    const card = drag.card;
    drag = null;
    if (event.type === 'pointerup' && Math.abs(dx) > deck.clientWidth * .1) {
      suppressClick = true;
      step(dx < 0 ? 1 : -1);
    } else {
      card.classList.remove('is-dragging');
      render();
    }
  }
  for (const name of ['pointerup', 'pointercancel', 'lostpointercapture']) deck.addEventListener(name, finish);
  compact.addEventListener('change', syncLayout);
  syncLayout();
}
document.querySelectorAll('.home-deck').forEach(setupDeck);
