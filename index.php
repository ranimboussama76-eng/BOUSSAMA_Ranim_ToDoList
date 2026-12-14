<?php
/**
 * Front controller de l'application ToDo_List.
 *
 * Toutes les requêtes passent par ce fichier, qui :
 *   1. charge les fichiers nécessaires ;
 *   2. lit le paramètre `action` ;
 *   3. vérifie l'action dans une liste blanche (et la méthode HTTP) ;
 *   4. appelle la méthode correspondante du TaskController.
 */

declare(strict_types=1);

// --- Session (messages flash + jeton CSRF) -------------------------------
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

// --- Chargement des fichiers -----------------------------------------------
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/app/helpers.php';
require_once __DIR__ . '/app/models/Task.php';
require_once __DIR__ . '/app/controllers/TaskController.php';

// --- En-têtes de sécurité de base ------------------------------------------
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

// --- Table de routage (liste blanche) -------------------------------------
// action => [méthode HTTP attendue, méthode du contrôleur]
const ROUTES = [
    'index'  => ['GET',  'index'],
    'add'    => ['POST', 'add'],
    'edit'   => ['GET',  'edit'],
    'update' => ['POST', 'update'],
    'toggle' => ['POST', 'toggle'],
    'delete' => ['POST', 'delete'],
];

$action = $_GET['action'] ?? 'index';
$action = is_string($action) ? $action : '';

try {
    $controller = new TaskController(new Task(Database::getConnection()));
} catch (RuntimeException $e) {
    // Base de données indisponible : page d'erreur propre (sans détail technique).
    http_response_code(500);
    $pageTitle = 'Erreur serveur';
    $flashes   = [];
    $message   = $e->getMessage() . ' Vérifiez la configuration dans config/database.php.';
    ob_start();
    require __DIR__ . '/app/views/404.php';
    $content = (string) ob_get_clean();
    require __DIR__ . '/app/views/layout.php';
    exit;
}

// Action inconnue => 404 propre
if (!array_key_exists($action, ROUTES)) {
    $controller->notFound();
}

[$httpMethod, $controllerMethod] = ROUTES[$action];

// Mauvaise méthode HTTP (ex : suppression via un lien GET) => 405
if ($_SERVER['REQUEST_METHOD'] !== $httpMethod) {
    $controller->methodNotAllowed($httpMethod);
}

// Appel contrôlé : seules les méthodes de la liste blanche sont appelées.
$controller->$controllerMethod();
