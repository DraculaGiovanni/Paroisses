<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

class IntentionExportService
{
    /**
     * @param  list<array{nom_demandeur: string, intention: string, date: string, type: string, statut: string}>  $intentions
     */
    public function pdf(string $nomParoisse, array $intentions): Response
    {
        $lignes = '';

        foreach ($intentions as $intention) {
            $lignes .= '<div class="intention">'
                .'<p class="meta">'.e($intention['date']).' · '.e($intention['type']).' · '.e($intention['statut']).'</p>'
                .'<p class="nom">'.e($intention['nom_demandeur']).'</p>'
                .'<p class="texte">'.e($intention['intention']).'</p>'
                .'</div>';
        }

        $html = '<!doctype html><html lang="fr"><head><meta charset="utf-8"><style>'
            .'body{font-family:DejaVu Sans,Arial,sans-serif;font-size:11px;color:#222;}'
            .'h1{font-size:18px;margin:0 0 4px;}h2{font-size:12px;color:#555;margin:0 0 14px;}'
            .'.intention{border-bottom:1px solid #ddd;padding:8px 0;page-break-inside:avoid;}'
            .'.meta{margin:0;color:#666;font-size:10px;}.nom{margin:4px 0 2px;font-weight:bold;}'
            .'.texte{margin:0;white-space:pre-wrap;}</style></head><body>'
            .'<h1>Demandes de messe — '.e($nomParoisse).'</h1>'
            .'<h2>'.count($intentions).' intention(s) — exporté le '.Carbon::now('Africa/Porto-Novo')->format('d/m/Y H:i').'</h2>'
            .($lignes !== '' ? $lignes : '<p>Aucune intention ne correspond aux filtres.</p>')
            .'</body></html>';

        $contenu = Pdf::loadHTML($html)->setPaper('a4')->output();

        return response($contenu, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="'.$this->nomFichier($nomParoisse, 'pdf').'"')
            ->header('Cache-Control', 'no-store');
    }

    /**
     * @param  list<array{nom_demandeur: string, intention: string, date: string, type: string, statut: string}>  $intentions
     */
    public function docx(string $nomParoisse, array $intentions): Response
    {
        $word = new PhpWord;
        $section = $word->addSection();

        $section->addText('Demandes de messe — '.$nomParoisse, ['bold' => true, 'size' => 16]);
        $section->addText(count($intentions).' intention(s) — exporté le '.Carbon::now('Africa/Porto-Novo')->format('d/m/Y H:i'));
        $section->addText(' ');

        if ($intentions === []) {
            $section->addText('Aucune intention ne correspond aux filtres.');
        }

        foreach ($intentions as $intention) {
            $section->addText($intention['date'].' · '.$intention['type'].' · '.$intention['statut'], ['bold' => true, 'size' => 9]);
            $section->addText($intention['nom_demandeur']);
            $section->addText($intention['intention']);
            $section->addText(' ');
        }

        ob_start();
        IOFactory::createWriter($word, 'Word2007')->save('php://output');
        $contenu = ob_get_clean();

        return response($contenu, 200)
            ->header('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')
            ->header('Content-Disposition', 'attachment; filename="'.$this->nomFichier($nomParoisse, 'docx').'"')
            ->header('Cache-Control', 'no-store');
    }

    private function nomFichier(string $nomParoisse, string $extension): string
    {
        return 'intentions-'.Str::slug($nomParoisse).'-'.Carbon::today('Africa/Porto-Novo')->toDateString().'.'.$extension;
    }
}
