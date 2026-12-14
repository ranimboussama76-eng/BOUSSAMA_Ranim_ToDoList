<?php
/**
 * Modèle Task : accès aux données de la table `tasks`.
 *
 * Toutes les requêtes utilisent des requêtes préparées (protection contre
 * l'injection SQL). Le modèle ne contient aucune logique d'affichage.
 */

declare(strict_types=1);

class Task
{
    /** Filtres de liste autorisés */
    public const FILTERS = ['all', 'active', 'done'];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Retourne toutes les tâches, éventuellement filtrées.
     *
     * @param string $filter 'all' | 'active' (en cours) | 'done' (terminées)
     * @return array<int, array<string, mixed>>
     */
    public function getAll(string $filter = 'all'): array
    {
        $sql = 'SELECT id, title, done, created_at FROM tasks';

        if ($filter === 'active') {
            $sql .= ' WHERE done = :done';
            $params = [':done' => 0];
        } elseif ($filter === 'done') {
            $sql .= ' WHERE done = :done';
            $params = [':done' => 1];
        } else {
            $params = [];
        }

        $sql .= ' ORDER BY done ASC, created_at DESC, id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Retourne une tâche par son identifiant, ou null si elle n'existe pas.
     */
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, title, done, created_at FROM tasks WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $task = $stmt->fetch();

        return $task === false ? null : $task;
    }

    /**
     * Ajoute une tâche et retourne son identifiant.
     */
    public function add(string $title): int
    {
        $stmt = $this->db->prepare('INSERT INTO tasks (title) VALUES (:title)');
        $stmt->execute([':title' => $title]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Modifie le titre d'une tâche. Retourne true si la tâche existe.
     */
    public function update(int $id, string $title): bool
    {
        $stmt = $this->db->prepare('UPDATE tasks SET title = :title WHERE id = :id');
        $stmt->execute([':title' => $title, ':id' => $id]);

        // rowCount() vaut 0 si le titre est identique : on vérifie donc l'existence.
        return $stmt->rowCount() > 0 || $this->getById($id) !== null;
    }

    /**
     * Inverse l'état terminé / non terminé d'une tâche.
     * Retourne true si une ligne a été modifiée.
     */
    public function toggleDone(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE tasks SET done = 1 - done WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Supprime une tâche. Retourne true si une ligne a été supprimée.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM tasks WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Compte les tâches par état (pour les compteurs des filtres).
     *
     * @return array{all:int, active:int, done:int}
     */
    public function countByStatus(): array
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) AS total, COALESCE(SUM(done), 0) AS done FROM tasks'
        );
        $stmt->execute();
        $row = $stmt->fetch();

        $total = (int) $row['total'];
        $done  = (int) $row['done'];

        return ['all' => $total, 'active' => $total - $done, 'done' => $done];
    }
}
