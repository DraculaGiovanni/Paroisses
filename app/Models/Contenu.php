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

    protected $table = 'contenus';

    /** @var array<int, string> */
    protected $fillable = ['categorie', 'slug', 'titre', 'corps', 'ordre'];
}
