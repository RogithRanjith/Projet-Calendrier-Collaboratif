# 📅 Calendrier Collaboratif

Application web de calendrier de cours collaboratif pour universités/écoles.

## Stack technique
- **HTML5** + **CSS3** (grille CSS, variables CSS, responsive)
- **PHP 8.0+** (backend, sessions, lecture/écriture JSON)
- **AJAX** (Fetch API, sans rechargement de page)
- **JSON** (stockage léger des données)

## Structure des fichiers

```
calendrier/
├── index.php              ← Page principale (calendrier + toutes les modales)
├── api.php                ← Endpoints AJAX (CRUD cours + gestion utilisateurs)
├── check.php               ← Page de diagnostic (à supprimer après installation)
├── .htaccess               ← Configuration Apache (encodage, index)
├── .gitignore               ← Exclut users.json et check.php du dépôt Git
├── includes/
│   └── auth.php            ← Sessions PHP & authentification
├── css/
│   └── style.css           ← Styles complets
├── js/
│   └── app.js              ← Logique AJAX, rendu du calendrier, navigation semaine
└── data/
    ├── schedule.json       ← Cours planifiés
    ├── users.json          ← Utilisateurs et rôles (NON versionné — contient des mots de passe)
    └── users.example.json  ← Modèle à copier en users.json (versionné, mots de passe fictifs)
```

> ⚠️ **`data/users.json` n'est volontairement pas envoyé sur Git** (voir `.gitignore`)
> car il contient des mots de passe en clair. Utilisez `users.example.json` comme modèle.

## Installation avec WampServer 3.3.0 (Windows)

### Prérequis
- WampServer 3.3.0 64bit
- PHP 7.1 minimum (PHP 8.0+ recommandé)
- Apache 2.4+

### Étapes

1. Copiez le dossier dans (ou clonez le dépôt Git directement à cet endroit) :
```
C:\wamp64\www\calendrier\
```

2. **Si vous clonez ce dépôt depuis GitHub**, le fichier `data/users.json` n'existe pas
   (il est volontairement exclu du dépôt car il contient des mots de passe).
   Dupliquez le fichier d'exemple fourni et renommez la copie :
```
data/users.example.json  →  data/users.json
```
   Vous pouvez ensuite modifier les mots de passe dans `data/users.json` selon vos besoins.

3. Démarrez WampServer — l'icône dans la barre des tâches doit être **verte**.

4. Vérifiez la version PHP : clic gauche sur l'icône WampServer → **PHP → Version** → choisissez **8.0** ou supérieur.

5. Ouvrez la page de diagnostic pour vérifier que tout fonctionne :
```
http://localhost/calendrier/check.php
```

6. Si tout est vert, ouvrez le calendrier (en adaptant le port si nécessaire) :
```
http://localhost/calendrier/index.php
http://localhost:8888/calendrier/index.php
```

7. Supprimez `check.php` une fois l'installation validée.

### Permissions (si les fichiers JSON ne sont pas modifiables)
Clic droit sur `data/schedule.json` et `data/users.json` → Propriétés → décocher **Lecture seule**.

### Problème `.htaccess` → Internal Server Error
Si vous obtenez une erreur 500, remplacez le contenu du `.htaccess` par :
```
AddDefaultCharset UTF-8
DirectoryIndex index.php
Options -Indexes
```

## Comptes de démonstration

| Identifiant  | Mot de passe | Rôle         | Droits                                                      |
|-------------|-------------|-------------|--------------------------------------------------------------|
| `admin`     | `admin123`  | Responsable | Tout : ajouter, modifier, supprimer des cours, gérer les utilisateurs |
| `prof1`     | `prof123`   | Professeur  | Ajouter et modifier des cours                               |
| `prof2`     | `prof123`   | Professeur  | Ajouter et modifier des cours                               |
| `etudiant1` | `etu123`    | Étudiant    | Consultation uniquement                                     |

## Fonctionnalités

### Calendrier
- Grille 5 jours × 40 créneaux de 15 min (8h–18h)
- En-tête des jours fixe avec la date de chaque jour affiché
- Navigation entre semaines : semaine précédente / suivante / aujourd'hui
- Blocs visuels colorés affichant le type, le nom du cours, l'enseignant, la salle et les groupes
- Popup de détail au clic sur un bloc
- Filtrage par type (Cours / TD / TP) et par groupe (G1 / G2 / G3)

### Gestion des cours
- Ajout avec vérification de conflit de salle sur le même créneau
- Modification d'un cours existant
- Suppression (responsable uniquement)
- Choix de couleur parmi 8 options pour chaque bloc

### Authentification & rôles
- Connexion par identifiant / mot de passe (session PHP)
- 3 niveaux de droits : **Responsable** > **Professeur** > **Étudiant**
- Gestion des utilisateurs et modification des rôles (responsable uniquement)
- Ajout de nouveaux utilisateurs

## Architecture technique

### Calendrier — structure HTML
Le calendrier est composé de **deux blocs séparés** pour résoudre la contrainte CSS
qui empêche `position: sticky` de fonctionner à l'intérieur d'un `overflow-x: auto` :

```
.cal-head-outer   → sticky, suit le scroll vertical   (en-tête des jours)
.cal-body-outer   → overflow-x: auto                  (corps de la grille)
```

Le scroll horizontal est synchronisé entre les deux via JavaScript.

### Compatibilité PHP
Le code utilise uniquement de la syntaxe compatible **PHP 7.1+** :
- Pas d'arrow functions (`fn() =>`) — utilisation de `function() use ()`
- Chemins absolus avec `__DIR__` pour tous les `require_once`

## API (api.php)

| Action         | Rôle requis  | Description                          |
|---------------|-------------|--------------------------------------|
| `get_schedule` | Aucun       | Récupère le planning JSON            |
| `add_cours`    | Professeur+ | Ajoute un cours (vérif. anti-conflit)|
| `edit_cours`   | Professeur+ | Modifie un cours existant            |
| `delete_cours` | Responsable | Supprime un cours                    |
| `login`        | Aucun       | Authentifie un utilisateur           |
| `logout`       | Aucun       | Déconnecte l'utilisateur             |
| `get_users`    | Responsable | Liste tous les utilisateurs          |
| `update_role`  | Responsable | Modifie le rôle d'un utilisateur     |
| `add_user`     | Responsable | Crée un nouvel utilisateur           |

## Format des données

### data/schedule.json
```json
{
  "semaine": "2025-W01",
  "cours": [
    {
      "id": 1,
      "type": "Cours",
      "enseignement": "Mathématiques Appliquées",
      "enseignant": "Martin Jean",
      "salle": "Amphi A",
      "jour": "Lundi",
      "heure_debut": "08:00",
      "heure_fin": "10:00",
      "groupes": ["G1", "G2", "G3"],
      "couleur": "#3B5BDB"
    }
  ]
}
```

### data/users.json
```json
{
  "users": [
    {
      "id": 1,
      "username": "admin",
      "password": "admin123",
      "nom": "Dupont",
      "prenom": "Marie",
      "role": "responsable",
      "email": "admin@universite.fr"
    }
  ]
}
```

## Pistes d'évolution
- Base de données MySQL (PDO) à la place des fichiers JSON
- Hachage bcrypt des mots de passe (`password_hash`)
- Navigation multi-semaines avec persistance des cours par semaine
- Export PDF ou iCal du planning
- Notifications par email
- Vue filtrée par enseignant ou par salle
- Gestion de plusieurs promotions / années
