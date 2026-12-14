<?php
/**
 * Vue principale : formulaire d'ajout, filtres, liste des tâches.
 *
 * Variables : $tasks, $counts, $filter, $editingTask, $oldAddTitle, $oldEditTitle.
 * Aucune logique métier ici : uniquement de l'affichage.
 */

$filterLabels = ['all' => 'Toutes', 'active' => 'En cours', 'done' => 'Terminées'];
$emptyMessages = [
    'all'    => 'Aucune tâche pour le moment. Ajoutez-en une ci-dessus !',
    'active' => 'Aucune tâche en cours. Bravo !',
    'done'   => 'Aucune tâche terminée pour le moment.',
];
$filterParams = $filter === 'all' ? [] : ['filter' => $filter];
?>
<section class="card">
    <?php if ($editingTask): ?>
        <!-- Formulaire de modification -->
        <h1 class="card-title">Modifier la tâche</h1>
        <form class="task-form" method="post" action="<?= e(url('update')) ?>" data-validate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= (int) $editingTask['id'] ?>">
            <input type="hidden" name="filter" value="<?= e($filter) ?>">
            <label class="visually-hidden" for="edit-title">Nouveau titre</label>
            <input type="text" id="edit-title" name="title" maxlength="255" required autofocus
                   value="<?= e($oldEditTitle) ?>" placeholder="Nouveau titre de la tâche">
            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a class="btn btn-ghost" href="<?= e(url('index', $filterParams)) ?>">Annuler</a>
        </form>
    <?php else: ?>
        <!-- Formulaire d'ajout -->
        <h1 class="card-title">Mes tâches</h1>
        <form class="task-form" id="add-form" method="post" action="<?= e(url('add')) ?>" data-validate data-ajax="add">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="filter" value="<?= e($filter) ?>">
            <label class="visually-hidden" for="new-title">Titre de la nouvelle tâche</label>
            <input type="text" id="new-title" name="title" maxlength="255" required
                   value="<?= e($oldAddTitle) ?>" placeholder="Que faut-il faire ?" autocomplete="off">
            <button type="submit" class="btn btn-primary">Ajouter</button>
        </form>
    <?php endif; ?>
</section>

<section class="card">
    <!-- Filtres -->
    <nav class="filters" aria-label="Filtrer les tâches">
        <?php foreach ($filterLabels as $key => $label): ?>
            <a href="<?= e(url('index', $key === 'all' ? [] : ['filter' => $key])) ?>"
               class="filter<?= $filter === $key ? ' is-active' : '' ?>"
               <?= $filter === $key ? 'aria-current="page"' : '' ?>>
                <?= e($label) ?>
                <span class="badge" data-count="<?= e($key) ?>"><?= (int) $counts[$key] ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <!-- Liste des tâches -->
    <ul class="task-list" id="task-list" data-filter="<?= e($filter) ?>">
        <?php foreach ($tasks as $task): ?>
            <?php require __DIR__ . '/task_item.php'; ?>
        <?php endforeach; ?>
    </ul>

    <p class="empty-state" id="empty-state" <?= $tasks ? 'hidden' : '' ?>>
        <?= e($emptyMessages[$filter]) ?>
    </p>
</section>
