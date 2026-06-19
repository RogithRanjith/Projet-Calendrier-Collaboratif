/* ================================================
   CALENDRIER COLLABORATIF — app.js
   ================================================ */

var API     = 'api.php';
var JOURS   = ['Lundi','Mardi','Mercredi','Jeudi','Vendredi'];
var START_H = 8;
var END_H   = 18;
var SLOT_PX = 16;

var COLORS = [
  '#3B5BDB','#E67700','#2F9E44','#C92A2A',
  '#862E9C','#1098AD','#D9480F','#5C7CFA'
];

var scheduleData  = null;
var currentUser   = null;
var currentMonday = null;

/* ================================================
   GESTION DES SEMAINES
   ================================================ */
function getMondayOf(date) {
  var d   = new Date(date);
  var day = d.getDay();
  var diff = (day === 0) ? -6 : 1 - day;
  d.setDate(d.getDate() + diff);
  d.setHours(0,0,0,0);
  return d;
}

function formatDate(date) {
  return String(date.getDate()).padStart(2,'0') + '/' +
         String(date.getMonth()+1).padStart(2,'0') + '/' +
         date.getFullYear();
}

function updateWeekLabel() {
  var ven = new Date(currentMonday);
  ven.setDate(ven.getDate() + 4);
  document.getElementById('week-label').textContent =
    'Semaine du ' + formatDate(currentMonday) + ' au ' + formatDate(ven);
}

function changeWeek(delta) {
  currentMonday = new Date(currentMonday);
  currentMonday.setDate(currentMonday.getDate() + delta * 7);
  updateWeekLabel();
  applyFilters();
}

function goToToday() {
  currentMonday = getMondayOf(new Date());
  updateWeekLabel();
  applyFilters();
}

function getDateOfDay(jourNom) {
  var idx = JOURS.indexOf(jourNom);
  if (idx === -1) return null;
  var d = new Date(currentMonday);
  d.setDate(d.getDate() + idx);
  return d;
}

/* ================================================
   UTILS
   ================================================ */
function ajax(data) {
  var fd = new FormData();
  for (var k in data) {
    if (Array.isArray(data[k])) {
      data[k].forEach(function(v) { fd.append(k + '[]', v); });
    } else {
      fd.append(k, data[k]);
    }
  }
  return fetch(API, { method:'POST', body:fd }).then(function(r){ return r.json(); });
}

function toast(msg, type) {
  type = type || 'info';
  var t = document.createElement('div');
  t.className = 'toast ' + type;
  t.innerHTML = '<span>' + msg + '</span>';
  document.getElementById('toast-container').appendChild(t);
  setTimeout(function(){ t.remove(); }, 3000);
}

function timeToSlot(hhmm) {
  var parts = hhmm.split(':');
  return (parseInt(parts[0]) - START_H) * 4 + Math.floor(parseInt(parts[1]) / 15);
}

/* ================================================
   RENDU DU CALENDRIER
   ================================================ */
function renderCalendar(data, filterType, filterGroupe) {
  filterType   = filterType   || '';
  filterGroupe = filterGroupe || '';

  var totalSlots = (END_H - START_H) * 4;

  /* ---- EN-TETES ---- */
  var headRow = document.getElementById('cal-head-row');
  headRow.innerHTML = '';

  // Cellule vide coin haut-gauche
  var corner = document.createElement('div');
  corner.className = 'cal-head-cell';
  corner.style.borderLeft = 'none';
  headRow.appendChild(corner);

  JOURS.forEach(function(j) {
    var d   = getDateOfDay(j);
    var th  = document.createElement('div');
    th.className = 'cal-head-cell';
    th.innerHTML = '<div>' + j + '</div>' +
      '<div class="cal-head-date">' + (d ? formatDate(d) : '') + '</div>';
    headRow.appendChild(th);
  });

  /* ---- CORPS ---- */
  var body = document.getElementById('cal-body');
  body.innerHTML = '';

  for (var s = 0; s < totalSlots; s++) {
    var h     = START_H + Math.floor(s / 4);
    var m     = (s % 4) * 15;
    var isH   = (m === 0);
    var isHalf= (m === 30);

    // Colonne heure
    var tc = document.createElement('div');
    tc.className = 'cal-time' + (isH ? ' hour-mark' : '');
    tc.textContent = isH   ? String(h).padStart(2,'0') + ':00'
                   : isHalf? String(h).padStart(2,'0') + ':30'
                   : '';
    body.appendChild(tc);

    // Colonnes jours
    JOURS.forEach(function(jour) {
      var cell = document.createElement('div');
      cell.className = 'cal-cell' + (isH ? ' hour-mark' : (isHalf ? ' half-mark' : ''));
      cell.dataset.jour = jour;
      cell.dataset.slot = s;
      body.appendChild(cell);
    });
  }

  /* ---- BLOCS DE COURS ---- */
  var cours = data.cours.filter(function(c) {
    if (filterType   && c.type !== filterType)                   return false;
    if (filterGroupe && c.groupes.indexOf(filterGroupe) === -1)  return false;
    return true;
  });

  cours.forEach(function(c) {
    if (JOURS.indexOf(c.jour) === -1) return;

    var startSlot = timeToSlot(c.heure_debut);
    var endSlot   = timeToSlot(c.heure_fin);
    if (startSlot < 0 || endSlot > totalSlots || endSlot <= startSlot) return;

    var height = (endSlot - startSlot) * SLOT_PX;

    var sel    = '.cal-cell[data-jour="' + c.jour + '"][data-slot="' + startSlot + '"]';
    var anchor = body.querySelector(sel);
    if (!anchor) return;

    var block = document.createElement('div');
    block.className   = 'cours-block';
    block.style.background = c.couleur || '#3B5BDB';
    block.style.height     = height + 'px';
    block.dataset.id = c.id;

    var tags = c.groupes.map(function(g){
      return '<span class="cb-groupe-tag">' + g + '</span>';
    }).join('');

    block.innerHTML =
      '<div class="cb-type">'   + c.type          + '</div>' +
      '<div class="cb-name">'   + c.enseignement  + '</div>' +
      '<div class="cb-info">&#128100; ' + c.enseignant + '</div>' +
      '<div class="cb-info">&#128205; ' + c.salle      + '</div>' +
      '<div class="cb-groupes">' + tags + '</div>';

    (function(cours_item, blk){
      blk.addEventListener('click', function(e){
        e.stopPropagation();
        showDetail(cours_item, blk);
      });
    })(c, block);

    anchor.style.position = 'relative';
    anchor.style.overflow = 'visible';
    anchor.appendChild(block);
  });
}

