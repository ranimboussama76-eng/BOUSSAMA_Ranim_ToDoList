<?php
/**
 * Configuration et connexion à la base de données.
 *
 * La classe Database implémente le patron Singleton : une seule instance
 * PDO est créée pendant toute la durée de la requête HTTP.
 */

declare(strict_types=1);

// Paramètres de connexion (à adapter à votre environnement XAMPP / WAMP / Laragon).
// Chaque valeur peut aussi être surchargée par une variable d'environnement.
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'todolist');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '');

final class Database
{
    /** @var PDO|null Instance unique de la connexion */
    private static ?PDO $instance = null;

    /** Constructeur privé : on n'instancie pas cette classe. */
    private function __construct()
    {
    }

    /**
     * Retourne l'instance PDO unique (créée au premier appel).
     *
     * @throws RuntimeException si la connexion échoue
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                DB_HOST,
                DB_PORT,
                DB_NAME
            );

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // erreurs => exceptions
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // tableaux associatifs
                    PDO::ATTR_EMULATE_PREPARES   => false,                  // vraies requêtes préparées
                ]);
            } catch (PDOException $e) {
                // On journalise le détail technique, sans l'afficher à l'utilisateur.
                error_log('Erreur de connexion PDO : ' . $e->getMessage());
                throw new RuntimeException('Impossible de se connecter à la base de données.');
            }
        }

        return self::$instance;
    }
}
