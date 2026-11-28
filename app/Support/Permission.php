<?php

namespace App\Support;

enum Permission: string
{
    case AnnoncesGerer = 'annonces.gerer';
    case HorairesGerer = 'horaires.gerer';
    case IntentionsGerer = 'intentions.gerer';
    case QuetesGerer = 'quetes.gerer';
    case SacrementsGerer = 'sacrements.gerer';
    case LiturgieGerer = 'liturgie.gerer';
    case MessagesLire = 'messages.lire';
    case RendezVousGerer = 'rendezvous.gerer';
    case TypesMesseGerer = 'types.messe.gerer';
    case DonsGerer = 'dons.gerer';
    case FinancesVoir = 'finances.voir';
    case ParoisseParametrer = 'paroisse.parametrer';
    case JournalVoir = 'journal.voir';
    case AvisModerer = 'avis.moderer';

    /** Nom lisible, affiché à la personne à qui il manque cette permission. */
    public function libelle(): string
    {
        return match ($this) {
            self::AnnoncesGerer => 'Annonces',
            self::HorairesGerer => 'Horaires',
            self::IntentionsGerer => 'Demandes de messe',
            self::QuetesGerer => 'Quêtes',
            self::SacrementsGerer => 'Sacrements',
            self::LiturgieGerer => 'Liturgie',
            self::MessagesLire => 'Messages privés',
            self::RendezVousGerer => 'Rendez-vous',
            self::TypesMesseGerer => 'Types de messe',
            self::DonsGerer => 'Dons',
            self::FinancesVoir => 'Voir les finances',
            self::ParoisseParametrer => 'Réglages de la paroisse',
            self::JournalVoir => 'Journal d’activité',
            self::AvisModerer => 'Avis',
        };
    }

    /** Permission qui ouvre une page de l'espace équipe, d'après le nom de sa route. */
    public static function pourRoute(?string $nomDeRoute): ?self
    {
        $prefixes = [
            'admin.annonces.' => self::AnnoncesGerer,
            'admin.horaires.' => self::HorairesGerer,
            'admin.intentions.' => self::IntentionsGerer,
            'admin.paiements.' => self::IntentionsGerer,
            'admin.quetes.' => self::QuetesGerer,
            'admin.sacrements.' => self::SacrementsGerer,
            'admin.calendrier.' => self::LiturgieGerer,
            'admin.liturgie.' => self::LiturgieGerer,
            'admin.messagerie.' => self::MessagesLire,
            'admin.rendezvous.' => self::RendezVousGerer,
            'admin.creneaux.' => self::RendezVousGerer,
            'admin.types-messe.' => self::TypesMesseGerer,
            'admin.dons.' => self::DonsGerer,
            'admin.finances.' => self::FinancesVoir,
            'admin.paroisse.' => self::ParoisseParametrer,
            'admin.activites.' => self::JournalVoir,
            'admin.avis.' => self::AvisModerer,
        ];

        foreach ($prefixes as $prefixe => $permission) {
            if ($nomDeRoute !== null && str_starts_with($nomDeRoute, $prefixe)) {
                return $permission;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $permission): string => $permission->value,
            self::cases()
        );
    }

    /**
     * @return list<string>
     */
    public static function defaultForSecretariat(): array
    {
        return [
            self::AnnoncesGerer->value,
            self::HorairesGerer->value,
            self::IntentionsGerer->value,
        ];
    }
}
