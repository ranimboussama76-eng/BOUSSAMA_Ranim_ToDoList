<?php
/**
 * Layout commun : structure HTML5 (head, en-tête, contenu, pied de page).
 *
 * Variables attendues : $pageTitle, $content (HTML déjà généré), $flashes.
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Application ToDo_List en PHP (patron MVC)">
    <title><?= e($pageTitle) ?> · ToDo_List</title>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="<?= e(url()) ?>">
                <span class="brand-logo" aria-hidden="true">✓</span>
                <span>ToDo_List</span>
            </a>
            <p class="tagline">Application MVC en PHP</p>
        </div>
    </header>

    <main class="container" id="main">
        <!-- Messages flash (succès / erreur) -->
        <div class="flashes" id="flashes" aria-live="polite">
            <?php foreach ($flashes as $flashMessage): ?>
                <div class="flash flash-<?= e($flashMessage['type']) ?>" role="<?= $flashMessage['type'] === 'error' ? 'alert' : 'status' ?>">
                    <span><?= e($flashMessage['message']) ?></span>
                    <button type="button" class="flash-close" aria-label="Fermer le message">×</button>
                </div>
            <?php endforeach; ?>
        </div>

        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>ToDo_List — Développement Web Moderne (HTML5 / CSS3) · ISSAT Sousse · <?= date('Y') ?></p>
        </div>
    </footer>

    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
