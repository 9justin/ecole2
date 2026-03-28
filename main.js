// ================================================================
//  assets/js/main.js  —  JavaScript global
// ================================================================

/* ── Menu mobile ────────────────────────────────────────────── */
function toggleMenu() {
  const m = document.getElementById('mobileMenu');
  if (m) m.classList.toggle('open');
}
document.addEventListener('click', function(e) {
  const m = document.getElementById('mobileMenu');
  const b = document.querySelector('.burger');
  if (m && b && !m.contains(e.target) && !b.contains(e.target)) {
    m.classList.remove('open');
  }
});

/* ── Accordéon classes ─────────────────────────────────────── */
function toggleClasse(btn) {
  const wrap  = btn.nextElementSibling;
  const arrow = btn.querySelector('.ct-arrow');
  const open  = wrap.classList.toggle('open');
  btn.classList.toggle('open', open);
  if (arrow) arrow.classList.toggle('open', open);
}

/* ── Toast ─────────────────────────────────────────────────── */
function toast(msg, type = 'ok') {
  const existing = document.querySelectorAll('.toast');
  existing.forEach(t => t.remove());
  const t = document.createElement('div');
  t.className   = 'toast toast-' + type;
  t.textContent = msg;
  document.body.appendChild(t);
  setTimeout(() => { t.style.opacity = '0'; t.style.transition = 'opacity .3s'; }, 3200);
  setTimeout(() => t.remove(), 3600);
}

/* ── Formater un nombre en FCFA ────────────────────────────── */
function fmtFcfa(v) {
  return parseFloat(v || 0).toLocaleString('fr-FR') + ' FCFA';
}

/* ── Confirmation de suppression ───────────────────────────── */
function confirmDelete(msg) {
  return confirm(msg || 'Êtes-vous sûr de vouloir supprimer cet élément ?');
}

/* ── Recherche dans tableau ────────────────────────────────── */
function filterTable(inputId, tableId) {
  const val   = document.getElementById(inputId).value.toLowerCase();
  const rows  = document.querySelectorAll('#' + tableId + ' tbody tr');
  rows.forEach(row => {
    row.style.display = row.textContent.toLowerCase().includes(val) ? '' : 'none';
  });
}

/* ── Sélection paiement (formulaire inscription) ───────────── */
function pickPay(val, el) {
  window._selectedPay = val;
  document.querySelectorAll('.paycard').forEach(c => c.classList.remove('sel'));
  el.classList.add('sel');
  const inp = document.getElementById('mode_paiement');
  if (inp) inp.value = val;
}

/* ── Auto-fermeture des alertes après 5s ───────────────────── */
document.addEventListener('DOMContentLoaded', function () {
  const alerts = document.querySelectorAll('.alert.auto-close');
  alerts.forEach(a => {
    setTimeout(() => {
      a.style.opacity = '0'; a.style.transition = 'opacity .4s';
      setTimeout(() => a.remove(), 400);
    }, 5000);
  });

  // Ouvrir le premier accordéon automatiquement
  const firstToggle = document.querySelector('.classe-toggle');
  if (firstToggle) toggleClasse(firstToggle);
});
