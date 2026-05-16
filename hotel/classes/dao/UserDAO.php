<?php

require_once __DIR__ . '/BaseDAO.php';

/**
 * DAO pour la gestion des Utilisateurs/Admins
 */
class UserDAO extends BaseDAO {
    protected $table = 'employes';

    /**
     * Récupère un utilisateur par email
     */
    public function getByEmail($email) {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    /**
     * Récupère un utilisateur par login
     */
    public function getByLogin($login) {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE login = ?");
        $stmt->execute([$login]);
        return $stmt->fetch();
    }

    /**
     * Ajoute un nouvel utilisateur
     */
    public function add($login, $email, $password, $role = 'user') {
        $sql = "INSERT INTO {$this->table} (login, email, password, role) VALUES (?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$login, $email, password_hash($password, PASSWORD_BCRYPT), $role]);
    }

    /**
     * Vérifie les identifiants d'un utilisateur
     */
    public function verify($login, $password) {
        $user = $this->getByLogin($login);
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return false;
    }

    /**
     * Met à jour le mot de passe
     */
    public function updatePassword($id, $password) {
        $stmt = $this->pdo->prepare("UPDATE {$this->table} SET password=? WHERE id=?");
        return $stmt->execute([password_hash($password, PASSWORD_BCRYPT), $id]);
    }

    /**
     * Récupère tous les utilisateurs par rôle
     */
    public function getByRole($role) {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE role = ?");
        $stmt->execute([$role]);
        return $stmt->fetchAll();
    }
}
?>
