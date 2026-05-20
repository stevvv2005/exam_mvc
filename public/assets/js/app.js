const STATE = { currentTab: 'all', debounceTimer: null, selectedEvent: null, prevStats: null, unsubscribeLink: '' };
const CAT = { tech: '#2563EB', design: '#7C3AED', business: '#EA580C', science: '#16A34A' };

function showToast(message, type = 'info') {
  const box = document.getElementById('toast-container');
  if (!box) return;
  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.textContent = message;
  box.appendChild(toast);
  setTimeout(() => toast.remove(), 3500);
}

function showSkeletons() {
  const grid = document.getElementById('events-grid');
  if (grid) grid.innerHTML = '<div class="col-span-full p-8 bg-white border rounded-xl">Chargement...</div>';
}

function showGridError(message) {
  const grid = document.getElementById('events-grid');
  if (grid) grid.innerHTML = `<div class="col-span-full p-8 bg-red-50 text-red-700 border border-red-200 rounded-xl">${message}</div>`;
}

async function loadEvents() {
  const keyword = document.getElementById('search-input')?.value ?? '';
  const category = document.getElementById('filter-category')?.value ?? '';
  const hasPlaces = document.getElementById('filter-places')?.value === '1';
  showSkeletons();
  try {
    const response = await fetch('index.php?route=/api/events', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ keyword, category, has_places: hasPlaces, tab: STATE.currentTab })
    });
    if (!response.ok) throw new Error('HTTP ' + response.status);
    const data = await response.json();
    if (data.success) renderEventCards(data.data);
    else showGridError(data.error ?? 'Erreur inconnue.');
  } catch (err) {
    showToast('Impossible de charger les événements.', 'error');
    showGridError('Erreur réseau. Veuillez réessayer.');
  }
}

function renderEventCards(list) {
  const grid = document.getElementById('events-grid');
  if (!grid) return;
  if (!list.length) {
    grid.innerHTML = '<div class="col-span-full p-8 bg-white border rounded-xl text-center">Aucun événement trouvé.</div>';
    return;
  }
  grid.innerHTML = list.map(e => {
    const pct = Number(e.fill_percentage || 0);
    const full = Number(e.available_places) <= 0;
    const color = CAT[e.category] || '#2563EB';
    return `<article data-event-id="${e.id}" class="event-card cat-${e.category} bg-white border rounded-xl p-5 grid gap-3" style="--c:${color}">
      <span class="text-xs font-black uppercase" style="color:${color}">${e.category}</span>
      <h2 class="font-black text-xl">${escapeHtml(e.title)}</h2>
      <p class="text-sm text-gray-600">${escapeHtml(e.description || '')}</p>
      <p class="text-sm">${escapeHtml(e.location)} - ${new Date(e.event_date).toLocaleString('fr-FR')}</p>
      <div><div class="flex justify-between text-sm"><span><b class="registered-count">${e.registered_count}</b> / ${e.capacity}</span><span>${pct}%</span></div><div class="h-2 bg-gray-200 rounded-full overflow-hidden"><div class="progress-bar" style="width:${pct}%"></div></div></div>
      <button class="btn-register ${full ? 'bg-gray-400' : 'bg-gray-900'} text-white rounded-lg py-2 font-bold" ${full ? 'disabled' : ''}>${full ? 'Complet' : "S'inscrire"}</button>
    </article>`;
  }).join('');
  grid.querySelectorAll('.btn-register').forEach(btn => btn.addEventListener('click', () => openRegistration(btn.closest('[data-event-id]'))));
}

function openRegistration(card) {
  STATE.selectedEvent = Number(card.dataset.eventId);
  document.getElementById('reg-title').textContent = card.querySelector('h2').textContent;
  document.getElementById('copy-unsub')?.classList.add('hidden');
  document.getElementById('reg-dialog').showModal();
}