/* ================================================
   POPUP DETAIL
   ================================================ */
function showDetail(c, anchor) {
  var popup = document.getElementById('detail-popup');
  var rect  = anchor.getBoundingClientRect();

  popup.querySelector('.detail-popup-type').textContent       = c.type;
  popup.querySelector('.detail-popup-type').style.background  = c.couleur || '#3B5BDB';
  popup.querySelector('.detail-title').textContent            = c.enseignement;
  popup.querySelector('.detail-enseignant').textContent       = c.enseignant;
  popup.querySelector('.detail-salle').textContent            = c.salle;
  popup.querySelector('.detail-horaire').textContent          = c.heure_debut + ' - ' + c.heure_fin;
  popup.querySelector('.detail-groupes').textContent          = c.groupes.join(', ');
  popup.querySelector('.detail-jour').textContent             = c.jour;

  var editBtn = popup.querySelector('#detail-edit');
  var delBtn  = popup.querySelector('#detail-delete');

  if (currentUser && (currentUser.role==='responsable' || currentUser.role==='professeur')) {
    editBtn.style.display = 'inline-flex';
    (function(item){ editBtn.onclick = function(){ hideDetail(); openEditModal(item); }; })(c);
  } else {
    editBtn.style.display = 'none';
  }

  if (currentUser && currentUser.role==='responsable') {
    delBtn.style.display = 'inline-flex';
    (function(id){ delBtn.onclick = function(){ hideDetail(); deleteCours(id); }; })(c.id);
  } else {
    delBtn.style.display = 'none';
  }

  var left = rect.right + 8;
  var top  = rect.top + window.scrollY;
  if (left + 310 > window.innerWidth) left = rect.left - 318;
  popup.style.left = Math.max(8, left) + 'px';
  popup.style.top  = Math.max(8, top)  + 'px';
  popup.classList.add('visible');
}

function hideDetail() {
  document.getElementById('detail-popup').classList.remove('visible');
}

/* ================================================
   MODALES
   ================================================ */
function openAddModal() {
  document.getElementById('modal-title').textContent = 'Ajouter un cours';
  document.getElementById('form-id').value = '';
  document.getElementById('form-type').value = 'Cours';
  document.getElementById('form-enseignement').value = '';
  document.getElementById('form-enseignant').value   = '';
  document.getElementById('form-salle').value        = '';
  document.getElementById('form-jour').value         = 'Lundi';
  document.getElementById('form-debut').value        = '';
  document.getElementById('form-fin').value          = '';
  document.querySelectorAll('[name="groupes"]').forEach(function(cb){ cb.checked = false; });
  resetSwatches(0);
  showModal('cours-modal');
}

