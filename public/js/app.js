/**
 * ToDo_List — Améliorations côté client.
 *
 *  1. Désactive le bouton d'envoi tant que le champ titre est vide.
 *  2. Demande une confirmation avant toute suppression.
 *  3. (Bonus) Ajout, changement d'état et suppression en AJAX (fetch),
 *     avec repli automatique sur l'envoi classique du formulaire.
 *  4. Fermeture / disparition automatique des messages flash.
 *
 * Le serveur reste la référence : toutes les validations y sont refaites.
 */
(function () {
    'use strict';

    var taskList = document.getElementById('task-list');
    var emptyState = document.getElementById('empty-state');
    var flashes = document.getElementById('flashes');

    /* ------------------------------------------------------------
     * 1. Bouton d'envoi désactivé si le champ est vide
     * ------------------------------------------------------------ */
    function setupSubmitToggle(form) {
        var input = form.querySelector('input[name="title"]');
        var button = form.querySelector('button[type="submit"]');
        if (!input || !button) {
            return;
        }

        function refresh() {
            button.disabled = input.value.trim() === '';
        }

        input.addEventListener('input', refresh);
        refresh();
    }

    document.querySelectorAll('form[data-validate]').forEach(setupSubmitToggle);

    /* ------------------------------------------------------------
     * 2. Confirmation avant suppression (aussi sans AJAX)
     * ------------------------------------------------------------ */
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (form.hasAttribute('data-confirm') &&
            !window.confirm('Voulez-vous vraiment supprimer cette tâche ?')) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true); // phase de capture : s'exécute avant le gestionnaire AJAX

    /* ------------------------------------------------------------
     * 4. Messages flash
     * ------------------------------------------------------------ */
    function dismissFlash(flash) {
        flash.style.transition = 'opacity 200ms ease';
        flash.style.opacity = '0';
        setTimeout(function () {
            flash.remove();
        }, 200);
    }

    function autoDismiss(flash) {
        if (flash.classList.contains('flash-success')) {
            setTimeout(function () {
                dismissFlash(flash);
            }, 4000);
        }
    }

    function showFlash(type, message) {
        if (!flashes) {
            return;
        }
        flashes.innerHTML = '';
        var flash = document.createElement('div');
        flash.className = 'flash flash-' + type;
        flash.setAttribute('role', type === 'error' ? 'alert' : 'status');

        var text = document.createElement('span');
        text.textContent = message; // textContent : pas d'injection HTML
        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'flash-close';
        close.setAttribute('aria-label', 'Fermer le message');
        close.textContent = '×';

        flash.append(text, close);
        flashes.appendChild(flash);
        autoDismiss(flash);
    }

    if (flashes) {
        flashes.addEventListener('click', function (event) {
            if (event.target.classList.contains('flash-close')) {
                dismissFlash(event.target.closest('.flash'));
            }
        });
        flashes.querySelectorAll('.flash').forEach(autoDismiss);
    }

    /* ------------------------------------------------------------
     * 3. AJAX (fetch)
     * ------------------------------------------------------------ */
    if (!taskList || !window.fetch) {
        return; // pas de liste sur la page, ou navigateur trop ancien
    }

    var currentFilter = taskList.dataset.filter || 'all';

    function updateCounts(counts) {
        Object.keys(counts).forEach(function (key) {
            var badge = document.querySelector('[data-count="' + key + '"]');
            if (badge) {
                badge.textContent = counts[key];
            }
        });
    }

    function refreshEmptyState() {
        if (emptyState) {
            emptyState.hidden = taskList.children.length > 0;
        }
    }

    function removeTask(item) {
        item.classList.add('is-removing');
        setTimeout(function () {
            item.remove();
            refreshEmptyState();
        }, 200);
    }

    /** Envoie le formulaire en AJAX et retourne la réponse JSON. */
    function sendForm(form) {
        return fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok || !data.success) {
                    throw new Error(data.error || 'Une erreur est survenue.');
                }
                return data;
            });
        });
    }

    var handlers = {
        add: function (form, data) {
            var template = document.createElement('template');
            template.innerHTML = data.html.trim(); // HTML déjà échappé par le serveur
            var item = template.content.firstElementChild;

            if (currentFilter !== 'done') {
                taskList.prepend(item);
            }
            var input = form.querySelector('input[name="title"]');
            input.value = '';
            input.dispatchEvent(new Event('input'));
            input.focus();
        },

        toggle: function (form, data) {
            var item = form.closest('.task');
            var stillVisible = currentFilter === 'all' ||
                (currentFilter === 'done') === data.done;

            if (!stillVisible) {
                removeTask(item);
                return;
            }

            item.classList.toggle('is-done', data.done);
            var label = data.done ? 'Marquer comme non terminée' : 'Marquer comme terminée';
            var check = item.querySelector('.check');
            check.title = label;
            check.setAttribute('aria-label', label);
            item.querySelector('.btn-toggle').textContent = data.done ? 'Reprendre' : 'Terminer';
        },

        delete: function (form) {
            removeTask(form.closest('.task'));
        }
    };

    document.addEventListener('submit', function (event) {
        var form = event.target;
        var type = form.dataset.ajax;
        if (!type || !handlers[type]) {
            return; // formulaire classique
        }

        event.preventDefault();
        var buttons = form.querySelectorAll('button');
        buttons.forEach(function (b) { b.disabled = true; });

        sendForm(form)
            .then(function (data) {
                handlers[type](form, data);
                updateCounts(data.counts);
                refreshEmptyState();
                showFlash('success', data.message);
            })
            .catch(function (error) {
                showFlash('error', error.message);
            })
            .finally(function () {
                buttons.forEach(function (b) { b.disabled = false; });
                // le bouton "Ajouter" doit rester désactivé si le champ est vide
                if (form.hasAttribute('data-validate')) {
                    var input = form.querySelector('input[name="title"]');
                    input.dispatchEvent(new Event('input'));
                }
            });
    });
})();
