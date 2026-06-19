<?php require_once __DIR__ . '/includes/auth.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Calendrier Collaboratif</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- TOPBAR -->
<header class="topbar">
  <div class="topbar-logo">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
      <rect x="3" y="4" width="18" height="18" rx="2"/>
      <line x1="3" y1="9" x2="21" y2="9"/>
      <line x1="9" y1="4" x2="9" y2="9"/>
      <line x1="15" y1="4" x2="15" y2="9"/>
    </svg>
    Calendrier Collaboratif
  </div>
  <div class="topbar-spacer"></div>
  <div id="user-info" class="topbar-user" style="display:none"></div>
  <button id="btn-users"     class="btn btn-outline btn-sm" onclick="openUsersModal()" style="display:none">&#128101; Utilisateurs</button>
  <button id="btn-add-cours" class="btn btn-primary btn-sm" onclick="openAddModal()"   style="display:none">+ Ajouter un cours</button>
  <button id="btn-login"     class="btn btn-outline btn-sm" onclick="showModal('login-modal')">&#128273; Se connecter</button>
  <button id="btn-logout"    class="btn btn-outline btn-sm" onclick="doLogout()"        style="display:none">&#8617; Deconnexion</button>
</header>

<!-- TOOLBAR + NAVIGATION SEMAINE -->
<div class="toolbar">
  <div class="week-nav">
    <button class="btn btn-outline btn-sm" onclick="changeWeek(-1)">&#8592; Semaine prec.</button>
    <span class="toolbar-title" id="week-label">Chargement...</span>
    <button class="btn btn-outline btn-sm" onclick="changeWeek(1)">Semaine suiv. &#8594;</button>
    <button class="btn btn-outline btn-sm" onclick="goToToday()">Aujourd'hui</button>
  </div>
  <div class="filter-group">
    <label>Filtrer :</label>
    <select id="filter-type" class="filter-select">
      <option value="">Tous les types</option>
      <option value="Cours">Cours</option>
      <option value="TD">TD</option>
      <option value="TP">TP</option>
    </select>
    <select id="filter-groupe" class="filter-select">
      <option value="">Tous les groupes</option>
      <option value="G1">Groupe 1</option>
      <option value="G2">Groupe 2</option>
      <option value="G3">Groupe 3</option>
    </select>
  </div>
</div>

<!-- LEGENDE -->
<div class="legend">
  <div class="legend-item"><div class="legend-dot" style="background:#3B5BDB"></div><span>Cours magistral</span></div>
  <div class="legend-item"><div class="legend-dot" style="background:#E67700"></div><span>TD</span></div>
  <div class="legend-item"><div class="legend-dot" style="background:#2F9E44"></div><span>TP</span></div>
</div>

<!-- CALENDRIER : structure en 2 parties séparées -->
<div class="calendar-wrapper">

  <!-- PARTIE 1 : En-tête des jours (jamais scrollé horizontalement) -->
  <div class="cal-head-outer">
    <div class="cal-head-row" id="cal-head-row"></div>
  </div>

  <!-- PARTIE 2 : Corps scrollable verticalement -->
  <div class="cal-body-outer">
    <div class="cal-body" id="cal-body"></div>
  </div>

</div>

<!-- POPUP DETAIL -->
<div class="detail-popup" id="detail-popup">
  <span class="detail-popup-type"></span>
  <h3 class="detail-title"></h3>
  <div class="detail-row"><span>&#128197;</span><span class="detail-jour"></span></div>
  <div class="detail-row"><span>&#128336;</span><span class="detail-horaire"></span></div>
  <div class="detail-row"><span>&#128100;</span><span class="detail-enseignant"></span></div>
  <div class="detail-row"><span>&#128205;</span><span class="detail-salle"></span></div>
  <div class="detail-row"><span>&#128101;</span><span class="detail-groupes"></span></div>
  <div class="detail-actions">
    <button id="detail-edit"   class="btn btn-outline btn-sm">&#9999; Modifier</button>
    <button id="detail-delete" class="btn btn-danger  btn-sm">&#128465; Supprimer</button>
  </div>
</div>

