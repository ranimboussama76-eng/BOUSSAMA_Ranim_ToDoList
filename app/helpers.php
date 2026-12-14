<?php
/**
 * Fonctions utilitaires communes (échappement, CSRF, messages flash).
 */

declare(strict_types=1);

/**
 * Échappe une valeur pour un affichage HTML sûr (protection XSS).
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Chemin de base de l'application (ex : "/todolist/"), calculé à partir
 * du script exécuté. Permet aux liens et aux fichiers CSS/JS de fonctionner
 * aussi avec les URL propres (/task/add) de l'.htaccess.
 */
function base_path(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));

    return rtrim($dir, '/') . '/';
}

/**
 * Construit une URL vers le front controller.
 *
 * @param array<string, scalar> $params paramètres supplémentaires de la query string
 */
function url(string $action = 'index', array $params = []): string
{
    $query = $action === 'index' ? $params : ['action' => $action] + $params;

    return base_path() . 'index.php' . ($query ? '?' . http_build_query($query) : '');
}

/**
 * URL d'un fichier statique du dossier public/.
 */
function asset(string $path): string
{
    return base_path() . 'public/' . ltrim($path, '/');
}

/**
 * Retourne le jeton CSRF de la session (créé au besoin).
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Vérifie le jeton CSRF envoyé avec une requête POST.
 */
function csrf_is_valid(?string $token): bool
{
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Enregistre un message flash (affiché une seule fois, à la requête suivante).
 *
 * @param string $type 'success' | 'error'
 */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Récupère puis efface les messages flash.
 *
 * @return array<int, array{type:string, message:string}>
 */
function get_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $messages;
}
