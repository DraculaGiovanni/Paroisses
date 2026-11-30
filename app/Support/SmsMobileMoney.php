<?php

namespace App\Support;

use App\Models\MoyenPaiement;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

final class SmsMobileMoney
{
    public const JOURS_MAX = 7;

    public const TAILLE_MAX = 1000;

    /**
     * @return array{type: string, montant: ?int, destinataire: ?string, numero: ?string, date: ?CarbonImmutable, id: ?string}
     */
    public static function analyser(string $sms): array
    {
        $texte = trim((string) preg_replace('/\s+/u', ' ', $sms));

        $analyse = ['type' => 'inconnu', 'montant' => null, 'destinataire' => null, 'numero' => null, 'date' => null, 'id' => self::identifiant($texte)];

        if (preg_match('/Transfert\s+([\d][\d\s.,]*)\s*F(?:CFA)?\s+(?:a|à)\s+(.+?)\s*\(\s*(\+?\d{8,15})\s*\)/iu', $texte, $m) === 1
            || preg_match('/(?:envoy[eé]|transf[eé]r[eé])\s+([\d][\d\s.,]*)\s*F(?:CFA)?\s+(?:a|à)\s+(.+?)\s*\(\s*(\+?\d{8,15})\s*\)/iu', $texte, $m) === 1) {
            $analyse = array_merge($analyse, ['type' => 'transfert', 'montant' => self::entier($m[1]), 'destinataire' => trim($m[2]), 'numero' => self::chiffres($m[3])]);
        } elseif (preg_match('/paiement de\s+([\d][\d\s.,]*)\s*F(?:CFA)?\s+(?:a|à)\s+(.+?)(?:\.\s|\.$|\s+Frais)/iu', $texte, $m) === 1) {
            $analyse = array_merge($analyse, ['type' => 'paiement', 'montant' => self::entier($m[1]), 'destinataire' => trim($m[2])]);
        } elseif (preg_match('/retir[eé].*?somme\s+([\d][\d\s.,]*)\s*F(?:CFA)?/iu', $texte, $m) === 1) {
            $analyse = array_merge($analyse, ['type' => 'retrait', 'montant' => self::entier($m[1])]);
        }

        $analyse['date'] = self::date($texte);

        return $analyse;
    }

    public static function identifiant(string $sms): ?string
    {
        $texte = (string) preg_replace('/\s+/u', ' ', $sms);

        foreach (['/ID de la transaction\s*:\s*([0-9]{6,20})/iu', '/\bID\s*:\s*([0-9]{6,20})/u', '/Transaction\s*ID\s*:?\s*([A-Z0-9.]{6,40})/iu'] as $motif) {
            if (preg_match($motif, $texte, $m) === 1) {
                return strtoupper($m[1]);
            }
        }

        return null;
    }

    /**
     * @param  iterable<MoyenPaiement>  $moyens
     * @return array{statut: 'concordant'|'a_verifier', points: list<array{libelle: string, etat: 'ok'|'ko'|'inconnu', detail: string}>}
     */
    public static function verifier(string $sms, int $montantAttendu, iterable $moyens, ?string $reference, CarbonInterface $soumisLe): array
    {
        $analyse = self::analyser($sms);

        $points = [
            self::pointOperation($analyse['type']),
            self::pointMontant($analyse['montant'], $montantAttendu),
            self::pointDestinataire($analyse, $moyens),
            self::pointDate($analyse['date'], CarbonImmutable::instance($soumisLe)),
            self::pointIdentifiant($analyse['id'], $reference),
        ];

        $concordant = collect($points)->every(fn (array $point): bool => $point['etat'] === 'ok');

        return ['statut' => $concordant ? 'concordant' : 'a_verifier', 'points' => $points];
    }

    /**
     * @return array{libelle: string, etat: 'ok'|'ko'|'inconnu', detail: string}
     */
    private static function pointOperation(string $type): array
    {
        return match ($type) {
            'transfert' => self::point('Opération', 'ok', 'Transfert d’argent'),
            'paiement' => self::point('Opération', 'ok', 'Paiement marchand'),
            'retrait' => self::point('Opération', 'ko', 'Ce SMS décrit un retrait, pas un paiement à la paroisse'),
            default => self::point('Opération', 'inconnu', 'Type d’opération non reconnu'),
        };
    }

    /**
     * @return array{libelle: string, etat: 'ok'|'ko'|'inconnu', detail: string}
     */
    private static function pointMontant(?int $montant, int $attendu): array
    {
        if ($montant === null) {
            return self::point('Montant', 'inconnu', 'Montant introuvable dans le SMS');
        }

        return $montant === $attendu
            ? self::point('Montant', 'ok', self::fcfa($montant).', comme attendu')
            : self::point('Montant', 'ko', 'SMS : '.self::fcfa($montant).', attendu : '.self::fcfa($attendu));
    }

