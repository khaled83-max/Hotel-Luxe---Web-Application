<?php

/**
 * Modèle Chambre       Un modèle est une classe PHP qui représente une entité réelle de ton application — une chambre, une réservation, un paiement. C'est juste un objet qui porte des données, sans logique SQL.    
 */
class Chambre {
    public $id;
    public $nom;
    public $type;
    public $description;
    public $prix;
    public $capacite;
    public $disponible;
    public $amenities;
    public $created_at;

    public function __construct($data = []) {
        $this->id         = $data['id']         ?? null;
        $this->nom        = $data['nom']        ?? '';
        $this->type       = $data['type']       ?? '';
        $this->description = $data['description'] ?? '';
        $this->prix       = $data['prix']       ?? 0;
        $this->capacite   = $data['capacite']   ?? 1;
        $this->disponible = $data['disponible'] ?? 1;
        $this->amenities  = $data['amenities']  ?? '';
        $this->created_at = $data['created_at'] ?? null;
    }

    /**
     * Retourne les données sous forme de tableau
     */
    public function toArray() {
        return [
            'id'          => $this->id,
            'nom'         => $this->nom,
            'type'        => $this->type,
            'description' => $this->description,
            'prix'        => $this->prix,
            'capacite'    => $this->capacite,
            'disponible'  => $this->disponible,
            'amenities'   => $this->amenities,
            'created_at'  => $this->created_at,
        ];
    }
}
?>
