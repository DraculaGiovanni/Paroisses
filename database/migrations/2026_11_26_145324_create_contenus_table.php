<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contenus', function (Blueprint $table) {
            $table->id();
            $table->string('categorie', 20)->index();
            $table->string('slug', 60)->unique();
            $table->string('titre', 150);
            $table->text('corps');
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();
        });

        $now = now();
        $rows = [];
        foreach (require database_path('content/catholique.php') as $ordre => [$categorie, $slug, $titre, $corps]) {
            $rows[] = compact('categorie', 'slug', 'titre', 'corps', 'ordre') + ['created_at' => $now, 'updated_at' => $now];
        }
        DB::table('contenus')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('contenus');
    }
};