async function registerToEvent(eventId) {
  const name = document.getElementById('reg-name').value.trim();
  const email = document.getElementById('reg-email').value.trim();
  const btn = document.querySelector(`[data-event-id="${eventId}"] .btn-register`);
  if (!name || !email) { showToast('Nom et email obligatoires.', 'error'); return; }
  setButtonLoading(btn, true);
  try {
    const res = await fetch('index.php?route=/api/events/register', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ event_id: eventId, name, email })
    });
    const data = await res.json();
    if (data.success) {
      showToast('Inscription confirmée !', 'success');
      STATE.unsubscribeLink = data.unsubscribe_link;
      document.getElementById('copy-unsub')?.classList.remove('hidden');
      const card = document.querySelector(`[data-event-id="${eventId}"]`);
      const counter = card?.querySelector('.registered-count');
      const bar = card?.querySelector('.progress-bar');
      if (counter) animateCounter(counter, parseInt(counter.textContent), parseInt(counter.textContent) + 1);
      if (bar) bar.style.width = data.capacity_pct + '%';
      if (data.is_full && btn) { btn.disabled = true; btn.textContent = 'Complet'; }
    } else showToast(data.error ?? 'Erreur inscription.', 'error');
  } catch (err) {
    showToast('Erreur réseau.', 'error');
  } finally {
    setButtonLoading(btn, false);
  }
}

function debounceSearch() {
  clearTimeout(STATE.debounceTimer);
  STATE.debounceTimer = setTimeout(() => loadEvents(), 400);
}

async function fetchDashboardStats() {
  try {
    const res = await fetch('index.php?route=/api/stats');
    const data = await res.json();
    if (!data.success) throw new Error(data.error || 'API');
    const total = data.per_event.reduce((s, e) => s + Number(e.registered_count), 0);
    fadeValue('d-total', total);
    fadeValue('d-new', data.recent_24h);
    const top = document.getElementById('top-list');
    if (top) top.innerHTML = data.top3.map(e => `<div class="p-3 rounded-lg bg-gray-50 flex justify-between"><b>${escapeHtml(e.title)}</b><span>${e.fill_percentage}%</span></div>`).join('');
    if (STATE.prevStats) data.per_event.forEach(e => {
      const old = STATE.prevStats.per_event.find(x => x.id == e.id);
      if (old && Number(old.fill_percentage) < 100 && Number(e.fill_percentage) >= 100) showToast(`${e.title} est complet.`, 'info');
    });
    STATE.prevStats = data;
    const last = document.getElementById('last-update');
    if (last) last.textContent = new Date().toLocaleTimeString('fr-FR');
  } catch (err) {
    showToast('Dashboard indisponible, nouvel essai automatique.', 'error');
    setTimeout(fetchDashboardStats, 10000);
  }
}

function setButtonLoading(btn, loading) { if (btn) btn.disabled = loading; }
function animateCounter(el, from, to) { el.textContent = to; }
function fadeValue(id, value) { const el = document.getElementById(id); if (el) { el.style.transition = 'opacity .3s'; el.style.opacity = '0'; setTimeout(() => { el.textContent = value; el.style.opacity = '1'; }, 120); } }
function escapeHtml(s) { return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m])); }

document.getElementById('search-input')?.addEventListener('input', debounceSearch);
document.getElementById('filter-category')?.addEventListener('change', loadEvents);
document.getElementById('filter-places')?.addEventListener('change', loadEvents);
document.querySelectorAll('.tab-btn').forEach(btn => btn.addEventListener('click', () => { STATE.currentTab = btn.dataset.tab; document.querySelectorAll('.tab-btn').forEach(b => b.className = 'tab-btn px-4 py-2 rounded-lg bg-white border'); btn.className = 'tab-btn bg-gray-900 text-white px-4 py-2 rounded-lg'; loadEvents(); }));
document.getElementById('reg-submit')?.addEventListener('click', e => { e.preventDefault(); registerToEvent(STATE.selectedEvent); });
document.getElementById('copy-unsub')?.addEventListener('click', async () => { await navigator.clipboard.writeText(STATE.unsubscribeLink); showToast('Lien copié.', 'success'); });
if (document.getElementById('create-form')?.dataset.ajax === '1') document.getElementById('create-form')?.addEventListener('submit', async e => {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(e.currentTarget).entries());
  try {
    const res = await fetch('index.php?route=/api/events/create', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
    const json = await res.json();
    if (json.success) {
      showToast('Événement créé.', 'success');
      e.currentTarget.reset();
      setTimeout(() => { window.location.href = 'index.php?route=/'; }, 700);
    }
    else showToast(json.error || 'Erreur création.', 'error');
  } catch { showToast('Erreur réseau.', 'error'); }
});
if (document.getElementById('events-grid')) loadEvents();
if (document.getElementById('top-list')) { fetchDashboardStats(); setInterval(fetchDashboardStats, 30000); }
