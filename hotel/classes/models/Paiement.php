<?php

/**
 * Modèle Paiement
 */
class Paiement {
    public $id;
    public $reservation_id;
    public $montant;
    public $methode;
    public $reference;
    public $statut;
    public $created_at;

    public function __construct($data = []) {
        $this->id              = $data['id']              ?? null;
        $this->reservation_id  = $data['reservation_id']  ?? 0;
        $this->montant         = $data['montant']         ?? 0;
        $this->methode         = $data['methode']         ?? '';
        $this->reference       = $data['reference']       ?? '';
        $this->statut          = $data['statut']          ?? 'en_attente';
        $this->created_at      = $data['created_at']      ?? null;
    }

    /**
     * Retourne les données sous forme de tableau
     */
    public function toArray() {
        return [
            'id'              => $this->id,
            'reservation_id'  => $this->reservation_id,
            'montant'         => $this->montant,
            'methode'         => $this->methode,
            'reference'       => $this->reference,
            'statut'          => $this->statut,
            'created_at'      => $this->created_at,
        ];
    }
}
?>
