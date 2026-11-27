<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParoisse;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Activite extends Model
{
    use BelongsToParoisse, HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'paroisse_id',
        'user_id',
        'action',
        'cible_type',
        'cible_id',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /**
     * @var array<string, string>
     */
    public const ACTIONS = [
        'annonce.cree' => 'Annonce créée',
        'annonce.modifiee' => 'Annonce modifiée',
        'annonce.supprimee' => 'Annonce supprimée',
        'horaire.cree' => 'Horaire créé',
        'horaire.modifie' => 'Horaire modifié',
        'horaire.supprime' => 'Horaire supprimé',
        'intention.cree' => 'Intention créée',
        'intention.modifiee' => 'Intention modifiée',
        'couleur.ajoutee' => 'Couleur liturgique ajoutée',
        'couleur.supprimee' => 'Couleur liturgique supprimée',
        'paroisse.modifiee' => 'Paroisse modifiée',
        'utilisateur.cree' => 'Membre de l’équipe créé',
        'utilisateur.modifie' => 'Permissions d’un membre modifiées',
        'utilisateur.role_modifie' => 'Rôle d’un membre modifié',
        'utilisateur.mdp_reinitialise' => 'Mot de passe d’un membre réinitialisé',
        'utilisateur.banni' => 'Compte banni (désactivé)',
        'utilisateur.reactive' => 'Compte réactivé',
        'utilisateur.supprime' => 'Compte supprimé définitivement',
        'creneau.cree' => 'Créneau créé',
        'creneau.modifie' => 'Créneau modifié',
        'creneau.supprime' => 'Créneau supprimé',
        'indisponibilite.ajoutee' => 'Indisponibilité ajoutée',
        'indisponibilite.supprimee' => 'Indisponibilité supprimée',
        'rendezvous.modifie' => 'Rendez-vous modifié',
        'rendezvous.supprime' => 'Rendez-vous supprimé',
        'message.cure.modifie' => 'Message au curé traité',
        'message.cure.supprime' => 'Message au curé supprimé',
        'type.messe.cree' => 'Type de messe créé',
        'type.messe.modifie' => 'Type de messe modifié',
        'type.messe.supprime' => 'Type de messe supprimé',
    ];

    /** Famille d'action (création, modification, suppression, sécurité) pour l'affichage. */
    public function gravite(): string
    {
        return match (true) {
            in_array($this->action, ['utilisateur.banni', 'utilisateur.supprime', 'utilisateur.mdp_reinitialise', 'utilisateur.role_modifie'], true) => 'securite',
            str_ends_with($this->action, 'supprime'), str_ends_with($this->action, 'supprimee') => 'suppression',
            str_contains($this->action, '.cree') || str_ends_with($this->action, 'ajoutee') => 'creation',
            default => 'modification',
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function label(): string
    {
        return self::ACTIONS[$this->action] ?? 'Action enregistrée';
    }
}