function openEditModal(c) {
  document.getElementById('modal-title').textContent     = 'Modifier le cours';
  document.getElementById('form-id').value               = c.id;
  document.getElementById('form-type').value             = c.type;
  document.getElementById('form-enseignement').value     = c.enseignement;
  document.getElementById('form-enseignant').value       = c.enseignant;
  document.getElementById('form-salle').value            = c.salle;
  document.getElementById('form-jour').value             = c.jour;
  document.getElementById('form-debut').value            = c.heure_debut;
  document.getElementById('form-fin').value              = c.heure_fin;
  document.querySelectorAll('[name="groupes"]').forEach(function(cb){
    cb.checked = c.groupes.indexOf(cb.value) !== -1;
  });
  var idx = COLORS.indexOf(c.couleur);
  resetSwatches(idx >= 0 ? idx : 0, c.couleur);
  showModal('cours-modal');
}

function resetSwatches(selectedIdx, customColor) {
  document.querySelectorAll('.color-swatch').forEach(function(s, i){
    s.classList.toggle('selected', i === selectedIdx);
  });
  document.getElementById('form-couleur').value = customColor || COLORS[selectedIdx];
}

function showModal(id)  { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }

/* ================================================
   SAUVEGARDER UN COURS
   ================================================ */
function saveCours() {
  var id           = document.getElementById('form-id').value;
  var type         = document.getElementById('form-type').value;
  var enseignement = document.getElementById('form-enseignement').value.trim();
  var enseignant   = document.getElementById('form-enseignant').value.trim();
  var salle        = document.getElementById('form-salle').value.trim();
  var jour         = document.getElementById('form-jour').value;
  var debut        = document.getElementById('form-debut').value;
  var fin          = document.getElementById('form-fin').value;
  var couleur      = document.getElementById('form-couleur').value || COLORS[0];
  var groupes      = [];
  document.querySelectorAll('[name="groupes"]:checked').forEach(function(c){ groupes.push(c.value); });

  if (!enseignement || !enseignant || !salle || !jour || !debut || !fin) {
    toast('Veuillez remplir tous les champs obligatoires.', 'error'); return;
  }
  if (!groupes.length) {
    toast('Selectionnez au moins un groupe.', 'error'); return;
  }
  if (debut >= fin) {
    toast("L'heure de fin doit etre apres le debut.", 'error'); return;
  }

  var payload = {
    action: id ? 'edit_cours' : 'add_cours',
    type: type, enseignement: enseignement, enseignant: enseignant,
    salle: salle, jour: jour, heure_debut: debut, heure_fin: fin,
    couleur: couleur, groupes: groupes
  };
  if (id) payload.id = id;

  ajax(payload).then(function(res) {
    if (res.success) {
      toast(id ? 'Cours modifie !' : 'Cours ajoute !', 'success');
      closeModal('cours-modal');
      loadSchedule();
    } else {
      toast(res.message || 'Erreur', 'error');
    }
  });
}

function deleteCours(id) {
  if (!confirm('Supprimer ce cours ?')) return;
  ajax({ action:'delete_cours', id:id }).then(function(res) {
    if (res.success) { toast('Cours supprime.', 'success'); loadSchedule(); }
    else toast(res.message || 'Erreur', 'error');
  });
}

/* ================================================
   CHARGEMENT
   ================================================ */
function loadSchedule() {
  ajax({ action:'get_schedule' }).then(function(res) {
    scheduleData = res;
    applyFilters();
  });
}

function applyFilters() {
  if (!scheduleData) return;
  var ft = document.getElementById('filter-type');
  var fg = document.getElementById('filter-groupe');
  renderCalendar(scheduleData, ft ? ft.value : '', fg ? fg.value : '');
}

/* ================================================
   AUTH
   ================================================ */
function doLogin() {
  var username = document.getElementById('login-username').value.trim();
  var password = document.getElementById('login-password').value;
  var err      = document.getElementById('login-error');

  ajax({ action:'login', username:username, password:password }).then(function(res) {
    if (res.success) {
      currentUser = res.user;
      err.style.display = 'none';
      updateUI();
      closeModal('login-modal');
      toast('Bienvenue, ' + res.user.prenom + ' ' + res.user.nom + ' !', 'success');
    } else {
      err.textContent    = res.message;
      err.style.display  = 'block';
    }
  });
}

function doLogout() {
  ajax({ action:'logout' }).then(function() {
    currentUser = null;
    updateUI();
    toast('Deconnexion reussie.', 'info');
  });
}

/* ================================================
   UTILISATEURS
   ================================================ */
function openUsersModal() {
  ajax({ action:'get_users' }).then(function(res) {
    if (!res.success) { toast(res.message, 'error'); return; }
    var tbody = document.getElementById('users-tbody');
    tbody.innerHTML = '';
    res.users.forEach(function(u) {
      var tr = document.createElement('tr');
      tr.innerHTML =
        '<td>' + u.prenom + ' ' + u.nom + '</td><td>' + u.username + '</td><td>' + u.email + '</td>' +
        '<td><select class="filter-select" onchange="updateRole(' + u.id + ',this.value)">' +
          '<option value="responsable"' + (u.role==='responsable'?' selected':'') + '>Responsable</option>' +
          '<option value="professeur"'  + (u.role==='professeur' ?' selected':'') + '>Professeur</option>' +
          '<option value="etudiant"'    + (u.role==='etudiant'   ?' selected':'') + '>Etudiant</option>' +
        '</select></td>';
      tbody.appendChild(tr);
    });
    showModal('users-modal');
  });
}

