<?php

/**
 * Classe Singleton pour gérer la connexion PDO
 */
class Database {
    private static $instance;
    private $pdo;

    private function __construct() {
        $host = '127.0.0.1';
        $user = 'root';
        $pass = '';
        $dbname = 'hotel_luxe';
        $port = 3306;

        try {
            $this->pdo = new PDO(
                "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8",
                $user,
                $pass,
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
