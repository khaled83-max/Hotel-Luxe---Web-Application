<?php

/**
 * Classe Singleton pour gérer la connexion PDO
 */
class Database {
    private static $instance;
    private $pdo;

    private function __construct() {
        require_once __DIR__ . '/../includes/database_config.php';

        try {
            $this->pdo = new PDO(
                "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Connexion échouée : ' . $e->getMessage()]));
        }
    }

    /**
     * Récupère l'instance PDO
     */
    public static function getInstance() {
        if (!self::$instance) {
            self::$instance = new self();
        }
        return self::$instance->pdo;
    }
}
?>
