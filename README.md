# ToDo_List — Application To-Do List en PHP (MVC)

Exercice *Développement Web Moderne (HTML5 / CSS3)* — ISSAT Sousse, 2ème année Cycle Ingénieur (Génie Logiciel), AU 2026/2027.

Application web permettant de gérer une liste de tâches, structurée selon le patron **MVC** (Model – View – Controller) avec un **front controller** unique, **PDO** et des **requêtes préparées**.

---

## 1. Prérequis

| Outil | Version |
|-------|---------|
| PHP | ≥ 8.0 (extension `pdo_mysql` activée) |
| MySQL / MariaDB | MySQL 5.7+ ou MariaDB 10.3+ |
| Serveur web | Apache (XAMPP / WAMP / Laragon) **ou** le serveur intégré `php -S` |
| Navigateur | Navigateur récent (HTML5 / ES6 / `fetch`) |

---

## 2. Installation

### a) Récupérer le projet

```bash
git clone <url-du-depot> NOM_Prenom_ToDoList
```

ou copier le dossier dans le répertoire web :

- XAMPP : `C:\xampp\htdocs\NOM_Prenom_ToDoList`
- WAMP : `C:\wamp64\www\NOM_Prenom_ToDoList`
- Laragon : `C:\laragon\www\NOM_Prenom_ToDoList`

### b) Créer la base de données

Avec **phpMyAdmin** : onglet *Importer* → choisir `database/todolist.sql` → *Exécuter*.

Ou en ligne de commande :

```bash
mysql -u root -p < database/todolist.sql
```

Le script crée la base `todolist`, la table `tasks` et quelques tâches de test.

### c) Configurer la connexion

Modifier si nécessaire les constantes en haut de `config/database.php` :

| Paramètre | Valeur par défaut | Description |
|-----------|-------------------|-------------|
| `DB_HOST` | `127.0.0.1` | Hôte MySQL |
| `DB_PORT` | `3306` | Port MySQL |
| `DB_NAME` | `todolist` | Nom de la base |
| `DB_USER` | `root` | Utilisateur |
| `DB_PASS` | *(vide)* | Mot de passe (`root` sous MAMP, vide sous XAMPP/WAMP/Laragon) |

Chaque paramètre peut aussi être fourni par une variable d'environnement du même nom.

### d) Lancer l'application

- **Apache** : ouvrir `http://localhost/NOM_Prenom_ToDoList/`
- **Serveur PHP intégré** (depuis la racine du projet) :

  ```bash
  php -S localhost:8000
  ```

  puis ouvrir `http://localhost:8000`.

---

## 3. Structure du projet

```
/ToDoList
├── index.php                  # Front controller (routage par liste blanche)
├── .htaccess                  # (Bonus) URL propres + protection des dossiers
├── README.md
├── /app
│   ├── helpers.php            # e() (htmlspecialchars), CSRF, messages flash, url()
│   ├── /controllers
│   │   └── TaskController.php # index, add, edit, update, toggle, delete
│   ├── /models
│   │   └── Task.php           # getAll, getById, add, update, toggleDone, delete
│   └── /views
│       ├── layout.php         # Structure HTML5 commune
│       ├── task_list.php      # Formulaire + filtres + liste
│       ├── task_item.php      # Une tâche (réutilisée par la réponse AJAX)
│       └── 404.php            # Page d'erreur propre (404 / 405 / 500)
├── /config
│   └── database.php           # Singleton PDO (ERRMODE_EXCEPTION, utf8mb4)
├── /database
│   └── todolist.sql           # Base + table + données de test
└── /public
    ├── /css/style.css         # Flexbox, responsive (media queries)
    └── /js/app.js             # Confirmation, bouton désactivé, AJAX
```

---

## 4. Routage

Toutes les requêtes passent par `index.php`, qui lit le paramètre `action` et le compare à une **liste blanche** :

| URL | Méthode HTTP | Méthode du contrôleur |
|-----|--------------|------------------------|
| `index.php` ou `index.php?action=index` | GET | `index()` |
| `index.php?action=add` | POST | `add()` |
| `index.php?action=edit&id=3` | GET | `edit()` |
| `index.php?action=update` | POST | `update()` |
| `index.php?action=toggle` | POST | `toggle()` |
| `index.php?action=delete` | POST | `delete()` |

- Action inconnue → **404** propre.
- Mauvaise méthode HTTP (ex. `GET index.php?action=delete`) → **405**.
- Base de données inaccessible → page d'erreur **500** sans détail technique.

Avec Apache, les URL propres sont aussi disponibles : `/task`, `/task/add`, `/task/edit/3`, etc.

---

## 5. Fonctionnalités réalisées

### Fonctionnalités demandées
- [x] Ajouter une tâche
- [x] Afficher la liste des tâches (non terminées en premier, puis les plus récentes)
- [x] Modifier le titre d'une tâche
- [x] Marquer une tâche comme terminée / non terminée
- [x] Supprimer une tâche
- [x] Message en cas d'erreur de validation et en cas de liste vide

### Contraintes techniques respectées
- [x] Patron MVC + front controller unique
- [x] PDO en mode `ERRMODE_EXCEPTION`, jeu de caractères `utf8mb4`, instance unique (singleton)
- [x] **Toutes** les requêtes SQL sont préparées (`prepare` / `execute`)
- [x] Toute donnée affichée est échappée avec `htmlspecialchars()` (fonction `e()`)
- [x] Les actions qui modifient les données passent uniquement par **POST**
- [x] Pattern **Post-Redirect-Get** (redirection 303) après chaque POST
- [x] Validation serveur du titre : non vide après `trim()`, 255 caractères maximum (`mb_strlen`)
- [x] Interface responsive (flexbox + media query), tâches terminées barrées et atténuées
- [x] JavaScript : confirmation avant suppression, bouton d'envoi désactivé si le champ est vide

### Bonus réalisés
- [x] Messages flash (succès / erreur) via la session
- [x] Protection **CSRF** par jeton (`random_bytes` + `hash_equals`)
- [x] Filtres : toutes / en cours / terminées (avec compteurs)
- [x] Ajout, changement d'état et suppression en **AJAX** (`fetch`), avec repli sans JavaScript
- [x] Fichier `.htaccess` pour des URL propres (`/task/add`) et la protection des dossiers internes

### Sécurité complémentaire
- Cookie de session `HttpOnly` + `SameSite=Lax`
- En-têtes `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`
- Identifiants validés avec `filter_var(..., FILTER_VALIDATE_INT)`
- Messages d'erreur techniques journalisés (`error_log`) et jamais affichés
