<?php
/**
 * Vue partielle : une tâche de la liste.
 * Réutilisée par task_list.php et par la réponse AJAX de l'ajout.
 *
 * Variables : $task, $filter.
 */

$isDone = (bool) $task['done'];
$editParams = ['id' => (int) $task['id']] + ($filter === 'all' ? [] : ['filter' => $filter]);
?>
<li class="task<?= $isDone ? ' is-done' : '' ?>" data-id="<?= (int) $task['id'] ?>">
    <!-- Terminer / reprendre -->
    <form method="post" action="<?= e(url('toggle')) ?>" class="inline-form" data-ajax="toggle">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= (int) $task['id'] ?>">
        <input type="hidden" name="filter" value="<?= e($filter) ?>">
        <button type="submit" class="check" title="<?= $isDone ? 'Marquer comme non terminée' : 'Marquer comme terminée' ?>"
                aria-label="<?= $isDone ? 'Marquer comme non terminée' : 'Marquer comme terminée' ?>">
            <span aria-hidden="true">✓</span>
        </button>
    </form>

    <div class="task-body">
        <span class="task-title"><?= e($task['title']) ?></span>
        <time class="task-date" datetime="<?= e(date('c', strtotime($task['created_at']))) ?>">
            Créée le <?= e(date('d/m/Y à H:i', strtotime($task['created_at']))) ?>
        </time>
    </div>

    <div class="task-actions">
        <form method="post" action="<?= e(url('toggle')) ?>" class="inline-form" data-ajax="toggle">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int) $task['id'] ?>">
            <input type="hidden" name="filter" value="<?= e($filter) ?>">
            <button type="submit" class="btn btn-small btn-toggle"><?= $isDone ? 'Reprendre' : 'Terminer' ?></button>
        </form>

        <a class="btn btn-small btn-ghost" href="<?= e(url('edit', $editParams)) ?>">Modifier</a>

        <form method="post" action="<?= e(url('delete')) ?>" class="inline-form" data-ajax="delete" data-confirm>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int) $task['id'] ?>">
            <input type="hidden" name="filter" value="<?= e($filter) ?>">
            <button type="submit" class="btn btn-small btn-danger">Supprimer</button>
        </form>
    </div>
</li>
