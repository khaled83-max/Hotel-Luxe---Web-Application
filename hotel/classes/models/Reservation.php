<?php

/**
 * Modèle Reservation
 */
class Reservation {
    public $id;
    public $chambre_id;
    public $nom;
    public $prenom;
    public $email;
    public $telephone;
    public $date_arrivee;
    public $date_depart;
    public $nb_personnes;
    public $prix_total;
    public $statut;
    public $message;
    public $created_at;

    public function __construct($data = []) {
        $this->id           = $data['id']           ?? null;
        $this->chambre_id   = $data['chambre_id']   ?? 0;
        $this->nom          = $data['nom']          ?? '';
        $this->prenom       = $data['prenom']       ?? '';
        $this->email        = $data['email']        ?? '';
        $this->telephone    = $data['telephone']    ?? '';
        $this->date_arrivee = $data['date_arrivee'] ?? '';
        $this->date_depart  = $data['date_depart']  ?? '';
        $this->nb_personnes = $data['nb_personnes'] ?? 1;
        $this->prix_total   = $data['prix_total']   ?? 0;
        $this->statut       = $data['statut']       ?? 'en_attente';
        $this->message      = $data['message']      ?? '';
        $this->created_at   = $data['created_at']   ?? null;
    }

    /**
     * Calcule le nombre de nuits
     */
    public function getNbNuits() {
        $debut = new DateTime($this->date_arrivee);
        $fin   = new DateTime($this->date_depart);
        return $debut->diff($fin)->days;
    }

    /**
     * Retourne les données sous forme de tableau
     */
    public function toArray() {
        return [
            'id'           => $this->id,
            'chambre_id'   => $this->chambre_id,
            'nom'          => $this->nom,
            'prenom'       => $this->prenom,
            'email'        => $this->email,
            'telephone'    => $this->telephone,
            'date_arrivee' => $this->date_arrivee,
            'date_depart'  => $this->date_depart,
            'nb_personnes' => $this->nb_personnes,
            'prix_total'   => $this->prix_total,
            'statut'       => $this->statut,
            'message'      => $this->message,
            'created_at'   => $this->created_at,
        ];
    }
}
?>