function updateRole(uid, role) {
  ajax({ action:'update_role', user_id:uid, role:role }).then(function(res) {
    if (res.success) toast('Role mis a jour.', 'success');
    else toast(res.message, 'error');
  });
}

function addUser() {
  var p = {
    action:'add_user',
    username: document.getElementById('new-username').value.trim(),
    password: document.getElementById('new-password').value,
    nom:      document.getElementById('new-nom').value.trim(),
    prenom:   document.getElementById('new-prenom').value.trim(),
    email:    document.getElementById('new-email').value.trim(),
    role:     document.getElementById('new-role').value
  };
  if (!p.username || !p.password || !p.nom || !p.prenom) {
    toast('Remplissez tous les champs.', 'error'); return;
  }
  ajax(p).then(function(res) {
    if (res.success) {
      toast('Utilisateur cree !', 'success');
      ['new-username','new-password','new-nom','new-prenom','new-email'].forEach(function(id){
        document.getElementById(id).value = '';
      });
      openUsersModal();
    } else toast(res.message, 'error');
  });
}

/* ================================================
   UI
   ================================================ */
function updateUI() {
  var addBtn    = document.getElementById('btn-add-cours');
  var usersBtn  = document.getElementById('btn-users');
  var loginBtn  = document.getElementById('btn-login');
  var logoutBtn = document.getElementById('btn-logout');
  var userInfo  = document.getElementById('user-info');

  if (currentUser) {
    loginBtn.style.display   = 'none';
    logoutBtn.style.display  = 'inline-flex';
    userInfo.style.display   = 'flex';
    userInfo.innerHTML =
      '<span>' + currentUser.prenom + ' ' + currentUser.nom + '</span>' +
      '<span class="badge-role ' + currentUser.role + '">' + currentUser.role + '</span>';
    addBtn.style.display   = (currentUser.role !== 'etudiant')   ? 'inline-flex' : 'none';
    usersBtn.style.display = (currentUser.role === 'responsable') ? 'inline-flex' : 'none';
  } else {
    loginBtn.style.display   = 'inline-flex';
    logoutBtn.style.display  = 'none';
    userInfo.style.display   = 'none';
    userInfo.innerHTML       = '';
    addBtn.style.display     = 'none';
    usersBtn.style.display   = 'none';
  }
}

function initColorSwatches() {
  var container = document.getElementById('color-swatches');
  container.innerHTML = '';
  COLORS.forEach(function(c, i) {
    var s = document.createElement('div');
    s.className = 'color-swatch' + (i===0?' selected':'');
    s.style.background = c;
    s.dataset.color = c;
    s.addEventListener('click', function() {
      document.querySelectorAll('.color-swatch').forEach(function(x){ x.classList.remove('selected'); });
      s.classList.add('selected');
      document.getElementById('form-couleur').value = c;
    });
    container.appendChild(s);
  });
  document.getElementById('form-couleur').value = COLORS[0];
}

/* ================================================
   INIT
   ================================================ */
document.addEventListener('DOMContentLoaded', function() {
  currentMonday = getMondayOf(new Date());
  updateWeekLabel();
  initColorSwatches();
  updateUI();
  loadSchedule();

  document.addEventListener('click', hideDetail);

  var ft = document.getElementById('filter-type');
  var fg = document.getElementById('filter-groupe');
  if (ft) ft.addEventListener('change', applyFilters);
  if (fg) fg.addEventListener('change', applyFilters);

  document.querySelectorAll('.modal-overlay').forEach(function(o) {
    o.addEventListener('click', function(e) { if (e.target===o) o.classList.remove('active'); });
  });

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-overlay.active').forEach(function(o){ o.classList.remove('active'); });
      hideDetail();
    }
  });

  // Enter dans le champ mot de passe
  var loginPwd = document.getElementById('login-password');
  if (loginPwd) loginPwd.addEventListener('keydown', function(e){ if(e.key==='Enter') doLogin(); });
});

// Sync scroll horizontal header <-> body (ajout post-init)
document.addEventListener('DOMContentLoaded', function() {
  var bodyOuter = document.querySelector('.cal-body-outer');
  var headOuter = document.querySelector('.cal-head-outer');
  if (bodyOuter && headOuter) {
    bodyOuter.addEventListener('scroll', function() {
      headOuter.scrollLeft = bodyOuter.scrollLeft;
    });
  }
});
