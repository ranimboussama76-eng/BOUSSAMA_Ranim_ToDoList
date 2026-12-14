<?php
/**
 * Vue d'erreur (404 / 405 / 500).
 * Variables : $pageTitle, $message.
 */
?>
<section class="card error-page">
    <p class="error-code" aria-hidden="true"><?= http_response_code() ?></p>
    <h1 class="card-title"><?= e($pageTitle) ?></h1>
    <p><?= e($message) ?></p>
    <a class="btn btn-primary" href="<?= e(url()) ?>">Retour à la liste</a>
</section>
