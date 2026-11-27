<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Contenu catholique statique commun à toutes les paroisses (prières,
 * mystères du chapelet, pages pédagogiques), modifiable par le super admin.
 * Le corps est du texte brut : paragraphes séparés par une ligne vide.
 */
class Contenu extends Model
{
    public const CATEGORIES = ['priere' => 'Prières', 'chapelet' => 'Chapelet', 'page' => 'Pages pédagogiques'];

    /** Catégories dans lesquelles le super admin peut ajouter des contenus. */
    public const CATEGORIES_CREABLES = ['priere', 'page'];

    /** Contenus utilisés par le chapelet : modifiables mais jamais supprimables. */
    public const SLUGS_PROTEGES = ['credo', 'notre-pere', 'je-vous-salue-marie', 'gloire-au-pere'];

    protected $table = 'contenus';

    public function estProtege(): bool
    {
        return $this->categorie === 'chapelet' || in_array($this->slug, self::SLUGS_PROTEGES, true);
    }

    /** @var array<int, string> */
    protected $fillable = ['categorie', 'slug', 'titre', 'corps', 'ordre'];
}