    /**
     * @param  array{type: string, montant: ?int, destinataire: ?string, numero: ?string, date: ?CarbonImmutable, id: ?string}  $analyse
     * @param  iterable<MoyenPaiement>  $moyens
     * @return array{libelle: string, etat: 'ok'|'ko'|'inconnu', detail: string}
     */
    private static function pointDestinataire(array $analyse, iterable $moyens): array
    {
        if ($analyse['numero'] !== null) {
            foreach ($moyens as $moyen) {
                if (self::memeNumero($analyse['numero'], (string) $moyen->numero)) {
                    return self::point('Destinataire', 'ok', 'Numéro de la paroisse ('.$moyen->numero.')');
                }
            }

            return self::point('Destinataire', 'ko', 'Envoyé au '.$analyse['numero'].', qui n’est pas un numéro de la paroisse');
        }

        if ($analyse['destinataire'] !== null) {
            $nom = self::nomNormalise($analyse['destinataire']);

            foreach ($moyens as $moyen) {
                $titulaire = self::nomNormalise((string) $moyen->titulaire);

                if ($titulaire !== '' && (str_contains($nom, $titulaire) || str_contains($titulaire, $nom))) {
                    return self::point('Destinataire', 'ok', 'Compte marchand de la paroisse ('.$analyse['destinataire'].')');
                }
            }

            return self::point('Destinataire', 'ko', 'Payé à « '.$analyse['destinataire'].' », qui ne correspond à aucun compte de la paroisse');
        }

        return self::point('Destinataire', 'inconnu', 'Destinataire introuvable dans le SMS');
    }

    /**
     * @return array{libelle: string, etat: 'ok'|'ko'|'inconnu', detail: string}
     */
    private static function pointDate(?CarbonImmutable $date, CarbonImmutable $soumisLe): array
    {
        if ($date === null) {
            return self::point('Date', 'inconnu', 'Date absente du SMS');
        }

        $libelle = 'Payé le '.$date->format('d/m/Y à H:i');

        if ($date->greaterThan($soumisLe->addHour())) {
            return self::point('Date', 'ko', $libelle.', après l’envoi de la preuve');
        }

        return $date->lessThan($soumisLe->subDays(self::JOURS_MAX))
            ? self::point('Date', 'ko', $libelle.', plus de '.self::JOURS_MAX.' jours avant l’envoi de la preuve')
            : self::point('Date', 'ok', $libelle);
    }

    /**
     * @return array{libelle: string, etat: 'ok'|'ko'|'inconnu', detail: string}
     */
    private static function pointIdentifiant(?string $id, ?string $reference): array
    {
        if ($id === null) {
            return self::point('N° de transaction', 'inconnu', 'Introuvable dans le SMS');
        }

        if ($reference === null || $reference === '') {
            return self::point('N° de transaction', 'ok', $id);
        }

        return PreuvePaiement::normaliserReference($reference) === $id
            ? self::point('N° de transaction', 'ok', $id.', identique au numéro saisi')
            : self::point('N° de transaction', 'ko', 'SMS : '.$id.', saisi : '.$reference);
    }

    /**
     * @param  'ok'|'ko'|'inconnu'  $etat
     * @return array{libelle: string, etat: 'ok'|'ko'|'inconnu', detail: string}
     */
    private static function point(string $libelle, string $etat, string $detail): array
    {
        return ['libelle' => $libelle, 'etat' => $etat, 'detail' => $detail];
    }

    private static function date(string $texte): ?CarbonImmutable
    {
        try {
            if (preg_match('/(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2}(?::\d{2})?)/', $texte, $m) === 1) {
                return CarbonImmutable::parse($m[1].' '.$m[2], 'Africa/Porto-Novo');
            }

            if (preg_match('#(\d{2})/(\d{2})/(\d{4})\s+(?:à\s+)?(\d{2}:\d{2}(?::\d{2})?)#u', $texte, $m) === 1) {
                return CarbonImmutable::parse("{$m[3]}-{$m[2]}-{$m[1]} {$m[4]}", 'Africa/Porto-Novo');
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    private static function memeNumero(string $a, string $b): bool
    {
        $a = self::chiffres($a);
        $b = self::chiffres($b);

        return strlen($a) >= 8 && strlen($b) >= 8 && substr($a, -8) === substr($b, -8);
    }

    private static function chiffres(string $valeur): string
    {
        return (string) preg_replace('/\D+/', '', $valeur);
    }

    private static function entier(string $valeur): ?int
    {
        $chiffres = self::chiffres($valeur);

        return $chiffres === '' ? null : (int) $chiffres;
    }

    private static function nomNormalise(string $nom): string
    {
        return trim((string) preg_replace('/[^A-Z0-9]+/', ' ', strtoupper(Str::ascii($nom))));
    }

    private static function fcfa(int $montant): string
    {
        return number_format($montant, 0, ',', ' ').' FCFA';
    }
}