<!-- MODAL CONNEXION -->
<div class="modal-overlay" id="login-modal">
  <div class="modal">
    <div class="modal-header">
      <h2>&#128273; Connexion</h2>
      <button class="modal-close" onclick="closeModal('login-modal')">&times;</button>
    </div>
    <div class="modal-body">
      <div id="login-error" class="login-error"></div>
      <div class="form-group">
        <label>Nom d'utilisateur</label>
        <input type="text" id="login-username" placeholder="ex : admin" autocomplete="username">
      </div>
      <div class="form-group">
        <label>Mot de passe</label>
        <input type="password" id="login-password" placeholder="..." autocomplete="current-password">
      </div>
      <p style="font-size:.75rem;color:#999;margin-top:.5rem">
        Comptes demo : <strong>admin / admin123</strong> &nbsp;&middot;&nbsp;
        <strong>prof1 / prof123</strong> &nbsp;&middot;&nbsp;
        <strong>etudiant1 / etu123</strong>
      </p>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal('login-modal')">Annuler</button>
      <button class="btn btn-primary" onclick="doLogin()">Se connecter</button>
    </div>
  </div>
</div>

<!-- MODAL COURS -->
<div class="modal-overlay" id="cours-modal">
  <div class="modal">
    <div class="modal-header">
      <h2 id="modal-title">Ajouter un cours</h2>
      <button class="modal-close" onclick="closeModal('cours-modal')">&times;</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="form-id">
      <div class="form-row">
        <div class="form-group">
          <label>Type *</label>
          <select id="form-type">
            <option value="Cours">Cours magistral</option>
            <option value="TD">TD</option>
            <option value="TP">TP</option>
          </select>
        </div>
        <div class="form-group">
          <label>Jour *</label>
          <select id="form-jour">
            <option>Lundi</option><option>Mardi</option><option>Mercredi</option>
            <option>Jeudi</option><option>Vendredi</option>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label>Nom de l'enseignement *</label>
        <input type="text" id="form-enseignement" placeholder="ex : Mathematiques Appliquees">
      </div>
      <div class="form-group">
        <label>Enseignant *</label>
        <input type="text" id="form-enseignant" placeholder="ex : Martin Jean">
      </div>
      <div class="form-group">
        <label>Salle *</label>
        <input type="text" id="form-salle" placeholder="ex : Amphi A, Salle 101">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Heure de debut *</label>
          <input type="time" id="form-debut" min="08:00" max="18:00" step="900">
        </div>
        <div class="form-group">
          <label>Heure de fin *</label>
          <input type="time" id="form-fin" min="08:00" max="18:00" step="900">
        </div>
      </div>
      <div class="form-group">
        <label>Groupes *</label>
        <div class="groupes-check">
          <label><input type="checkbox" name="groupes" value="G1"> Groupe 1</label>
          <label><input type="checkbox" name="groupes" value="G2"> Groupe 2</label>
          <label><input type="checkbox" name="groupes" value="G3"> Groupe 3</label>
        </div>
      </div>
      <div class="form-group">
        <label>Couleur</label>
        <div id="color-swatches" class="color-options"></div>
        <input type="hidden" id="form-couleur">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal('cours-modal')">Annuler</button>
      <button class="btn btn-primary" onclick="saveCours()">&#128190; Enregistrer</button>
    </div>
  </div>
</div>

<!-- MODAL UTILISATEURS -->
<div class="modal-overlay" id="users-modal">
  <div class="modal" style="width:620px">
    <div class="modal-header">
      <h2>&#128101; Gestion des utilisateurs</h2>
      <button class="modal-close" onclick="closeModal('users-modal')">&times;</button>
    </div>
    <div class="modal-body">
      <table class="users-table">
        <thead><tr><th>Nom</th><th>Identifiant</th><th>Email</th><th>Role</th></tr></thead>
        <tbody id="users-tbody"></tbody>
      </table>
      <hr style="margin:1.2rem 0;border-color:var(--border)">
      <h3 style="font-size:.88rem;font-weight:700;margin-bottom:.75rem">+ Ajouter un utilisateur</h3>
      <div class="form-row">
        <div class="form-group"><label>Prenom *</label><input type="text" id="new-prenom"></div>
        <div class="form-group"><label>Nom *</label><input type="text" id="new-nom"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Identifiant *</label><input type="text" id="new-username"></div>
        <div class="form-group"><label>Mot de passe *</label><input type="password" id="new-password"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label>Email</label><input type="email" id="new-email"></div>
        <div class="form-group">
          <label>Role</label>
          <select id="new-role">
            <option value="etudiant">Etudiant</option>
            <option value="professeur">Professeur</option>
            <option value="responsable">Responsable</option>
          </select>
        </div>
      </div>
      <button class="btn btn-primary btn-sm" onclick="addUser()">Creer l'utilisateur</button>
    </div>
    <div class="modal-footer">
      <button class="btn btn-outline" onclick="closeModal('users-modal')">Fermer</button>
    </div>
  </div>
</div>

<div id="toast-container" class="toast-container"></div>
<script src="js/app.js"></script>
</body>
</html>
