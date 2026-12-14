<?php
/**
 * Contrôleur TaskController.
 *
 * Rôle : traiter la requête HTTP, valider les entrées, appeler le modèle,
 * puis afficher une vue (GET) ou rediriger (POST, pattern Post-Redirect-Get).
 *
 * Les actions POST acceptent aussi les requêtes AJAX (fetch) : dans ce cas,
 * une réponse JSON est renvoyée au lieu d'une redirection.
 */

declare(strict_types=1);

class TaskController
{
    /** Longueur maximale d'un titre (colonne VARCHAR(255)) */
    private const TITLE_MAX_LENGTH = 255;

    private Task $taskModel;

    public function __construct(Task $taskModel)
    {
        $this->taskModel = $taskModel;
    }

    /* ==========================================================
     *  Actions (voir le tableau de routage dans index.php)
     * ========================================================== */

    /**
     * GET index.php?action=index : affiche la liste des tâches.
     */
    public function index(): void
    {
        $this->renderList();
    }

    /**
     * POST index.php?action=add : ajoute une tâche.
     */
    public function add(): void
    {
        $this->requireValidCsrf();

        $filter = $this->readFilter($_POST['filter'] ?? null);
        $title  = $this->normalizeTitle($_POST['title'] ?? '');
        $error  = $this->validateTitle($title);

        if ($error !== null) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $error], 422);
            }
            flash('error', $error);
            $_SESSION['old_title'] = $title; // on réaffiche la saisie
            $this->redirect(url('index', $this->filterParams($filter)));
        }

        $id = $this->taskModel->add($title);

        if ($this->isAjax()) {
            $task = $this->taskModel->getById($id);
            $this->json([
                'success' => true,
                'message' => 'Tâche ajoutée.',
                'html'    => $this->renderPartial('task_item', ['task' => $task, 'filter' => $filter]),
                'counts'  => $this->taskModel->countByStatus(),
            ]);
        }

        flash('success', 'Tâche ajoutée.');
        $this->redirect(url('index', $this->filterParams($filter)));
    }

    /**
     * GET index.php?action=edit&id=3 : affiche le formulaire de modification.
     */
    public function edit(): void
    {
        $id   = $this->readId($_GET['id'] ?? null);
        $task = $id !== null ? $this->taskModel->getById($id) : null;

        if ($task === null) {
            $this->notFound('Cette tâche n\'existe pas.');
        }

        $this->renderList($task);
    }

    /**
     * POST index.php?action=update : enregistre le nouveau titre.
     */
    public function update(): void
    {
        $this->requireValidCsrf();

        $filter = $this->readFilter($_POST['filter'] ?? null);
        $id     = $this->readId($_POST['id'] ?? null);
        $title  = $this->normalizeTitle($_POST['title'] ?? '');

        if ($id === null || $this->taskModel->getById($id) === null) {
            flash('error', 'Cette tâche n\'existe pas.');
            $this->redirect(url('index', $this->filterParams($filter)));
        }

        $error = $this->validateTitle($title);
        if ($error !== null) {
            flash('error', $error);
            $_SESSION['old_title'] = $title;
            $this->redirect(url('edit', ['id' => $id] + $this->filterParams($filter)));
        }

        $this->taskModel->update($id, $title);
        flash('success', 'Tâche modifiée.');
        $this->redirect(url('index', $this->filterParams($filter)));
    }

    /**
     * POST index.php?action=toggle : marque une tâche terminée / non terminée.
     */
    public function toggle(): void
    {
        $this->requireValidCsrf();

        $filter = $this->readFilter($_POST['filter'] ?? null);
        $id     = $this->readId($_POST['id'] ?? null);
        $ok     = $id !== null && $this->taskModel->toggleDone($id);

        if ($this->isAjax()) {
            if (!$ok) {
                $this->json(['success' => false, 'error' => 'Cette tâche n\'existe pas.'], 404);
            }
            $task = $this->taskModel->getById($id);
            $this->json([
                'success' => true,
                'done'    => (bool) $task['done'],
                'message' => $task['done'] ? 'Tâche terminée.' : 'Tâche remise en cours.',
                'counts'  => $this->taskModel->countByStatus(),
            ]);
        }

        $ok ? flash('success', 'État de la tâche mis à jour.')
            : flash('error', 'Cette tâche n\'existe pas.');
        $this->redirect(url('index', $this->filterParams($filter)));
    }

    /**
     * POST index.php?action=delete : supprime une tâche.
     */
    public function delete(): void
    {
        $this->requireValidCsrf();

        $filter = $this->readFilter($_POST['filter'] ?? null);
        $id     = $this->readId($_POST['id'] ?? null);
        $ok     = $id !== null && $this->taskModel->delete($id);

        if ($this->isAjax()) {
            if (!$ok) {
                $this->json(['success' => false, 'error' => 'Cette tâche n\'existe pas.'], 404);
            }
            $this->json([
                'success' => true,
                'message' => 'Tâche supprimée.',
                'counts'  => $this->taskModel->countByStatus(),
            ]);
        }

        $ok ? flash('success', 'Tâche supprimée.')
            : flash('error', 'Cette tâche n\'existe pas.');
        $this->redirect(url('index', $this->filterParams($filter)));
    }

    /**
     * Page 404 propre (action inconnue, tâche introuvable...).
     */
    public function notFound(string $message = 'La page demandée n\'existe pas.'): never
    {
        http_response_code(404);
        $this->render('404', ['pageTitle' => 'Page introuvable', 'message' => $message]);
        exit;
    }

    /**
     * Réponse 405 quand la méthode HTTP ne correspond pas à l'action.
     */
    public function methodNotAllowed(string $allowed): never
    {
        http_response_code(405);
        header('Allow: ' . $allowed);
        $this->render('404', [
            'pageTitle' => 'Méthode non autorisée',
            'message'   => 'Cette action doit être appelée avec la méthode ' . $allowed . '.',
        ]);
        exit;
    }

    /* ==========================================================
     *  Méthodes privées : validation
     * ========================================================== */

    /**
     * Nettoie le titre saisi (trim + espaces multiples).
     * Retourne null si la saisie n'est pas une chaîne UTF-8 valide.
     */
    private function normalizeTitle(mixed $raw): ?string
    {
        if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8')) {
            return null;
        }

        return trim((string) preg_replace('/\s+/u', ' ', $raw));
    }

    /** Valide le titre. Retourne un message d'erreur ou null si valide. */
    private function validateTitle(?string $title): ?string
    {
        if ($title === null) {
            return 'Le titre contient des caractères invalides.';
        }
        if ($title === '') {
            return 'Le titre de la tâche ne peut pas être vide.';
        }
        if (mb_strlen($title, 'UTF-8') > self::TITLE_MAX_LENGTH) {
            return 'Le titre ne doit pas dépasser ' . self::TITLE_MAX_LENGTH . ' caractères.';
        }

        return null;
    }

    /** Valide un identifiant (entier strictement positif). */
    private function readId(mixed $raw): ?int
    {
        $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $id === false ? null : $id;
    }

    /** Valide le filtre de liste (liste blanche). */
    private function readFilter(mixed $raw): string
    {
        return is_string($raw) && in_array($raw, Task::FILTERS, true) ? $raw : 'all';
    }

    /** Paramètres d'URL pour conserver le filtre actif. */
    private function filterParams(string $filter): array
    {
        return $filter === 'all' ? [] : ['filter' => $filter];
    }

    /** Refuse la requête si le jeton CSRF est absent ou invalide. */
    private function requireValidCsrf(): void
    {
        if (csrf_is_valid($_POST['csrf_token'] ?? null)) {
            return;
        }

        if ($this->isAjax()) {
            $this->json(['success' => false, 'error' => 'Jeton de sécurité invalide. Rechargez la page.'], 403);
        }

        http_response_code(403);
        flash('error', 'Jeton de sécurité invalide. Veuillez réessayer.');
        $this->redirect(url());
    }

    /* ==========================================================
     *  Méthodes privées : réponses
     * ========================================================== */

    /** Affiche la liste (avec, éventuellement, une tâche en cours d'édition). */
    private function renderList(?array $editingTask = null): void
    {
        $filter = $this->readFilter($_GET['filter'] ?? null);

        $oldTitle = $_SESSION['old_title'] ?? null;
        unset($_SESSION['old_title']);

        $this->render('task_list', [
            'pageTitle'   => $editingTask ? 'Modifier une tâche' : 'Mes tâches',
            'tasks'       => $this->taskModel->getAll($filter),
            'counts'      => $this->taskModel->countByStatus(),
            'filter'      => $filter,
            'editingTask' => $editingTask,
            // l'ancienne saisie sert au formulaire d'ajout OU de modification
            'oldAddTitle'  => $editingTask ? '' : (string) $oldTitle,
            'oldEditTitle' => $editingTask ? ($oldTitle ?? $editingTask['title']) : '',
        ]);
    }

    /**
     * Affiche une vue à l'intérieur du layout commun.
     *
     * @param array<string, mixed> $data variables transmises à la vue
     */
    private function render(string $view, array $data = []): void
    {
        $content = $this->renderPartial($view, $data);
        $flashes = get_flashes();
        $pageTitle = $data['pageTitle'] ?? 'ToDo_List';

        require __DIR__ . '/../views/layout.php';
    }

    /** Rend une vue et retourne le HTML produit. */
    private function renderPartial(string $view, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/../views/' . $view . '.php';

        return (string) ob_get_clean();
    }

    /** Redirection HTTP 303 (Post-Redirect-Get) puis arrêt du script. */
    private function redirect(string $location): never
    {
        header('Location: ' . $location, true, 303);
        exit;
    }

    /** La requête vient-elle de fetch() (AJAX) ? */
    private function isAjax(): bool
    {
        return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
    }

    /** Envoie une réponse JSON puis arrête le script. */
    private function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
