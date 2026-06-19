<?php
require_once __DIR__ . '/includes/auth.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$scheduleFile = __DIR__ . '/data/schedule.json';
$usersFile    = __DIR__ . '/data/users.json';

function readSchedule($file) {
    return json_decode(file_get_contents($file), true);
}

function writeSchedule($file, $data) {
    return file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

switch ($action) {

    // ---------- LIRE LE PLANNING ----------
    case 'get_schedule':
        echo json_encode(readSchedule($scheduleFile));
        break;

    // ---------- AJOUTER UN COURS ----------
    case 'add_cours':
        if (!isLoggedIn() || !hasRole('professeur')) {
            echo json_encode(['success' => false, 'message' => 'Non autorisé']);
            exit;
        }
        $data = readSchedule($scheduleFile);
        $ids  = array_column($data['cours'], 'id');
        $newId = $ids ? max($ids) + 1 : 1;

        $groupes = isset($_POST['groupes']) ? (array)$_POST['groupes'] : [];

        $nouveau = [
            'id'          => $newId,
            'type'        => htmlspecialchars($_POST['type']        ?? ''),
            'enseignement'=> htmlspecialchars($_POST['enseignement'] ?? ''),
            'enseignant'  => htmlspecialchars($_POST['enseignant']   ?? ''),
            'salle'       => htmlspecialchars($_POST['salle']        ?? ''),
            'jour'        => htmlspecialchars($_POST['jour']         ?? ''),
            'heure_debut' => htmlspecialchars($_POST['heure_debut']  ?? ''),
            'heure_fin'   => htmlspecialchars($_POST['heure_fin']    ?? ''),
            'groupes'     => array_map('htmlspecialchars', $groupes),
            'couleur'     => htmlspecialchars($_POST['couleur']      ?? '#4A90D9'),
        ];

        // Vérification des chevauchements
        foreach ($data['cours'] as $c) {
            if ($c['jour'] === $nouveau['jour'] && $c['salle'] === $nouveau['salle']) {
                $deb1 = strtotime($nouveau['heure_debut']);
                $fin1 = strtotime($nouveau['heure_fin']);
                $deb2 = strtotime($c['heure_debut']);
                $fin2 = strtotime($c['heure_fin']);
                if ($deb1 < $fin2 && $fin1 > $deb2) {
                    echo json_encode(['success' => false, 'message' => "Conflit de salle : {$c['salle']} est déjà occupée ce créneau."]);
                    exit;
                }
            }
        }

        $data['cours'][] = $nouveau;
        writeSchedule($scheduleFile, $data);
        echo json_encode(['success' => true, 'cours' => $nouveau]);
        break;

    // ---------- MODIFIER UN COURS ----------
    case 'edit_cours':
        if (!isLoggedIn() || !hasRole('professeur')) {
            echo json_encode(['success' => false, 'message' => 'Non autorisé']);
            exit;
        }
        $data = readSchedule($scheduleFile);
        $id   = (int)($_POST['id'] ?? 0);
        $groupes = isset($_POST['groupes']) ? (array)$_POST['groupes'] : [];

        foreach ($data['cours'] as &$c) {
            if ($c['id'] === $id) {
                $c['type']         = htmlspecialchars($_POST['type']         ?? $c['type']);
                $c['enseignement'] = htmlspecialchars($_POST['enseignement'] ?? $c['enseignement']);
                $c['enseignant']   = htmlspecialchars($_POST['enseignant']   ?? $c['enseignant']);
                $c['salle']        = htmlspecialchars($_POST['salle']        ?? $c['salle']);
                $c['jour']         = htmlspecialchars($_POST['jour']         ?? $c['jour']);
                $c['heure_debut']  = htmlspecialchars($_POST['heure_debut']  ?? $c['heure_debut']);
                $c['heure_fin']    = htmlspecialchars($_POST['heure_fin']    ?? $c['heure_fin']);
                $c['groupes']      = array_map('htmlspecialchars', $groupes) ?: $c['groupes'];
                $c['couleur']      = htmlspecialchars($_POST['couleur']      ?? $c['couleur']);
                writeSchedule($scheduleFile, $data);
                echo json_encode(['success' => true, 'cours' => $c]);
                exit;
            }
        }
        echo json_encode(['success' => false, 'message' => 'Cours introuvable']);
        break;

    // ---------- SUPPRIMER UN COURS ----------
    case 'delete_cours':
        if (!isLoggedIn() || !hasRole('responsable')) {
            echo json_encode(['success' => false, 'message' => 'Non autorisé — réservé au responsable']);
            exit;
        }
        $data = readSchedule($scheduleFile);
        $id   = (int)($_POST['id'] ?? 0);
        $data['cours'] = array_values(array_filter($data['cours'], function($c) use ($id) { return $c['id'] !== $id; }));
        writeSchedule($scheduleFile, $data);
        echo json_encode(['success' => true]);
        break;

    // ---------- CONNEXION ----------
    case 'login':
        $user = login($_POST['username'] ?? '', $_POST['password'] ?? '');
        if ($user) {
            unset($user['password']);
            echo json_encode(['success' => true, 'user' => $user]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Identifiants incorrects']);
        }
        break;

    // ---------- DÉCONNEXION ----------
    case 'logout':
        logout();
        echo json_encode(['success' => true]);
        break;

    // ---------- LISTE DES UTILISATEURS (responsable) ----------
    case 'get_users':
        if (!isLoggedIn() || !hasRole('responsable')) {
            echo json_encode(['success' => false, 'message' => 'Non autorisé']);
            exit;
        }
        $data = json_decode(file_get_contents($usersFile), true);
        $users = array_map(function($u) {
            unset($u['password']);
            return $u;
        }, $data['users']);
        echo json_encode(['success' => true, 'users' => $users]);
        break;

    // ---------- MODIFIER LE RÔLE (responsable) ----------
    case 'update_role':
        if (!isLoggedIn() || !hasRole('responsable')) {
            echo json_encode(['success' => false, 'message' => 'Non autorisé']);
            exit;
        }
        $data  = json_decode(file_get_contents($usersFile), true);
        $id    = (int)($_POST['user_id'] ?? 0);
        $role  = htmlspecialchars($_POST['role'] ?? '');
        $roles = ['responsable', 'professeur', 'etudiant'];
        if (!in_array($role, $roles)) {
            echo json_encode(['success' => false, 'message' => 'Rôle invalide']);
            exit;
        }
        foreach ($data['users'] as &$u) {
            if ($u['id'] === $id) {
                $u['role'] = $role;
                file_put_contents($usersFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                echo json_encode(['success' => true]);
                exit;
            }
        }
        echo json_encode(['success' => false, 'message' => 'Utilisateur introuvable']);
        break;

    // ---------- AJOUTER UN UTILISATEUR (responsable) ----------
    case 'add_user':
        if (!isLoggedIn() || !hasRole('responsable')) {
            echo json_encode(['success' => false, 'message' => 'Non autorisé']);
            exit;
        }
        $data = json_decode(file_get_contents($usersFile), true);
        $ids  = array_column($data['users'], 'id');
        $newId = $ids ? max($ids) + 1 : 1;
        $newUser = [
            'id'       => $newId,
            'username' => htmlspecialchars($_POST['username'] ?? ''),
            'password' => htmlspecialchars($_POST['password'] ?? ''),
            'nom'      => htmlspecialchars($_POST['nom']      ?? ''),
            'prenom'   => htmlspecialchars($_POST['prenom']   ?? ''),
            'role'     => htmlspecialchars($_POST['role']     ?? 'etudiant'),
            'email'    => htmlspecialchars($_POST['email']    ?? ''),
        ];
        // Vérif username unique
        foreach ($data['users'] as $u) {
            if ($u['username'] === $newUser['username']) {
                echo json_encode(['success' => false, 'message' => "Nom d'utilisateur déjà utilisé"]);
                exit;
            }
        }
        $data['users'][] = $newUser;
        file_put_contents($usersFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        unset($newUser['password']);
        echo json_encode(['success' => true, 'user' => $newUser]);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Action inconnue']);
}
?>
