# Architecture DAO - Le Grand Palais

## Structure

```
classes/
├── Database.php              # Singleton pour la connexion PDO
├── dao/
│   ├── BaseDAO.php          # Classe abstraite (méthodes communes)
│   ├── ChambreDAO.php       # DAO pour les chambres
│   ├── ReservationDAO.php   # DAO pour les réservations
│   ├── PaiementDAO.php      # DAO pour les paiements
│   └── UserDAO.php          # DAO pour les utilisateurs
└── models/
    ├── Chambre.php          # Modèle Chambre
    ├── Reservation.php      # Modèle Reservation
    └── Paiement.php         # Modèle Paiement

config.php                    # Fichier d'initialisation principal
exemples_dao.php             # Exemples d'utilisation
```

## Concepts

### 1. **Database (Singleton)**
```php
$pdo = Database::getInstance();  // Récupère la connexion PDO
```
- Gère une seule instance de PDO
- Évite les connexions multiples inutiles

### 2. **BaseDAO (Classe abstraite)**
- Contient les méthodes communes: `getAll()`, `getById()`, `count()`, `delete()`
- Toutes les autres DAOs héritent de cette classe

### 3. **Modèles (Entités)**
- Classe `Chambre`: représente une chambre
- Classe `Reservation`: représente une réservation
- Classe `Paiement`: représente un paiement
- Convertissent les données BD en objets PHP

### 4. **DAOs (Data Access Objects)**
- Encapsulent la logique d'accès aux données
- Séparent la logique métier de la logique d'accès BD
- Chaque DAO gère une entité

## Utilisation

### Initialiser les DAOs
```php
<?php
require_once 'config.php';

// Les DAOs sont maintenant disponibles:
// $chambreDAO
// $reservationDAO
// $paiementDAO
// $userDAO
?>
```

### Exemple: Récupérer une chambre
```php
// Avant (procédural):
$stmt = $pdo->query("SELECT * FROM chambres WHERE id = 1");
$chambre = $stmt->fetch();

// Après (orienté objet avec DAO):
$chambre = $chambreDAO->getById(1);
echo $chambre->nom;  // Accès direct aux propriétés
```

### Exemple: Créer une réservation
```php
$reservation = new Reservation([
    'chambre_id'   => 1,
    'nom'          => 'Dupont',
    'prenom'       => 'Jean',
    'email'        => 'jean@example.com',
    'date_arrivee' => '2026-05-20',
    'date_depart'  => '2026-05-25',
    'prix_total'   => 1500
]);

$id = $reservationDAO->add($reservation);  // Retourne l'ID de la réservation
```

### Exemple: Mettre à jour le statut
```php
$reservationDAO->updateStatut($id, 'confirmee');
```

### Exemple: Vérifier la disponibilité
```php
$dispo = $chambreDAO->checkAvailability(1, '2026-05-20', '2026-05-25');
if ($dispo) {
    echo "Chambre disponible";
}
```

## Avantages de l'architecture DAO

✅ **Séparation des responsabilités**: Logique métier et accès BD séparés
✅ **Réutilisabilité**: Code plus facile à réutiliser
✅ **Maintenabilité**: Modifications de BD centralisées
✅ **Testabilité**: Plus facile à tester
✅ **Extensibilité**: Facile d'ajouter de nouvelles fonctionnalités
✅ **Type-safe**: Utilisation d'objets au lieu de tableaux

## Migration des fichiers existants

### Avant
```php
<?php
require_once 'includes/db.php';

$stmt = $pdo->query("SELECT * FROM chambres");
$rooms = $stmt->fetchAll();
?>
```

### Après
```php
<?php
require_once 'config.php';

$rooms = $chambreDAO->getAllAvailable();
?>
```

## Étapes pour migrer votre code

1. Remplacer `require_once 'includes/db.php'` par `require_once 'config.php'`
2. Remplacer les requêtes SQL par les méthodes DAO
3. Utiliser les modèles (Chambre, Reservation, Paiement) pour les opérations
4. Progressivement, convertir les pages PHP en utilisant les DAOs

Voulez-vous que je migre certaines pages (reservation.php, admin/dashboard.php, etc.) pour vous montrer les changements?
