# Synthèse — Phases 1 et 2

## Résultat

- Point de départ vérifié : 227 tests, 823 assertions.
- Résultat final de la phase 1 : 237 tests réussis, 920 assertions.
- Compilation Vue ciblée : 2 tests réussis.
- `npm run build` : réussi, 886 modules transformés.
- Migration SQLite fraîche : réussie.

## Annonces

- Ajout des champs `categorie`, `expire_le`, `archivee_le` et `responsable`.
- Ajout du statut calculé : brouillon, programmée, publiée, expirée ou archivée.
- Liste administrateur filtrable par statut et catégorie, avec pagination et archivage.
- Gestion des urgences : catégorie urgente épinglée automatiquement.
- Publication immédiate ou programmée.
- Page publique historique paginée et page de détail.
- Isolation inter-paroisses vérifiée sur les pages de détail.

## Horaires

- Ajout de `heure_fin`, `valide_du` et `valide_au`.
- Validation des plages de fin et périodes de validité.
- Affichage en plage sur l’administration et le public.
- Filtrage quotidien selon `Africa/Porto-Novo`.
- Prochaine messe gérée en cours ou à venir.

## Calendrier liturgique

- Classe pure `App\Support\LiturgicalCalendar`.
- Algorithme Meeus/Jones/Butcher pour Pâques.
- Périodes, couleurs et changements liturgiques calculés côté serveur.
- Couleurs exceptionnelles stockées par paroisse avec contrainte unique paroisse/date.
- Page administrateur simple pour ajouter ou supprimer une couleur exceptionnelle.
- Permission `liturgie.gerer` ajoutée à la source unique des permissions.

## Cache

- Clé publique portée à `v3`.
- Les horaires et annonces restent des tableaux PHP simples.
- `server_time` et `prochaine_messe` restent calculés à chaque requête.
- Les annonces programmées deviennent visibles après leur heure sans invalidation explicite.
- Le cache est invalidé sur les créations, modifications et suppressions d’annonces et d’horaires.

## Fichiers principaux modifiés

- `app/Support/AnnouncementCategory.php`
- `app/Support/LiturgicalCalendar.php`
- `app/Support/Permission.php`
- `app/Models/Annonce.php`
- `app/Models/Horaire.php`
- `app/Models/CouleurExceptionnelle.php`
- `app/Http/Controllers/PublicParoisseController.php`
- `app/Http/Controllers/Admin/AnnonceController.php`
- `app/Http/Controllers/Admin/HoraireController.php`
- `app/Http/Controllers/Admin/LiturgieController.php`
- `app/Policies/CouleurExceptionnellePolicy.php`
- `app/Http/Requests/Admin/Annonce/StoreAnnonceRequest.php`
- `app/Http/Requests/Admin/Annonce/UpdateAnnonceRequest.php`
- `app/Http/Requests/Admin/Horaire/StoreHoraireRequest.php`
- `app/Http/Requests/Admin/Horaire/UpdateHoraireRequest.php`
- `database/migrations/2026_11_18_094652_add_phase1_fields_to_annonces_table.php`
- `database/migrations/2026_11_18_094706_add_phase1_fields_to_horaires_table.php`
- `database/migrations/2026_11_18_094711_create_couleurs_exceptionnelles_table.php`
- `database/migrations/2026_11_18_095943_add_phase1_permissions_to_existing_secretariats.php`
- `resources/js/Pages/Admin/Annonces/Index.vue`
- `resources/js/Pages/Admin/Annonces/Form.vue`
- `resources/js/Pages/Admin/Horaires/Index.vue`
- `resources/js/Pages/Admin/Liturgie/Index.vue`
- `resources/js/Pages/Public/Paroisse.vue`
- `resources/js/Pages/Public/Annonces/Index.vue`
- `resources/js/Pages/Public/Annonces/Show.vue`
- `tests/Unit/LiturgicalCalendarTest.php`
- `tests/Feature/Phase1PublicAndAdminTest.php`

## Tailles JavaScript

- Avant : application principale 344.16 kB / 119.61 kB gzippé.
- Après : application principale 344.51 kB / 119.71 kB gzippé.
- Page publique avant : 10.61 kB / 3.68 kB gzippé.
- Page publique après : 11.91 kB / 4.09 kB gzippé.
- Hausse gzip de la page publique : 0.41 kB.

## Vérifications manuelles

Ouvrir la console du navigateur et vérifier :

1. `/admin/annonces`
   - créer une annonce urgente ;
   - vérifier qu’elle est épinglée automatiquement ;
   - vérifier les filtres brouillon, programmée, publiée, expirée et archivée ;
   - archiver puis désarchiver une annonce.
2. `/admin/annonces/create`
   - vérifier catégorie, publication immédiate ou programmée, date de fin, responsable et notification.
3. `/admin/horaires`
   - créer une messe avec heure de début, heure de fin et période de validité ;
   - vérifier le refus d’une fin antérieure au début ou d’une période incohérente.
4. `/admin/liturgie`
   - ajouter une couleur exceptionnelle pour aujourd’hui ;
   - vérifier qu’elle apparaît prioritaire sur la page publique.
5. `/p/{slug}`
   - vérifier l’affichage des urgences en tête ;
   - vérifier les plages horaires ;
   - vérifier « en cours jusqu’à HH:MM » ou le compte à rebours ;
   - vérifier le bandeau liturgique avec texte et couleur.
6. `/p/{slug}/annonces`
   - tester le filtre de catégorie ;
   - ouvrir une annonce détaillée ;
   - vérifier qu’une annonce expirée, brouillon, programmée ou archivée reste inaccessible.
7. Créer une annonce comme secrétaire sans `intentions.gerer` ou `liturgie.gerer` si nécessaire, puis tenter `/admin/liturgie` : accès refusé.

## Non vérifié

- La console du navigateur et les pages visuelles n’ont pas été ouvertes par l’assistant.
- Les tests automatisés Vue ne font que compiler les pages demandées ; aucune vérification visuelle réelle n’a été faite.

## Phase 2 — ÉTAPE A (terminée)

### Résultat

- Tests ciblés : 9 tests réussis, 47 assertions (`php artisan test --compact --filter=Phase2IsolationParoissesTest`).
- Suite complète : 246 tests réussis, 967 assertions (237 tests avant cette étape).
- Pint : aucun écart sur les fichiers PHP modifiés.
- Migrations validées par `RefreshDatabase` sur une base SQLite fraîche.
- Périmètre strictement limité à l’ÉTAPE A : aucune route, aucun contrôleur, aucun formulaire Vue, aucune transition de statut, aucun rate limiting, aucune purge, aucun WhatsApp et aucune feuille d’impression.

### Isolation inter-paroisses

- `intentions_messe` et `messages_prives` utilisent le trait `BelongsToParoisse` : scope global en lecture, attribution automatique de `paroisse_id` à la création, refus d’une paroisse étrangère, et `forParoisse()` pour les accès publics.
- Les policies `IntentionMessePolicy` et `MessagePrivePolicy` vérifient la paroisse avant la permission et sont enregistrées dans `AppServiceProvider`.
- Une ressource d’une autre paroisse est introuvable (`find()` null, `findOrFail()` en `ModelNotFoundException`, soit un 404 une fois les contrôleurs ajoutés) et toute action de policy est refusée.

### Permissions

- `intentions.gerer` et `messages.lire` étaient déjà présents dans `App\Support\Permission` (source unique de vérité) ; aucune modification n’était nécessaire.
- Nouveau secrétaire : `annonces.gerer`, `horaires.gerer`, `intentions.gerer` — jamais `messages.lire` par défaut.
- Admin et super_admin disposent de toutes les permissions via `User::hasPermission()`.
- `messages.lire` n’est jamais attribué aux secrétaires existants par la migration de backfill.
- Migration `2026_11_18_105857_add_intentions_gerer_to_existing_secretariats.php` : n'ajoute que `intentions.gerer` aux secrétaires existants ; elle est idempotente et n'introduit aucun doublon avec la migration équivalente de phase 1 `2026_11_18_095943_add_phase1_permissions_to_existing_secretariats.php`.
- `down()` volontairement vide pour cette migration de données : on ne sait pas quels secrétaires avaient déjà `intentions.gerer` avant son exécution ; ne rien faire évite de retirer la permission à tort.

### Données

- `intentions_messe` : `code_suivi` unique de 10 caractères, index `(paroisse_id, statut, created_at)`, relations vers `horaires` (demande et programmation), `users` (`traitee_par`) et `paroisse`.
- `messages_prives` : aucun stockage d’IP, `lu_par` nullable, index `(paroisse_id, statut)` pour les futurs filtres admin.
- Le contenu d’un message ne doit apparaître nulle part ailleurs (page publique, cache, logs, notifications).

### Paiement futur — emplacement prévu (rien implémenté)

Le statut de paiement s’ajoutera :

1. dans une nouvelle migration dédiée sur `intentions_messe`, avec une colonne de statut distincte du statut pastoral (par exemple `non_requis`, `en_attente`, `paye`, `echoue`) et, si le besoin se confirme, une référence de transaction et une date de paiement ;
2. dans une constante séparée de `App\Models\IntentionMesse` — `STATUTS` doit continuer à décrire uniquement `recue`, `confirmee`, `programmee`, `celebree`, `refusee`, `annulee` ;
3. dans la future page de suivi public : afficher au plus le libellé du statut de paiement, jamais de données bancaires ;
4. dans les futures transitions admin : le paiement ne doit pas modifier les transitions pastorales définies au §2.1.

### Fichiers créés

- `database/migrations/2026_11_18_105856_create_intentions_messe_table.php`
- `database/migrations/2026_11_18_105857_add_intentions_gerer_to_existing_secretariats.php`
- `database/migrations/2026_11_18_105858_create_messages_prives_table.php`
- `app/Models/IntentionMesse.php`
- `app/Models/MessagePrive.php`
- `app/Policies/IntentionMessePolicy.php`
- `app/Policies/MessagePrivePolicy.php`
- `tests/Feature/Phase2IsolationParoissesTest.php`

### Fichiers modifiés

- `app/Providers/AppServiceProvider.php`
- `SYNTHESE.md`

## Phase 2 — B1a (terminée)

### Fondations du formulaire public

- Routes publiques `paroisse.intentions.nouvelle` et `paroisse.intentions.store`.
- `App\Support\IntentionCode` : alphabet sans ambiguïté `23456789ABCDEFGHJKMNPQRSTUVWXYZ`, code de 10 caractères généré avec `random_int()`, unicité garantie par `generateUnique()`.
- `App\Support\PublicFormToken` : HMAC-SHA256 avec `config('app.key')`, délai minimal de 3 secondes, expiration après 30 minutes.
- `StoreIntentionRequest` : nom (100), téléphone facultatif (30, format contrôlé), type parmi les cinq valeurs de `IntentionMesse::TYPES`, intention (300), date aujourd’hui ou future en `Africa/Porto-Novo`, horaire limité aux messes actives de la paroisse, honeypot `reference_colis`, jeton signé.
- `PublicIntentionController::create/store/confirmation` : création en statut `recue`, code transmis en flash de session à usage unique, jamais dans l’URL.
- `PublicParoisseResource` expose `slug`, ce qui corrige la génération d’URL Ziggy depuis les pages publiques.

### Fichiers B1a

Créés :

- `app/Support/IntentionCode.php`
- `app/Support/PublicFormToken.php`
- `app/Http/Requests/Public/StoreIntentionRequest.php`
- `app/Http/Controllers/PublicIntentionController.php`

Modifiés :

- `routes/web.php`
- `app/Http/Resources/PublicParoisseResource.php`

## Phase 2 — B1b (terminée)

### Suivi, anti-spam et confidentialité

- Routes `paroisse.intentions.suivi` (GET) et `paroisse.intentions.suivi.rechercher` (POST).
- `SuivreIntentionRequest` : code normalisé, honeypot, jeton signé, messages français.
- Le suivi n’expose que `statut`, `date_programmee`, `heure_programmee` et `motif_refus`. Ni nom, ni téléphone, ni texte de l’intention ne sont renvoyés.
- Un code inconnu et un code d’une autre paroisse produisent le même message neutre : « Aucune demande ne correspond à ce code pour cette paroisse. »
- Rate limiters nommés par IP : 5 demandes par heure et 10 suivis par 10 minutes. Les erreurs sont en français.
- Aucune IP n’est stockée. Le journal local des requêtes lentes ne contient plus les valeurs liées, seulement leur nombre.
- `TrustProxies` est absent : `$request->ip()` utilise `REMOTE_ADDR`. Derrière un proxy, le rate limiting peut être partagé entre plusieurs visiteurs ; `.env` n’a pas été modifié.

### Fichiers B1b

Créés :

- `app/Http/Requests/Public/SuivreIntentionRequest.php`

Modifiés :

- `app/Http/Controllers/PublicIntentionController.php`
- `bootstrap/app.php`
- `app/Providers/AppServiceProvider.php`
- `routes/web.php`

## Phase 2 — B1c (terminée)

### Tests et contrôle final du backend

- 28 tests ciblés réussis, 489 assertions.
- Suite complète à la clôture du backend : 275 tests réussis, 1 467 assertions.
- Pint : aucun écart.
- Contrôle des versions et des modules PHP : aucune dépendance ajoutée, `.env` intact.

### Fichiers B1c

- `tests/Feature/Phase2IntentionsPubliquesTest.php`

## Phase 2 — B2 (terminée)

### Pages publiques des demandes de messe

- `Public/Intentions/Nouvelle` : formulaire complet (nom, téléphone facultatif, type, intention avec compteur de 300 caractères, date souhaitée, messe souhaitée), texte de confidentialité, honeypot et jeton signé.
- `Public/Intentions/Confirmation` : code affiché en grand une seule fois, bouton de copie avec repli sans API presse-papiers, conseil de noter ou de capturer le code, liens vers le suivi et la paroisse.
- `Public/Intentions/Suivi` : formulaire en POST, statut en français, date et heure programmées, motif de refus, message neutre identique pour un code inconnu ou étranger, note de confidentialité.
- La page publique `/p/{slug}` propose désormais deux accès : « Demander une messe » et « Suivre ma demande ».
- Aucun `v-html` dans les trois pages ; les informations personnelles ne sont jamais rendues sur l’écran de suivi.
- Le code de confirmation provient d’un `pull()` de session : il disparaît au second chargement et redirige vers le formulaire.

### Tests de rendu Vue

- Les tests existants dans `tests/Frontend/InputRendering.test.mjs` couvrent déjà les trois pages : compilation SFC et contrôles anti-spam des formulaires.
- Vérifications ajoutées : `reference_colis` avec `autocomplete="off"`, `tabindex="-1"` et `aria-hidden="true"`, champ caché `form_token`, texte brut via `{{ }}`, absence de `v-html`, et confirmation ne rendant le code qu’une seule fois.
- Résultat : 3 tests réussis, 0 échec.

### Résultat B2

- Tests PHP ciblés : 28 tests réussis, 489 assertions.
- Suite complète à la clôture de B2 : 275 tests réussis, 1 467 assertions.
- Suite complète relancée après l’ajout de fichiers hors périmètre : 287 tests réussis, 1 674 assertions, 0 échec.
- `npm run build` : réussi, 894 modules transformés.
- Pint : `--dirty` indisponible sans dépôt Git ; exécution complète réussie, un seul fichier PHP hors B2 (`tests/Feature/Phase2AdminIntentionsTest.php`) reformatté.

### Tailles JavaScript (B2, gzip)

- Application principale : 115.71 kB → 115.83 kB (+0.12 kB).
- Page publique de la paroisse : 3.99 kB → 4.29 kB (+0.30 kB).
- Hausse du JavaScript de la page publique : +0.42 kB gzip, très en dessous de la limite de 10 kB.
- Nouveaux écrans chargés à la demande : Nouvelle 2.34 kB, Confirmation 1.66 kB, Suivi 3.00 kB gzip.
- Feuille de style principale : 11.08 kB → 11.41 kB gzip (+0.33 kB).
- Le build actuel, qui inclut les pages admin ajoutées après B2, affiche : application principale 120.00 kB, page paroisse 4.39 kB, Nouvelle 2.40 kB, Confirmation 1.70 kB, Suivi 3.08 kB, CSS 11.81 kB gzip. Cet écart ne relève pas de B2.

### Import dynamique

- `resources/js/app.js` utilise `resolvePageComponent` avec `import.meta.glob('./Pages/**/*.vue')` sans `eager` : les pages sont bien importées dynamiquement.
- Le build génère des chunks séparés `Nouvelle`, `Confirmation`, `Suivi` et `Paroisse`, confirmant le chargement à la demande.

### Vérifications manuelles demandées par l’utilisateur

1. `/p/{slug}` : vérifier la nouvelle section « Demander une messe » et ses deux boutons sur mobile.
2. `/p/{slug}/intentions/nouvelle` :
   - envoyer un formulaire vide et vérifier les messages en français ;
   - saisir plus de 300 caractères dans l’intention et vérifier la limite ;
   - choisir une date passée : elle doit être refusée ou inaccessible ;
   - vérifier que la liste des messes ne contient que les messes de la paroisse ;
   - envoyer une demande valide et vérifier l’arrivée sur la confirmation.
3. Confirmation :
   - vérifier que le code est lisible en grand et que le bouton « Copier le code » fonctionne ;
   - vérifier que le code n’apparaît pas dans l’URL ;
   - recharger la page : elle doit revenir au formulaire ;
   - noter le code, puis quitter la page.
4. `/p/{slug}/intentions/suivi` :
   - saisir le code en minuscules : le résultat doit s’afficher ;
   - vérifier que seuls le statut, la date, l’heure et le motif de refus apparaissent ;
   - saisir un code inconnu et un code d’une autre paroisse : même message neutre ;
   - enchaîner plus de 10 tentatives : message de limitation en français.
5. Sur téléphone : vérifier les zones tactiles de 44 px, la lisibilité du code et le clavier du champ de suivi.

### Non vérifié en B2

- L’interface n’a pas été ouverte dans un navigateur par l’assistant.
- Les tests Vue compilent les pages et contrôlent la présence des protections ; ils ne remplacent pas un essai réel du parcours.

### Périmètre

- Les fichiers d’administration des intentions de messe et leur test ont été créés après la clôture de B2 ; ils ne font pas partie de cette étape et ne doivent pas être enchaînés ici.

## Phase 2 — Audit de l’administration des intentions (vérification, sans nouvelle fonctionnalité)

### Résultat

- Tests ciblés : 13 tests réussis, 222 assertions (`php artisan test --compact tests/Feature/Phase2AdminIntentionsTest.php`).
- Suite complète : 288 tests réussis, 1 689 assertions, 0 échec.
- Pint : aucun écart (`vendor/bin/pint --format agent`).
- `npm run build` : réussi, 894 modules transformés.
- Aucune modification du code de production : seules 3 confirmations de test ont été ajoutées (détail §« Ajouts de tests »).

### 1. Matrice des transitions autorisées

Source : `App\Models\IntentionMesse::TRANSITIONS` ; contrôle serveur par `Rule::in($intention->transitionsDisponibles())` dans `TransitionIntentionRequest`.

| Statut courant | Transitions autorisées |
| --- | --- |
| `recue` | `confirmee`, `programmee`, `refusee`, `annulee` |
| `confirmee` | `programmee`, `refusee`, `annulee` |
| `programmee` | `celebree`, `annulee` |
| `celebree` | aucune (terminal) |
| `refusee` | aucune (terminal) |
| `annulee` | aucune (terminal) |

Confirmé par tests : chaîne valide `recue → confirmee → programmee → celebree` appliquée ; `celebree → refusee` et `celebree → annulee` refusés ; transition invalide `refusee → confirmee` refusée (`assertSessionHasErrors('statut')` et statut inchangé).

### 2. Permissions

- Secrétaire sans `intentions.gerer` : 403 sur l’index, le détail, la feuille et le PATCH de statut (policy + `authorize()` du FormRequest).
- Admin de la paroisse A sur une demande de la paroisse B : 404 (route model binding filtré par le scope global `BelongsToParoisse`).
- `super_admin` : traité comme prévu — accès confirmé par test sur l’index (2 demandes de deux paroisses visibles) et le détail d’une autre paroisse (200). `IntentionMessePolicy` renvoie `true`, le scope global ne filtre pas et le middleware `paroisse.isolation` le laisse passer.

### 3. Isolation inter-paroisses

- Liste : scope global `BelongsToParoisse` + filtres statut/date.
- Détail : route model binding + policy → 404 pour une demande étrangère.
- Feuille imprimable : scope global, regroupement par messe/date ; test étendu avec une demande programmée d’une autre paroisse absente du rendu.
- Compteur du menu : `ShareInertiaData`, requête `where('paroisse_id', $user->paroisse_id)` et `0` sans permission.

### 4. Lien WhatsApp

- Présent uniquement si un téléphone est renseigné (`whatsapp_url` nul côté contrôleur, `v-if` dans `Show.vue`).
- Numéro nettoyé par `preg_replace('/\D+/', '', ...)` : `+229 01 23 45 67 89` → `2290123456789`.
- Texte encodé avec `rawurlencode()` (nom, code de suivi et paroisse) ; test vérifie le préfixe `https://wa.me/`, le code encodé et l’absence de lien sans téléphone.

### 5. Commande `intentions:purger`

- Critères : statut dans `celebree`, `refusee`, `annulee` **et** `updated_at <= maintenant - 90 jours` (`config('paroisses.intentions.purge_apres_jours')`).
- Action : `nom_demandeur = 'Demandeur anonymisé'`, `telephone = null` ; `type` et `statut` conservés ; idempotente (`updateQuietly` + condition nom/téléphone).
- Laisse intactes : demande célébrée récente, demande `recue` ancienne, demande `programmee` ancienne.
- Scheduler : `Schedule::command('intentions:purger')->dailyAt('03:00')` dans `routes/console.php`.
- Log : uniquement le nombre de demandes anonymisées.

### 6. Logs

- Aucun nom, téléphone ni contenu d’intention journalisés : commande (comptage seul), contrôleur public (`sql_state` seul), `DB::listen` local (SQL + nombre de bindings, jamais les valeurs).
- Test dédié avec `TestHandler` vérifie l’absence des valeurs secrètes après une transition et une purge.

### Ajouts de tests (uniquement, aucun code de production modifié)

- `test_invalid_transitions_are_rejected` : ajout du cas `celebree → annulee` refusé.
- `test_super_admin_can_view_intentions_of_any_parish` : nouveau test.
- `test_printable_sheet_groups_programmed_intentions_by_mass_and_date` : ajout d’une demande programmée d’une autre paroisse, absente du rendu.

### Checklist de vérifications manuelles (à exécuter par l’utilisateur)

1. `/admin/intentions` : filtrer par statut et par date ; vérifier que seules les demandes de la paroisse apparaissent et que le compteur « nouvelles » correspond.
2. Ouvrir une demande : vérifier nom, téléphone, type, texte de l’intention et statut affichés.
3. Enchaîner `recue → confirmee → programmee` (date + messe de la paroisse) puis `celebree` ; vérifier le refus de `celebree → refusee` et `celebree → annulee`.
4. Tenter un refus sans motif (message en français) et avec un motif de plus de 200 caractères (refusé).
5. `/admin/intentions/feuille?date=AAAA-MM-JJ` : vérifier le regroupement par messe et l’absence d’une demande programmée d’une autre paroisse.
6. Sur une demande avec téléphone : vérifier le lien WhatsApp, le numéro nettoyé et le texte encodé dans l’URL ; vérifier son absence sans téléphone.
7. Comme secrétaire sans `intentions.gerer` : 403 sur les 4 endpoints ; comme admin A : 404 sur une demande de B ; comme `super_admin` : accès aux demandes des deux paroisses.
8. Lancer `php artisan intentions:purger` : vérifier le nombre affiché, l’anonymisation ciblée et la conservation de `type`/`statut`.
9. Vérifier `php artisan schedule:list` : `intentions:purger` présent chaque jour à 03:00.
10. Consulter les logs après une transition et une purge : aucun nom, téléphone ni texte d’intention.

### Correctif navigation signalé par l’utilisateur

- Après connexion, l’utilisateur atterrit sur `/dashboard`, qui utilise `AuthenticatedLayout` (layout Breeze). Ce menu ne contenait que Dashboard, Annonces, Horaires et Paramètres : le lien vers les demandes de messe manquait, alors qu’il n’existe que dans `AdminLayout` (pages `/admin/*`).
- Ajout d’un lien « Demandes de messe » vers `route('admin.intentions.index')` dans les deux menus (desktop et mobile) de `resources/js/Layouts/AuthenticatedLayout.vue`, conditionné à `super_admin` ou à la permission `intentions.gerer`. Les liens d’administration sont désormais aussi visibles pour un `super_admin` sans paroisse.
- Aucun contrôleur, test PHP ou code de production modifié. `npm run build` : réussi, 894 modules transformés.
- Données réelles présentes au moment du contrôle : 1 seule demande, rattachée à la paroisse id 4 (admin correspondant : utilisateur id 13). Une demande d’une autre paroisse n’est donc pas visible, conformément à l’isolation.

### Création des secrétaires et retrait du dashboard Breeze

- Constat : `TeamController`, ses FormRequests, les routes et le menu « Équipe » existaient, mais le composant `Admin/Equipe/Index.vue` était absent. Le lien menait donc à une page introuvable : l’admin ne pouvait pas créer de secrétaire.
- Parcours rendu possible : admin → `/admin/equipe` → « Ajouter un membre » (nom, e-mail, rôle *Secrétaire*, permissions cochées ; valeurs par défaut `annonces.gerer`, `horaires.gerer`, `intentions.gerer`). Le mot de passe temporaire est affiché une seule fois après création ou réinitialisation et doit être changé à la première connexion. Le `super_admin` peut en plus choisir la paroisse. Le contrôleur et la source unique des permissions n’ont pas été modifiés.
- Retrait du dashboard Breeze : la route nommée `dashboard` pointe désormais vers `DashboardController@index` (page `Admin/Dashboard`), le composant `resources/js/Pages/Dashboard.vue` est supprimé, et les liens de `AdminLayout.vue` et `Welcome.vue` pointent vers `admin.dashboard`. Les contrôleurs d’authentification et leurs redirections restent inchangés, donc les tests de redirection restent valides.
- Vérifications : Pint sans écart ; `npm run build` réussi (894 modules) ; suite complète 288 tests réussis, 1 689 assertions. Un premier passage a échoué sur `Phase1PublicAndAdminTest::test_public_category_filter_and_detail_isolate_between_paroisses` (cache public figé entre tests), test passé isolément puis suite intégralement verte au second lancement sans modification : instabilité à surveiller, non liée à ces changements.

### Correction du menu et de la déconnexion admin

- Cause du menu incomplet : dans `AdminLayout.vue`, la fonction `navItems` contenait un `return [...]` prématuré. Les blocs `items.push()` suivants (Intentions, Liturgie, Équipe, Réglages) étaient donc inatteignables : seul « Accueil / Annonces / Horaires » s’affichait. Le bloc « Paroisses » du super_admin était lui aussi une variable locale jamais retournée.
- Correction : `const items = [...]` puis tous les `items.push()` avant un `return items` unique ; « Paroisses » est ajouté au tableau pour un `super_admin` sans paroisse.
- Déconnexion : le lien n’existait que dans le menu utilisateur de la barre latérale desktop. Ajout d’un bouton de déconnexion dans l’en-tête mobile (icône + `aria-label`), avec `router.post(route('logout'))`.
- Mobile : barre d’onglets inférieure rendue défilable horizontalement (`overflow-x-auto`, `min-w-max`, libellés `whitespace-nowrap`) pour que les 7 entrées restent accessibles à 360 px.
- `npm run build` : réussi, 894 modules transformés. Aucun test PHP modifié.

### Correction du crash du tableau de bord et de la redirection

- Erreur signalée : `Dashboard.vue:105 TypeError: Cannot read properties of null (reading 'slug')`. Le bouton « Voir le site public » utilisait `$page.props.paroisse.slug` alors que `paroisse` est `null` pour un compte sans paroisse rattachée (super_admin notamment). Le bouton est désormais conditionné par `v-if="$page.props.paroisse"`.
- Redirection après connexion : les contrôleurs `Auth` redirigent maintenant vers `route('admin.dashboard')` (`/admin/dashboard`). L’ancienne URL `/dashboard` conserve une redirection 302 vers le tableau de bord admin pour les favoris ; la page Breeze n’existe plus.
- Tests mis à jour en conséquence (Authentification, vérification d’e-mail, mot de passe forcé, partage Inertia). Le test « admin sans paroisse » utilise désormais `profile.edit`, car le middleware `paroisse.isolation` refuse légitimement l’accès à `/admin/*` à un utilisateur sans paroisse.
- Vérifications : Pint sans écart ; suite complète 288 tests réussis, 1 689 assertions ; `npm run build` réussi, 894 modules transformés.

### Déconnexion et première connexion du secrétaire

- Déconnexion : ajout d’un bouton « Déconnexion » **visible** dans le pied de la barre latérale admin, en plus du menu déroulant du profil et du bouton icône de l’en-tête mobile.
- Blocage du secrétaire : `RequiredPasswordChangeController::edit()` rendait `Auth/ChangePassword`, mais ce composant Vue n’existait pas — le secrétaire restait donc sur un écran vide au premier login (`must_change_password = true`). Page créée : nouveau mot de passe (12 caractères minimum) + confirmation, message en français et lien « Se déconnecter ». Le changement volontaire reste disponible dans **Profil** (`UpdatePasswordForm` existant).
- Tableau de bord : grille de statistiques passée de 4 colonnes dès `md` à 2 colonnes sur mobile puis 4 sur `lg`.
- Vérifications : Pint sans écart ; suite complète 288 tests réussis, 1 689 assertions ; `npm run build` réussi, 895 modules transformés (chunk `ChangePassword` généré).

### Direction visuelle proposée (à valider avant application large)

- Constat : les composants UI existants (crème, spirituel, or, coins arrondis, mode sombre) sont cohérents ; les écarts viennent surtout des grilles trop denses sur tablette et de la barre d’onglets mobile.

1. Palette : fond crème chaud, une seule couleur d’accent par écran, or réservé aux actions et badges ; aucun dégradé.
2. Typographie : 16 px minimum, deux familles maximum, titres en serif humaniste, interligne généreux sur mobile.
3. Cartes : une colonne sous 640 px, deux colonnes à partir de `sm`, trois ou quatre sur grand écran ; espacement par `gap`, zones tactiles de 44 px, ombres légères, dark mode conservé.

Aucune nouvelle dépendance, mouvement CSS uniquement et `prefers-reduced-motion` respecté. En attente de validation de l’utilisateur pour appliquer au-delà des correctifs déjà faits.

### Application de la direction visuelle (validée par l’utilisateur)

- Composants : `Card` n’anime plus que `transform` au survol ; `Button` garantit 44 px de hauteur (`min-h-11`, 48 px en `lg`) ; `Input` et `Select` passent à `min-h-11` ; `PageHeader` titre responsive (24 → 30 px) et actions qui reviennent à la ligne ; `StatCard` aère ses paddings et son chiffre sur mobile.
- Pages : tableau de bord 2 colonnes mobile → 4 sur `lg` ; horaires 1 → 2 (`sm`) → 3 (`xl`) ; listes d’annonces et d’intentions 1 → 2 colonnes sur grand écran ; formulaires en 2 colonnes dès `sm` ; espacements harmonisés par `gap` au lieu de `mb`.
- Poids ajouté : CSS 11,85 → 11,89 kB gzip (+0,04 kB) ; JavaScript principal inchangé (120,02 kB gzip) ; aucune dépendance ajoutée. `prefers-reduced-motion` est déjà couvert globalement dans `resources/css/app.css`.
- `npm run build` : réussi, 895 modules transformés. Suite PHP inchangée : 288 tests réussis, 1 689 assertions.
- Contrôles à faire par l’utilisateur sur navigateur et téléphone : dashboard à 360 px (2 cartes par ligne, pas de débordement), listes d’annonces/horaires/intentions à 360 / 768 / 1280 px, boutons et champs d’au moins 44 px, actions du `PageHeader` qui ne se chevauchent pas, mode sombre, aperçu d’impression de la feuille.

### Non vérifié

- L’interface n’a pas été ouverte dans un navigateur par l’assistant ; la checklist ci-dessus reste à exécuter par l’utilisateur.

## Refonte visuelle A–F à partir des captures Dribbble (19 novembre 2026)

### Direction appliquée

- Adaptation, pas copie : fond crème chaud, titres en serif humaniste (`Georgia` via `fontFamily.display`, sans nouvelle dépendance), accent or réservé aux actions et badges, spirituel pour la navigation locale.
- Une seule idée visuelle forte par écran ; aucun dégradé ; cartes 1 colonne sur mobile, 2 à partir de `sm`, 3 sur grand écran ; espacements par `gap` ; cibles tactiles `min-h-11` conservées ; mode sombre conservé.
- Mouvements : uniquement les directives `v-motion` déjà présentes dans le projet, 400–500 ms, décalage maximum 5 éléments × 60 ms ; `prefers-reduced-motion` reste couvert globalement par `resources/css/app.css`.

### Écrans adaptés

- **A – Page paroisse** (`Public/Paroisse.vue`, `HeroSection.vue`) : hero éditorial crème avec grand titre sérif, sus-titre à point doré, carte flottante « prochaine messe », bandeau liturgique, grille d'annonces et bloc d'appel aux intentions. Aucune photo générique ajoutée.
- **B – Style éditorial/chaleureux** : typographie `display`, cartes aérées, liens « Lire » à flèche, colonnes latérales sur grand écran.
- **C – Prochaine messe et horaires** (`NextMassCard.vue`, `WeekSchedule.vue`) : carte avec pastille jour/heure, horaires regroupés par jour avec pastilles de temps ; ancre `#horaires` depuis le hero.
- **D – Formulaires publics** (`IntentionsNav.vue` nouveau, `Nouvelle.vue`, `Suivi.vue`, `Confirmation.vue`) : colonne éditoriale avec navigation et note de confidentialité sur grand écran, nav compacte sur mobile ; champs et logique anti-spam inchangés (honeypot, jeton signé, texte brut, aucun `v-html`).
- **E – Annonces** (`Public/Annonces/Index.vue`, `Show.vue`) : trois colonnes sur `xl` (navigation, fil d'annonces avec pastilles de date et filtres de catégorie, « À la une »), pagination « Précédent / Suivant » ajoutée, article en mise en page éditoriale. Le contrôleur transmet désormais la liste des catégories depuis `AnnouncementCategory` (source unique).
- **F – Administration** (`Admin/Dashboard.vue`, `StatCard.vue`, `PageHeader.vue`, `AdminLayout.vue`, `Admin/NavLink.vue`) : en-tête sérif avec sus-titre, cartes de stats à bordure supérieure colorée, prochaine messe mise en avant, navigation latérale avec repère doré sur l'élément actif. Aucune donnée fictive (pas de graphique inventé).

### Vérifications

- `npm run build` : réussi, 896 modules transformés.
- Suite PHP complète : 288 tests réussis, 1 689 assertions, 0 échec.
- `node --test tests/Frontend/InputRendering.test.mjs` : 3 tests réussis (dont compilation SFC et protections anti-spam).
- `vendor/bin/pint --dirty --format agent` : aucun écart.
- Contrôles HTTP sur le serveur de développement : `/`, `/p/{slug}`, `/p/{slug}/annonces`, `/p/{slug}/intentions/nouvelle`, `/p/{slug}/intentions/suivi` → 200 ; `/admin/dashboard` → redirection vers la connexion.

### Poids

- CSS principal : 11,89 → 12,41 kB gzip (+0,52 kB).
- JavaScript principal : 120,02 → 120,07 kB gzip (+0,05 kB).
- Chunk de la page paroisse : 4,39 → 5,41 kB gzip (+1,02 kB), dont les composants publics déplacés dans ce chunk.
- Aucune dépendance ajoutée (ni JS ni police).

### Contrôles à faire par l’utilisateur

- Page paroisse et annonces à 360 / 768 / 1280 px, modes clair et sombre ; lisibilité du titre sérif et des pastilles de date en plein soleil.
- Parcours intention : formulaire → confirmation (copie du code) → suivi, sur téléphone.
- Dashboard admin : cartes de stats sur 2 colonnes à 360 px, barre d'onglets mobile défilable, lien « Voir le site public » avec `target="_blank"`.

### Non vérifié

- Le rendu visuel n’a pas été ouvert dans un navigateur par l’assistant : les contrôles ci-dessus restent à exécuter par l’utilisateur.
- Les écrans G à la fin (authentification, profil, super-admin, feuille imprimable, pages d'administration secondaires) ne sont pas encore traités — voir la section suivante pour G/H/I.

## Refonte visuelle G–I (19 novembre 2026, suite)

### G — Feuille imprimable et liturgie

- `Admin/Intentions/Feuille.vue` : navigation par jour (veille / lendemain), sélecteur de date, bouton d'impression doré, pastille d'heure par messe, liste numérotée des intentions avec code de suivi et type, pied de page réservé à l'impression. CSS `@media print` : A4, marges 1,5 cm, aucun dégradé, fond blanc forcé, blocs non coupés (`break-inside-avoid`). Aucune donnée personnelle supplémentaire ajoutée au document.
- `Admin/Liturgie/Index.vue` : légende des six couleurs avec pastille **et libellé**, formulaire d'exception et liste des dates enregistrées réorganisés en deux cartes. La couleur n'est jamais seule.

### H — Authentification, profil et réglages

- `GuestLayout.vue` : écran splitté sur grand écran (panneau spirituel avec grand texte sérif et filigrane d'église, pas de photo générique) ; formulaire dans une carte arrondie sur le reste. Sur mobile, seul le panneau formulaire s'affiche avec un repère de marque.
- Composants Breeze restylés une fois pour toutes : `TextInput`, `PrimaryButton`, `InputLabel`, `Checkbox` passent en crème/spirituel, `min-h-11`, coins arrondis, mode sombre conservé.
- `Login`, `ForgotPassword`, `ResetPassword`, `ConfirmPassword`, `VerifyEmail` : textes traduits en français, titres sérif, messages et boutons cohérents. `ChangePassword` garde son parcours et reçoit le même en-tête.
- `Profile/Edit.vue` : bannière d'identité (initiale, nom, e-mail, rôle), carte « Informations personnelles », carte « Mot de passe », carte « Supprimer le compte ». Les trois partiels sont traduits en français sans modification de leur logique.
- `Admin/Paroisse/Edit.vue` : carte de synthèse avec nom, diocèse et lien vers le site public ; deux cartes « Identité & coordonnées » et « Couleur d'accent » avec aperçu. La liste des couleurs, la validation et l'enregistrement sont inchangés.

### I — Mobile d'abord (règle transversale, pas une page)

- Toutes les nouvelles grilles partent d'une colonne et n'ajoutent des colonnes qu'à partir de `sm` / `lg` / `xl` ; les zones tactiles restent à au moins 44 px (`min-h-11`) ; les liens de retour restent visibles sur mobile ; les colonnes latérales deviennent des navigation compactes ou disparaissent ; le mode sombre est conservé sur chaque écran.
- Aucune bibliothèque d'animation ajoutée ; le mouvement existant reste couvert par `prefers-reduced-motion`.

### Vérifications

- `npm run build` : réussi, 896 modules transformés.
- Suite PHP complète : 288 tests réussis, 1 689 assertions, 0 échec.
- `node --test tests/Frontend/InputRendering.test.mjs` : 3 tests réussis.
- Pint `--dirty` : aucun écart.
- HTTP : `/login`, `/forgot-password`, `/password/force`, `/` → 200.

### Poids

- CSS principal : 12,41 → 12,70 kB gzip (+0,29 kB) ; feuille d'impression 0,09 kB gzip.
- JavaScript principal : 120,07 kB gzip (inchangé).
- Chunk `Feuille` : 1,82 → 2,58 kB gzip (+0,76 kB) ; chunks d'authentification 0,8–1,5 kB gzip chacun.
- Aucune dépendance ajoutée.

### Contrôles à faire par l’utilisateur

- Feuille : choisir une date, naviguer au jour suivant, vérifier l'aperçu avant impression sur A4 et l'absence de coupure dans une messe.
- Connexion et mot de passe oublié sur téléphone : lisibilité du panneau, taille des champs, liens de retour.
- Profil et réglages à 360 / 768 / 1280 px, modes clair et sombre.

### Non vérifié

- Le rendu visuel n'a pas été ouvert dans un navigateur par l'assistant.
- Restent à traiter si tu le souhaites : `Super/Paroisses` (liste + création), `Admin/Equipe`, `Admin/Intentions/Index` et `Show`, `Admin/Annonces`, `Admin/Horaires` et la page `/` (`Welcome.vue`, encore template Laravel par défaut).

## Fonctionnalités transverses (19 novembre 2026)

### Décisions validées par l'utilisateur

- Images : logo + bannière par paroisse, une image par annonce, stockage local.
- Couleur : appliquée partout pour la paroisse concernée, sans affecter les autres.
- Journal : super-admin voit toutes les paroisses ; un admin voit seulement la sienne.
- QR code : génération par une bibliothèque PHP (accord donné).
- E-mail : liens de réinitialisation au mauvais domaine **et** e-mails non reçus.
- Avis anonymes : formulaire public avec modération par l'admin.

### Inscription

- `Auth/Register.vue` restylé et traduit (même direction que les autres pages d'authentification).
- La route `register` reste **commentée** dans `routes/auth.php` : aucun visiteur ne peut créer de compte, conformément à la règle du projet. Le composant est prêt si la fonctionnalité est réactivée plus tard.

### Images

- Migrations : `banniere_path` sur `paroisses`, `image_path` sur `annonces`. `logo_path` et `whatsapp_channel_url` existaient déjà.
- `UpdateParoisseRequest` valide logo (2 Mo) et bannière (5 Mo) en JPEG/PNG/WebP ; `StoreAnnonceRequest` / `UpdateAnnonceRequest` valident l'image d'annonce (5 Mo) et permettent de la supprimer.
- `ParoisseSettingsController` et `AnnonceController` enregistrent les fichiers sur le disque `public`, suppriment l'ancien fichier lors d'un remplacement, et journalisent la modification de paroisse.
- `php artisan storage:link` exécuté. Affichage : logo et bannière dans le hero public, image sur les cartes d'annonces et la page de détail. Aucune image générique ajoutée.
- Cache public : la charge utile contient désormais `image_url` pour les annonces ; les-clés restent `v3` mais la validation du cache exige la présence de `avis` (voir ci-dessous).

### Couleur par paroisse

- Nouvelles classes CSS `accent-solid`, `accent-text`, `accent-border`, `accent-soft` dérivées de `--accent` (`resources/css/app.css`).
- `--accent` est posé sur la page publique, les pages d'intention/annonces et le layout admin à partir de `paroisse.couleur_principale`. La ressource publique expose désormais cette couleur.
- Boutons primaires, pastilles d'horaires, carte de prochaine messe, active du menu admin et cartes de statistiques suivent la couleur de la paroisse. Le vert/or liturgique reste réservé aux indicateurs liturgiques.
- Deux paroisses distinctes avec deux couleurs différentes restent isolées : la couleur vient toujours des données de la paroisse affichée.

### Journal d'activité

- Table `activites` : paroisse, utilisateur, type d'action, type/id de la cible, date. **Aucun nom, téléphone, contenu ni IP** n'est stocké.
- `ActiviteObserver` enregistre les créations/modifications/suppressions d'annonces, horaires, intentions, couleurs exceptionnelles et utilisateurs, uniquement pour un utilisateur connecté et dans sa paroisse.
- `ActivitePolicy` : super-admin = toutes les paroisses ; admin = sa paroisse ; secrétaire = refus. Page `Admin/Activites/Index.vue` avec compteurs, dernières actions et liste des utilisateurs.

### E-mail et liens

- `.env.example` : `APP_NAME=Paroisses`, locale française, commentaire sur `APP_URL`, `FORCE_HTTPS`, variables SMTP vides et `MAIL_ENCRYPTION`.
- `config/app.php` : nouvelle clé `force_https` ; `AppServiceProvider` force le schéma HTTPS quand elle est active, afin que les liens de réinitialisation pointent vers le bon domaine.
- À faire par l'utilisateur (je n'ai pas touché `.env`) : renseigner `APP_URL`, `FORCE_HTTPS`, `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, puis `php artisan config:clear`.

### QR code et WhatsApp

- Dépendance PHP ajoutée avec accord : `bacon/bacon-qr-code` v3.0.0.
- `GET /admin/paroisse/qr-code` renvoie un SVG du lien `route('paroisse.show', $paroisse)` ; bouton d'aperçu et de téléchargement dans les réglages.
- Lien du groupe/chaîne WhatsApp validé (domaine WhatsApp uniquement) puis affiché en bouton sur la page publique.

### Avis anonymes

- Table `avis` : paroisse, message, statut (`en_attente`, `publie`, `rejete`), date de modération. Aucun identifiant d'utilisateur ni IP.
- Formulaire public : jeton horodaté signé (`PublicFormToken`), honeypot, 1 000 caractères max, texte brut, limite de 3 par heure par IP, messages en français.
- Modération admin : publier / rejeter / remettre en attente / supprimer. Les avis publiés apparaissent sur la page publique ; l'invalidation du cache est gérée par `AvisObserver`.
- `AvisPolicy` : admin de la paroisse ou super-admin uniquement.

### Vérifications

- Suite PHP : **295 tests réussis, 1 729 assertions**, 0 échec (dont 7 nouveaux tests dédiés).
- `npm run build` : réussi, 898 modules transformés.
- `node --test tests/Frontend/InputRendering.test.mjs` : 3 tests réussis.
- Pint `--dirty` : aucun écart.
- `php artisan storage:link` : lien créé.

### Poids

- CSS principal : 12,70 → 12,94 kB gzip (+0,24 kB).
- JavaScript principal : 120,07 → 120,14 kB gzip (+0,07 kB) ; chunk de la page paroisse 5,42 → 7,13 kB gzip (+1,71 kB).
- Une seule dépendance PHP ajoutée (QR), aucune dépendance JavaScript.

### Contrôles à faire par l'utilisateur

- Téléverser un logo, une bannière et une image d'annonce ; vérifier l'affichage sur la page publique et la suppression de l'ancienne image.
- Changer la couleur de deux paroisses différentes et vérifier que chacune garde la sienne (page publique et espace admin).
- Scanner le QR code téléchargé depuis les réglages ; tester le bouton WhatsApp.
- Remplir la configuration mail ci-dessus puis demander un lien de réinitialisation et vérifier le domaine du lien reçu.
- Envoyer un avis anonyme, le modérer, vérifier qu'il apparaît sur la page publique.

### Non vérifié

- Le rendu visuel n'a pas été ouvert dans un navigateur par l'assistant.
- L'envoi réel d'e-mails n'a pas été testé : la configuration SMTP reste à renseigner par l'utilisateur.

## Application installable, invitation par paroisse et Web Push (20 novembre 2026)

### Décisions validées par l'utilisateur

- Tout inclure dans la même étape : PWA installable, lien/QR d'invitation et notifications Web Push.
- Rattachement par **lien/QR d'invitation** : aucun code à saisir, aucun compte pour le paroissien.
- **Web Push navigateur** via l'API Push native : aucune bibliothèque JavaScript ajoutée.
- Dépendance PHP ajoutée avec accord : `minishlink/web-push` v11.0.0 (7 paquets transits, aucun changement de version de Guzzle).

### Résultat

- **PWA** : manifeste dynamique par paroisse(`/p/{slug}/app/manifest.webmanifest`) avec le nom, la couleur d'accent et trois icônes ; service worker `/sw.js` enregistré en import dynamique ; page d'installation `/p/{slug}/app`.
- **Rattachement** : la page d'installation conserve le slug de la paroisse dans `localStorage`. Le lien et le QR code dédiés à l'application sont affichés dans les réglages de la paroisse, en plus du QR code public existant.
- **Abonnements** : table `push_subscriptions` (paroisse, `device_id` opaque, endpoint, clés de chiffrement). Aucun nom, téléphone, e-mail ni IP stocké. Contrainte unique `(paroisse_id, device_id)` et endpoint unique. Modèle avec `BelongsToParoisse`, Policy et tests d'isolation entre paroisses.
- **Sécurité** : endpoints de notification limités aux hôtes connus (allowlist dans `config/webpush.php`) contre le SSRF ; rate limiter nommé `app.abonnement` (10 tentatives / 10 min par IP) ; messages d'erreur en français.
- **Envoi** : job `SendAnnoncePushNotification` déclenché à la création d'une annonce publiée avec `notifier = true`. Une publication programmée déclenche un job différé, qui revérifie à l'exécution (annonce archivée, désactivée ou non publiée → aucun envoi).
- Les abonnements expirés (404/410) sont supprimés automatiquement. Aucun endpoint, payload ni donnée personnelle dans les logs.

### Configuration à faire par l'utilisateur

1. `php artisan webpush:keys` puis reporter `WEBPUSH_VAPID_PUBLIC_KEY`, `WEBPUSH_VAPID_PRIVATE_KEY` et `WEBPUSH_VAPID_SUBJECT` (adresse `mailto:…`) dans `.env`. Les variables sont déjà dans `.env.example` avec des valeurs vides ; `.env` n'a pas été touché. La commande génère elle-même une configuration OpenSSL minimale sur les postes où le `openssl.cnf` par défaut est absent (cas rencontré sur Windows/Laragon).
2. `php artisan config:clear`.
3. HTTPS obligatoire pour le service worker et le Push : renseigner `APP_URL` et passer `FORCE_HTTPS=true` en production.
4. Avec `QUEUE_CONNECTION=database`, prévoir un worker (`php artisan queue:work`) ; sans worker, les notifications restent en attente dans la file.

### Fichiers créés

- `database/migrations/2026_11_20_000001_create_push_subscriptions_table.php`
- `database/factories/PushSubscriptionFactory.php`
- `app/Models/PushSubscription.php`
- `app/Policies/PushSubscriptionPolicy.php`
- `app/Services/PushNotificationService.php`
- `app/Jobs/SendAnnoncePushNotification.php`
- `app/Console/Commands/GenerateVapidKeys.php`
- `app/Http/Controllers/Public/AppInstallController.php`
- `app/Http/Requests/Public/StorePushSubscriptionRequest.php`
- `config/webpush.php`
- `resources/js/pwa.js`
- `resources/js/Pages/Public/AppInstall.vue`
- `public/sw.js`, `public/icons/icon.svg`, `public/icons/icon-192.png`, `public/icons/icon-512.png`, `public/icons/icon-maskable-192.png`, `public/icons/badge-72.png`
- `tests/Feature/AppInstallationTest.php`
- `tests/Feature/AnnoncePushNotificationTest.php`
- `tests/Feature/GenerateVapidKeysTest.php`

### Fichiers modifiés

- `routes/web.php`, `bootstrap/app.php`, `.env.example`
- `app/Providers/AppServiceProvider.php`
- `app/Http/Controllers/Admin/ParoisseSettingsController.php`
- `app/Http/Controllers/Admin/AnnonceController.php` (parse de `publie_le` en Carbon + déclenchement du job)
- `resources/views/app.blade.php` (jeton CSRF, manifeste et thème par paroisse)
- `resources/js/app.js`, `resources/js/Pages/Admin/Paroisse/Edit.vue`
- `tests/Frontend/InputRendering.test.mjs`
- `composer.json`, `composer.lock`, `SYNTHESE.md`

### Vérifications

- Tests ciblés : 20 tests réussis, 76 assertions.
- Suite complète : **315 tests réussis, 1 805 assertions**, 0 échec (295 tests / 1 729 assertions avant cette étape).
- `node --test tests/Frontend/InputRendering.test.mjs` : 4 tests réussis.
- `npm run build` : réussi, 900 modules transformés.
- `vendor/bin/pint --dirty --format agent` : aucun écart.
- Migration sur la base locale : réussie.

### Poids

- JavaScript principal : 120,14 → 120,27 kB gzip (+0,13 kB).
- Chunk PWA `pwa` : 0,46 kB gzip, chargé uniquement à la demande.
- Chunk `AppInstall` : 2,93 kB gzip, chargé uniquement à la demande.
- Aucune bibliothèque JavaScript ajoutée ; une seule dépendance PHP ajoutée (Web Push).

### Contrôles à faire par l'utilisateur

- Ouvrir `/p/{slug}/app` sur Android et iPhone ; vérifier l'ajout à l'écran d'accueil et l'ouverture en plein écran.
- Activer les notifications, puis créer une annonce dans `/admin/annonces` ; vérifier la réception, application ouverte puis fermée.
- Vérifier le QR code « Application mobile » dans `/admin/paroisse` et le partager à deux téléphones de paroisses différentes.
- Désactiver les notifications sur un appareil puis vérifier qu'il ne reçoit plus rien.
- Vérifier qu'une annonce programmée notifie à l'heure prévue (worker de file actif).

### Non vérifié

- Le rendu visuel et l'installation réelle sur téléphone n'ont pas été ouverts par l'assistant.
- L'envoi réel d'une notification Web Push n'a pas été testé : les clés VAPID ne sont pas renseignées et aucun service de push tiers n'a été contacté.

### Correctifs suite au retour utilisateur (écran de réglages)

- **Messages de validation illisibles** : la locale est `fr` avec `fr` comme repli, mais aucun fichier de traduction n'existait. Laravel affichait donc la clé brute `validation.required` au lieu d'un message. Ajout de `lang/fr/validation.php` (messages français standards). Un champ vide affiche désormais « Le champ nom est obligatoire. ».
- **Erreur 500 à l'enregistrement des réglages** : avec `forceFormData: true`, Inertia envoie `logo=""` et `banniere=""` lorsqu'aucun fichier n'est choisi. Ces clés, bien que non fillables, étaient transmises à `Paroisse::update()` et provoquaient une `MassAssignmentException`. Elles sont désormais retirées de `$data` avant la mise à jour (`unset($data['logo'], $data['banniere'])`).
- La capture fournie montrait l'ancien rendu du formulaire (placeholders de la refonte précédente) : un redémarrage du serveur de développement et un rechargement forcé du navigateur sont nécessaires pour voir la version actuelle (carte « Application mobile » incluse).

Fichiers ajoutés :

- `lang/fr/validation.php`
- `tests/Feature/FrenchValidationMessagesTest.php`
- `tests/Feature/ParoisseSettingsTest.php`

- **Cause racine de « Le champ nom est obligatoire » alors que le champ est rempli** : les formulaires avec `forceFormData: true` envoyaient un vrai `PUT` avec un corps `multipart/form-data`. PHP n'analyse pas le multipart pour les requêtes PUT : `$request->all()` était vide, donc `nom` arrivait null au validateur. Correction dans `Admin/Paroisse/Edit.vue` et `Admin/Annonces/Form.vue` : envoi d'un `POST` avec `_method=PUT` (override de méthode pris en charge par Laravel), ce qui conserve les fichiers et les champs texte.

Fichiers ajoutés :

- `tests/Feature/MultipartFormSubmissionTest.php`

Vérifications après correctifs : **320 tests réussis, 1 814 assertions**, 4 tests frontend réussis, Pint sans écart, `npm run build` réussi (900 modules).

## Refonte de la page d'accueil `/` (20 novembre 2026)

### Décision validée par l'utilisateur

- **Choix A** : au clic sur l'image, l'utilisateur est mené directement à `/p/{slug}` si sa paroisse est déjà mémorisée sur l'appareil, sinon à une page de choix de la paroisse.
- Un bouton séparé « Administration » mène à `/admin/dashboard` si l'utilisateur est connecté, sinon à `/login`. Aucun lien d'inscription (inscription désactivée).
- Image fournie par l'utilisateur : `public/image/téléchargement.jpg` (70 Ko).

### Résultat

- L'ancien template Laravel par défaut est remplacé par une page d'accueil crème/or, mobile d'abord, avec l'image en grand cliquable sur toute sa surface. Un repli sur l'icône d'église est prévu si l'image ne charge pas.
- Nouvelle route publique `GET /paroisses` (nom `paroisses.choisir`) : liste des paroisses avec logo ou icône. Le choix mémorise le slug dans `localStorage` puis ouvre la page publique correspondante.
- La clé `paroisses_paroisse_slug` est la même que celle utilisée par la page d'installation de l'application : un fidèle ayant ouvert un lien d'invitation est reconnu ensuite sur l'accueil.
- La page d'accueil ne fait **aucune requête en base**, afin de rester servie avant les migrations (constraint mise en évidence par `ExampleTest`).

### Fichiers créés

- `app/Http/Controllers/Public/AccueilController.php`
- `resources/js/Pages/Public/ChoisirParoisse.vue`
- `tests/Feature/AccueilTest.php`

### Fichiers modifiés

- `routes/web.php` (contrôleur pour `/`, route `paroisses.choisir`, nom `welcome`)
- `resources/js/Pages/Welcome.vue` (remplacement complet)
- `tests/Frontend/InputRendering.test.mjs`
- `SYNTHESE.md`

### Vérifications

- **322 tests réussis, 1 842 assertions**, 0 échec.
- 5 tests frontend réussis ; `npm run build` réussi (901 modules) ; Pint sans écart.
- Contrôle HTTP : `/image/t%C3%A9l%C3%A9chargement.jpg` → `200 image/jpeg` (71 500 octets) ; `/` → `200`.

### Non vérifié

- Le rendu visuel de l'accueil et de la liste des paroisses n'a pas été ouvert dans un navigateur par l'assistant.

## Ajustements visuels et mode sombre (20 novembre 2026)

### Demandes de l'utilisateur

1. L'image de l'accueil doit occuper **tout l'écran** et servir de fond.
2. La couleur choisie par l'admin pour sa paroisse doit s'appliquer à tout ce qui concerne cette paroisse, y compris pour le paroissien.
3. Les images choisies par l'admin (bannière de paroisse, image d'annonce) doivent s'afficher pour le paroissien **et** être visibles en aperçu côté admin.
4. Ajouter un changement de mode clair / sombre.

### Résultat

- **Accueil** : l'image `public/image/téléchargement.jpg` couvre désormais tout le viewport (`absolute inset-0`, `object-cover`) avec un voile léger pour la lisibilité. Le clic sur n'importe quelle partie vide du fond mène à la paroisse ; les boutons restent cliquables séparément.
- **Mode sombre** : module `resources/js/theme.js` (stockage `paroisses_theme`, respect de `prefers-color-scheme` par défaut), script inline dans `app.blade.php` appliqué avant le rendu (pas de flash), et composant `ThemeToggle.vue` placé sur l'accueil, dans l'administration (barre latérale + en-tête mobile), sur la page publique de la paroisse et sur la page de choix.
- **Couleur de paroisse** : déjà propagée via la variable CSS `--accent` sur les pages publiques et le layout admin. Complété sur la carte de synthèse des réglages et sur la liste des paroisses (liseré de la couleur de chaque paroisse). Un test vérifie que le choix de l'admin est exposé au paroissien comme à l'admin.
- **Images** : déjà implémentées (bannière + logo + image d'annonce, aperçus admin). Le correctif `POST` + `_method=PUT` les rend de nouveau fonctionnelles à l'enregistrement ; un test vérifie qu'une bannière téléversée apparaît dans les props de la page publique.

### Fichiers créés

- `resources/js/theme.js`
- `resources/js/Components/UI/ThemeToggle.vue`

### Fichiers modifiés

- `resources/js/Pages/Welcome.vue` (image plein écran + bouton de thème)
- `resources/js/Layouts/AdminLayout.vue`, `resources/js/Pages/Public/Paroisse.vue`, `resources/js/Pages/Public/ChoisirParoisse.vue`
- `resources/js/Pages/Admin/Paroisse/Edit.vue`, `app/Http/Controllers/Public/AccueilController.php`
- `resources/views/app.blade.php` (script de thème avant peinture)
- `tests/Feature/AccueilTest.php`, `tests/Feature/MultipartFormSubmissionTest.php`, `tests/Frontend/InputRendering.test.mjs`
- `SYNTHESE.md`

### Vérifications

- **324 tests réussis, 1 848 assertions**, 0 échec ; 5 tests frontend réussis.
- `npm run build` réussi (903 modules) ; Pint sans écart.
- Le chunk du bouton de thème pèse 0,95 Ko gzip et est chargé à la demande.

### Non vérifié

- Le rendu visuel (image plein écran, mode sombre, couleurs) n'a pas été ouvert dans un navigateur par l'assistant.

### Correctif — accès de l'équipe depuis l'accueil

- Le bouton « Administration » était conditionné par `Route::has('login')` (toujours vrai), donc affiché à tous les paroissiens.
- Le contrôleur transmet maintenant `acces_equipe`, calculé selon le rôle :
  - `'connexion'` pour un visiteur : seul un **discret bouton icône** (cadenas) est affiché, sans le libellé « Administration », et mène à `/login` ;
  - `'equipe'` pour un secrétaire connecté : bouton « **Mon espace** » vers `/admin/dashboard`, où ses permissions lui donnent accès aux annonces, aux intentions, etc. ;
  - `'administration'` pour un admin ou super-admin connecté : bouton « Administration » vers `/admin/dashboard`.
- Ainsi le paroissien n'a pas de bouton admin, mais l'équipe peut toujours se connecter et accéder à son interface.
- Tests dans `AccueilTest` : visiteur → `connexion`, secrétaire → `equipe`, admin → `administration`.

Vérifications finales : **326 tests réussis, 1 872 assertions**, 5 tests frontend, `npm run build` réussi (903 modules), Pint sans écart.

## Carrousel d'images sur les pages d'authentification (20 novembre 2026)

- Le panneau gauche de `GuestLayout.vue` (connexion, mot de passe oublié, réinitialisation, inscription) n'était qu'un fond bleu uni avec un filigrane. Il affiche désormais un **carrousel d'images** en fond, avec voile sombre pour garder le texte lisible, défilement automatique toutes les 5 secondes et pastilles de navigation cliquables.
- Nouveau composant `resources/js/Components/Public/AuthImageCarousel.vue` : accepte une liste d'images via la prop `images`, défilement désactivé si `prefers-reduced-motion` ou une seule image, boutons accessibles (`aria-label`).
- Comme `Register.vue` utilise `GuestLayout`, l'inscription bénéficie du même panneau (la route d'inscription reste désactivée).
- Les images sont **découvertes automatiquement** dans `public/image` : `HandleInertiaRequests` transmet la prop partagée `auth_images` (images `jpg/jpeg/png/webp` du dossier, encodées pour l'URL). L'utilisateur n'a qu'à déposer ses images dans le dossier : elles apparaissent dans le carrousel sans modification de code.
- Deux images sont actuellement présentes : `téléchargement.jpg` et `téléchargement1.jpg`. Le `.jfif` est exclu volontairement : le serveur ne le diffuse pas (404). Les prochaines images doivent donc être enregistrées en `.jpg`, `.jpeg`, `.png` ou `.webp`.
- Correction apportée au passage : `public_path()` ne prend pas l'option `GLOB_BRACE`, celle-ci doit être passée à `glob()`.

Fichiers : `resources/js/Components/Public/AuthImageCarousel.vue` (créé), `resources/js/Layouts/GuestLayout.vue`, `tests/Frontend/InputRendering.test.mjs` (modifiés).

Vérifications : **327 tests réussis, 1 875 assertions**, 6 tests frontend, `npm run build` réussi (904 modules), Pint sans écart. Rendu visuel non ouvert dans un navigateur par l'assistant.

## Vidéo de fond sur la page d'accueil (20 novembre 2026)

- L'utilisateur souhaite remplacer l'image fixe de `/` par une **vidéo jouée en arrière-plan**.
- `HandleInertiaRequests` transmet la prop partagée `accueil_video` : la première vidéo trouvée dans **`public/image`** (formats `mp4`, `webm`, `ogv`), ou `null` si aucun fichier n'est présent. Comme pour les images du carrousel, il suffit de déposer le fichier : aucun code à modifier. L'utilisateur a choisi de tout mettre dans `public/image` (le nom attendu est `video.mp4`, avec extension).
- `Welcome.vue` affiche la `<video>` en `autoplay`, `muted`, `loop`, `playsinline`, `preload="metadata"`, avec l'image existante comme `poster` et en repli (erreur de lecture ou `prefers-reduced-motion`). Le clic sur le fond mène toujours à la paroisse.
- Aucune vidéo n'est encore fournie : tant qu'aucun `mp4/webm/ogv` n'est présent dans `public/image`, l'image continue de s'afficher.

Fichiers modifiés : `app/Http/Middleware/HandleInertiaRequests.php`, `resources/js/Pages/Welcome.vue`, `tests/Feature/AccueilTest.php`, `tests/Frontend/InputRendering.test.mjs`, `SYNTHESE.md`.

Vérifications : **328 tests réussis, 1 877 assertions**, 6 tests frontend, `npm run build` réussi (904 modules), Pint sans écart. Rendu vidéo non ouvert dans un navigateur par l'assistant.

### Correctif — vidéo non visible après actualisation

- Diagnostic : le fichier `public/image/video.mp4` existe (1,6 Mo, MP4 H.264 valide), la prop `accueil_video` est bien transmise (`/image/video.mp4`) et le serveur répond `200 video/mp4`. Le problème venait de l'autoplay : l'attribut Vue `muted` n'est pas toujours appliqué comme propriété DOM, ce qui fait refuser la lecture par le navigateur (le poster — l'image — restait affiché).
- Correction : `Welcome.vue` cible l'élément avec une ref, force `video.muted = true` / `defaultMuted`, puis appelle explicitement `video.play()`. Si la lecture est encore refusée, on revient à l'image fixe. `preload="metadata"` est passé en `preload="auto"` et le voile assombri est réduit de `/60` à `/45` pour mieux voir la vidéo.
- À noter : la vidéo reste volontairement remplacée par l'image si `prefers-reduced-motion` est actif dans le système ou le navigateur.
- Test frontend mis à jour pour vérifier le forçage de `muted` et l'appel à `play()`.

### Cause réelle de la vidéo invisible (props Inertia)

- Le serveur transmet `accueil_video` et `acces_equipe` en snake_case, mais `Welcome.vue` déclarait ses props en camelCase (`accueilVideo`, `accesEquipe`). **Inertia ne convertit pas les noms de props** : les valeurs restaient à leur défaut (`null` / `connexion`), donc la balise `<video>` n'était jamais rendue et l'accès équipe était toujours celui d'un visiteur.
- Correction : les props du composant portent désormais exactement les mêmes noms que côté serveur (`accueil_video`, `acces_equipe`). La lecture est aussi relancée sur `loadeddata` / `canplay` (un appel trop tôt à `play()` peut être annulé), sans repli sur l'image sauf erreur de chargement réelle.
- Les tests frontend vérifient maintenant ces noms de props pour éviter la régression.

## Corrections UI — espace admin et couleur par paroisse (25 novembre 2026)

### Résultat

- Une seule déconnexion, dans l'en-tête (icône avec `aria-label` et `title`), visible sur desktop comme sur mobile. Le bloc utilisateur en bas de sidebar mène au profil et n'est plus un menu de déconnexion.
- En-tête de sidebar différencié : « Paroisses du Bénin / Super administration » avec icône neutre pour le super-admin ; nom de la paroisse + logo ou initiales sur l'accent, sous-titre « Administration » ou « Secrétariat », pour les autres rôles. Rôles traduits dans le bloc utilisateur.
- Menu défini une seule fois dans `resources/js/Composables/adminNavigation.js` (libellé, route, icône, permission, rôle) ; sidebar et navigation mobile utilisent la même source. Icônes distinctes ajoutées : Activité, Avis, Liturgie, Équipe, Déconnexion.
- Mobile : en-tête en trois zones `[menu] [titre tronqué] [thème + déconnexion]`, hauteur fixe et `safe-area-inset-top` ; un seul bouton de thème ; barre du bas limitée à 4 entrées + « Plus » avec panneau (bottom sheet), libellés sur une ligne en `text-[11px]`, cibles de 44 px et `safe-area-inset-bottom`. Le contenu dégage la barre (`.pb-bottom-nav`).
- Contraste : une seule fonction WCAG côté PHP (`ColorContrast`) et son équivalent JS (`Composables/accent.js`), seuil 4.5:1. Palette unique `App\Support\AccentColors` partagée par Inertia ; correction des presets qui échouaient (#EA580C → #C2410C, #CA8A04 → #A16207, #65A30D → #4D7C0F, #059669 → #047857, #0891B2 → #155E75). Les deux FormRequests utilisent le même message d'erreur.
- Accent : `tailwind.config.js` expose `accent`, `accent-hover`, `accent-soft` via `rgb(var(--accent) / <alpha-value>)`. Les variables RVB sont posées sur `<html>` (`app.blade.php`) et sur les racines Vue ; `theme_color` et le manifeste PWA suivent la couleur de la paroisse. Boutons, liens, onglets actifs, sidebar, badges, focus, pagination et toggles utilisent l'accent ; les couleurs sémantiques (rouge/vert/ambre, couleur liturgique du jour) restent inchangées.
- Médias : logo et bannière enregistrés dans `storage/app/public/paroisses/{id}/logo.*` et `banniere.*`, ancien fichier supprimé ; le logo apparaît dans l'en-tête admin de sa paroisse, sur `/p/{slug}` et dans le manifeste PWA (icône « any », repli sur les icônes par défaut). Props partagées limitées à la paroisse courante ; cache public invalidé pour logo, bannière et couleur.

### Vérifications

- Suite PHP complète : **335 tests réussis, 1 926 assertions**, 0 échec (`php artisan test --compact`).
- Frontend : 8 tests réussis (`node --test tests/Frontend/InputRendering.test.mjs`), `npm run build` réussi (911 modules transformés).
- `vendor/bin/pint --dirty --format agent` : aucun écart résiduel (un import réordonné dans `AppInstallController.php`).
- Ajouts de tests : presets WCAG ≥ 4.5 et rejet des anciennes valeurs (`ColorContrastTest`), équivalent JS (`InputRendering.test.mjs`), isolation du logo et props partagées (`ParoisseLogoIsolationTest`), manifeste avec logo (`AppInstallationTest`), invalidation du cache pour logo/bannière/couleur (`CacheInvalidationTest`).

### Points de vigilance

- L'autorisation des réglages de paroisse reste **admin uniquement** : un test existant (`TeamControllerTest::test_secretariat_is_forbidden_from_team_and_paroisse_settings`) exige 403 pour le secrétariat. La demande « secrétariat peut modifier le logo » n'a donc pas été appliquée sans accord pour modifier ce test.
- Il n'existe aucune route d'administration prenant l'identifiant d'une autre paroisse : l'isolation du logo est vérifiée par les props partagées et le dossier de stockage ; les ressources liées à une autre paroisse restent en 404 via le scope global.

### Vérifications à faire par l'utilisateur

- Sidebar et en-tête mobile à 360 / 390 / 768 px, clair et sombre : aucun chevauchement soleil/menu, titre tronqué correctement, un seul bouton de thème.
- Barre du bas : 4 entrées lisibles + « Plus », panneau accessible, « Voir le site public » visible malgré la barre.
- Tableau de bord : cartes de stats sur 2 colonnes, carte « Prochaine messe » sans bande bleue vide.
- Couleur : choisir chaque preset, vérifier qu'aucun message « trop claire » n'apparaît et que l'aperçu se met à jour avant Enregistrer ; vérifier qu'une seconde paroisse garde sa couleur.
- Logo : téléverser un logo, le voir dans l'en-tête admin, sur la page publique et comme icône PWA installée ; vérifier qu'il n'apparaît pas dans l'en-tête super-admin.

## Points 8 et 9 — Hero photographique et suppression du layout Breeze (25 novembre 2026)

### Point 8 — Image d'en-tête en arrière-plan

- `HeroSection.vue` : la carte image de droite est supprimée ; la bannière de la paroisse couvre toute la section (`object-cover`, `loading="eager"`, `fetchpriority="high"`, `decoding="async"`).
- Deux calques : mode clair dégradé blanc cassé 0,95 → 0,75, mode sombre dégradé bleu nuit 0,90 → 0,70, plus forts du côté du texte (vertical sur mobile, horizontal à partir de `md`). Titre, paragraphe, liens et boutons utilisent des couleurs neutres lisibles sur les deux fonds.
- Sans bannière : dégradé issu de `--accent-soft` (couleur de la paroisse) et filigrane discret ; le contraste reste identique.
- La carte « Prochaine messe » reste à côté du texte sur grand écran, en dessous sur mobile, avec fond semi-opaque et `backdrop-blur-md`.
- Un test frontend calcule le contraste WCAG des calques composés sur une image blanche et une image noire : ≥ 4,5 dans les deux modes.

### Point 9 — Profil et layout Breeze

- `Profile/Edit.vue` utilise `AdminLayout` : sidebar et en-tête uniques pour admin, secrétariat et super admin. Le menu s'adapte au rôle (entrées `/super` pour le super admin) et gagne une entrée « Mon profil » active sur `*.profile.edit`.
- `/super/profile` et `/admin/profile` sont les URL canoniques ; `/profile` redirige selon le rôle, la mise à jour du profil renvoie vers l'espace du rôle, le super admin est redirigé depuis `/admin/profile` et un membre d'équipe reçoit 403 sur `/super/profile` (`can:manage-paroisses`). Les tests existants de redirection et de rendu ont été adaptés.
- Formulaires réécrits avec `Input` et `Button` du projet (modes clair et sombre), `UI/Modal` pour la suppression ; plus de texte « gris sur gris » illisible.
- Layout et composants Breeze devenus inutiles supprimés : `AuthenticatedLayout`, `ApplicationLogo` (logo Laravel), `NavLink`, `ResponsiveNavLink`, `Dropdown`, `DropdownLink`, `Modal`, `DangerButton`, `SecondaryButton`. Les composants encore utilisés par les pages d'authentification sont conservés.
- Aucun écran d'authentification n'utilisait `AuthenticatedLayout` : ils restent sur `GuestLayout`, qui affiche déjà le nom « Paroisses » et l'icône église. Les derniers replis de titre « Laravel » (`app.js`, `app.blade.php`) sont remplacés par « Paroisses ».

### Vérifications

- Suite PHP complète : **341 tests réussis, 1 969 assertions**, 0 échec (`php artisan test --compact`).
- Frontend : **11 tests réussis** (`node --test tests/Frontend/InputRendering.test.mjs`).
- `vendor/bin/pint --dirty --format agent` : aucun écart.
- `npm run build` : réussi, 903 modules transformés. Poids gzip (avant → après) : JavaScript principal 120,27 → 120,34 Ko (+0,07), CSS 12,94 → 12,25 Ko (−0,69), chunk de la page paroisse 7,13 → 7,54 Ko (+0,41). Aucune dépendance ajoutée.
- Ajouts de tests : `ProfileLayoutTest` (profils admin/secrétariat/super, garde de rôle, redirection de l'URL historique), redirection après mise à jour dans `ProfileTest`, contraste des calques, suppression des fichiers Breeze, champs du profil en composants du projet et absence de repli « Laravel » dans `InputRendering.test.mjs`.

### Contrôles à faire par l'utilisateur

- Page `/p/{slug}` avec une bannière claire et une bannière sombre, en clair et en sombre, à 360 / 768 / 1280 px : lisibilité du titre, du paragraphe et des boutons, carte « Prochaine messe » translucide sans débordement.
- Profil admin, secrétaire et super admin : sidebar et en-tête cohérents, aucun logo Laravel, champs et boutons lisibles en mode sombre, formulaire de suppression utilisable.
- Depuis `/profile`, vérifier l'arrivée dans `/super` pour le super admin et dans `/admin` pour l'équipe ; « Mon profil » doit être accessible depuis la sidebar et le panneau « Plus » sur mobile.

## Étape 0 — Compte fidèle (26 novembre 2026)

### Décisions validées par l'utilisateur

- Le « curé » est l'**admin existant** de la paroisse : pas de rôle supplémentaire pour lui.
- Le fidèle s'inscrit avec **nom, e-mail, mot de passe** et un **téléphone facultatif**. Son compte n'est rattaché à aucune paroisse.
- Seules les actions qui l'exigent demanderont une connexion ; la consultation publique reste libre.

### Résultat

- Rôle `fidele` ajouté explicitement à l'inscription (`role = fidele`, `paroisse_id = null`, `permissions = []`, `actif = true`, `must_change_password = false`). `User::isFidele()` et `UserFactory::fidele()` ajoutés.
- Nouvelle colonne `users.telephone` (30 caractères, nullable).
- Route `register` réactivée pour les visiteurs, avec limiteur nommé `inscription.creation` (5/hour/IP), honeypot `reference_colis` et jeton signé `PublicFormToken` (3 s minimum, 30 min d'expiration). Messages en français.
- `RegisterRequest` remplace la validation en ligne ; `Register.vue` demande désormais e-mail + téléphone facultatif et transporte les protections anti-spam ; un lien d'inscription est ajouté à `Login.vue`.
- Redirections centralisées dans `AuthRedirect` : les fidèles reviennent à l'accueil public, l'équipe conserve `/admin/dashboard`. Mise à jour de l'inscription, de la connexion et du changement de mot de passe forcé.
- `/compte` : espace minimal du fidèle (page `Fidele/Compte`) avec nom, e-mail et déconnexion. `/profile` et `/admin/profile` redirigent les fidèles vers `/compte`. L'accueil affiche « Mon compte » pour eux.
- Un fidèle reste refusé sur `/admin/*` (middleware `paroisse.isolation`) et sur toutes les policies (aucune permission).

### Fichiers créés

- `database/migrations/2026_11_26_102413_add_telephone_to_users_table.php`
- `app/Http/Requests/Auth/RegisterRequest.php`
- `app/Support/AuthRedirect.php`
- `resources/js/Pages/Fidele/Compte.vue`

### Fichiers modifiés

- `routes/auth.php`, `routes/web.php`, `bootstrap/app.php`
- `app/Models/User.php`, `app/Http/Controllers/Auth/{RegisteredUserController,AuthenticatedSessionController,RequiredPasswordChangeController}.php`, `app/Http/Controllers/ProfileController.php`, `app/Http/Controllers/Public/AccueilController.php`, `database/factories/UserFactory.php`
- `resources/js/Pages/{Auth/Register.vue,Auth/Login.vue,Welcome.vue}`
- `tests/Feature/Auth/{RegistrationTest,AuthenticationTest}.php`, `tests/Feature/{AccueilTest,ProfileLayoutTest}.php`, `tests/Frontend/InputRendering.test.mjs`

### Vérifications

- Tests ciblés : **25 tests réussis, 192 assertions** (inscription, anti-spam, limitation, redirection selon le rôle, refus admin, page compte).
- Suite complète : **348 tests réussis, 2051 assertions**, 0 échec (341 / 1969 avant l'étape).
- Frontend : **12 tests réussis** ; `npm run build` réussi (904 modules). JavaScript principal 120,34 → 120,40 kB gzip (+0,06), chunk `Register` 1,44 kB, chunk `Compte` 0,78 kB. Aucune dépendance ajoutée.
- `vendor/bin/pint --dirty --format agent` : aucun écart.

### Non vérifié

- Le rendu visuel de l'inscription et de la page compte n'a pas été ouvert dans un navigateur ; à tester par l'utilisateur.

## Étape 1 — Rendez-vous avec le curé (26 novembre 2026)

### Décision appliquée

- Le curé est l'**admin existant** : les créneaux et les indisponibilités lui sont attribués automatiquement (`user_id`). Aucun rôle supplémentaire.

### Résultat

- Trois tables : `creneaux` (date ponctuelle **ou** jour récurrent, plage horaire, lieu, note, actif), `indisponibilites` (date, plage facultative, motif) et `rendez_vous` (instantané date/heure, motif, statut, traitement, indices composite). Modèles avec `BelongsToParoisse`, factories, policies et enregistrement dans `AppServiceProvider`.
- `Permission::RendezVousGerer` ajoutée à la source unique (admin et super-admin l'ont déjà ; secrétaire uniquement si attribution explicite, jamais par défaut). Libellé ajouté dans l'équipe et entrées « Créneaux » / « Rendez-vous » dans le menu unique.
- `CreneauOccurrences` calcule les occurrences sur une période : récurrence hebdomadaire, créneaux ponctuels, heures passées masquées, indisponibilités et créneaux déjà validés marqués indisponibles. Un même créneau peut recevoir **plusieurs demandes**.
- `ValiderRendezVous` valide une demande (la première déposée en tête dans la liste) et passe toutes les autres demandes **de la même occurrence** en `creneau_indisponible`, sans toucher aux autres paroisses ni aux autres dates. `DeplacerRendezVous` vérifie la disponibilité de la cible et met à jour l'instantané date/heure.
- Statuts : `en_attente`, `valide`, `refuse`, `annule`, `deplace`, `creneau_indisponible`, avec transitions autorisées ; une demande validée ne peut plus être modifiée par le fidèle (aucune action de modification publique n'existe).
- Pages admin : gestion des créneaux et des indisponibilités, liste groupée par créneau/date avec les demandes classées par date de dépôt, validation/refus/annulation/suppression/déplacement, calendrier mois/semaine/jour des rendez-vous à venir.
- Page publique `/p/{slug}/rendez-vous` réservée aux comptes connectés : créneaux disponibles, demande avec motif facultatif, liste « Mes demandes ». Lien ajouté sur la page publique de la paroisse. Honeypot, jeton signé, limiteur `rendezvous.creation` (5/heure/IP) et messages en français.
- Journal d'activité : création/modification/suppression de créneaux et indisponibilités, modification/suppression de rendez-vous ; aucun fidèle n'est journalisé (ni nom, motif ou téléphone).

### Fichiers principaux créés

- `database/migrations/2026_11_26_10*_create_{creneaux,indisponibilites,rendez_vous}_table.php`
- `app/Models/{Creneau,Indisponibilite,RendezVous}.php`, `app/Policies/*Policy.php`, factories associées
- `app/Support/CreneauOccurrences.php`, `app/Actions/RendezVous/{ValiderRendezVous,DeplacerRendezVous}.php`
- `app/Http/Requests/Admin/Creneau/*`, `app/Http/Requests/Admin/RendezVous/*`, `app/Http/Requests/Public/StoreRendezVousRequest.php`
- `app/Http/Controllers/Admin/{CreneauController,RendezVousController}.php`, `app/Http/Controllers/Public/RendezVousController.php`
- `resources/js/Pages/Admin/Creneaux/Index.vue`, `resources/js/Pages/Admin/RendezVous/{Index,Calendrier}.vue`, `resources/js/Pages/Public/RendezVous/Index.vue`
- `tests/Feature/{RendezVousDomaineTest,RendezVousHttpTest}.php`

### Vérifications

- Tests ciblés : **17 tests réussis, 127 assertions**.
- Suite complète : **365 tests réussis, 2178 assertions**, 0 échec (348 / 2051 avant l'étape).
- Frontend : **13 tests réussis** ; `npm run build` réussi (908 modules). JavaScript principal 120,40 → 120,89 kB gzip (+0,49), page paroisse 7,54 → 7,61 kB (+0,07), nouveaux chunks chargés à la demande : `RendezVous` public 2,88 kB, `Index` admin 2,62 kB, `Calendrier` 2,25 kB. `paroisses_paroisse_slug` inchangé.
- `vendor/bin/pint --dirty --format agent` : aucun écart résiduel.

### Non vérifié

- Le rendu visuel des quatre pages (créneaux, demandes, calendrier, page publique) n'a pas été ouvert dans un navigateur ; à tester par l'utilisateur.
- Les notifications (déplacement, créneau indisponible, message au curé) et le bouton WhatsApp sont prévus à l'étape 2.

## Étape 2 — Notifications, conflits et message au curé (26 novembre 2026)

### Résultat

- Tables `notifications_fidele` et `messages_cure` avec modèles, factories, policies et isolation. Les notifications sont consultables depuis `/compte` et marquables comme lues ; compteur `menu.notifications_non_lues` partagé uniquement aux fidèles.
- `RendezVousValide` et `RendezVousDeplace` sont des événements traités par `NotifierChangementsRendezVous` (enregistré dans un `EventServiceProvider`).
- Validation : les fidèles dont la demande passe en `creneau_indisponible` reçoivent une notification avec deux liens (« Choisir un autre créneau » et « Écrire au curé ») et un bouton `wa.me` prérempli ; un seul Web Push est envoyé pour l'occurrence.
- Déplacement d'un rendez-vous validé : notification au fidèle avec l'ancienne et la nouvelle date/heure, lien WhatsApp prérempli, Web Push.
- `PushNotificationService::notifyRendezVous()` réutilise le même chemin d'envoi que les annonces (aucune donnée personnelle dans les logs, endpoint expiré supprimé) ; `SendRendezVousPushNotification` est disjoint et sans effet sans clés VAPID.
- `WhatsAppUrl` limite les liens aux domaines `wa.me` et `chat.whatsapp.com` et ajoute `?text=` encodé, sans API payante.
- `/p/{slug}/message-cure` réservé aux utilisateurs connectés : message (1 000 caractères), option anonyme, honeypot, jeton signé, limiteur `message.cure.creation` (3/heure/IP). Envoi anonyme : `user_id = null`, aucun identifiant ni nom de l'auteur conservé ; le curé voit « Anonyme ».
- Page admin `/admin/messages-cure` : filtres, « Marquer comme lu », suppression, badge de messages nouveaux dans le menu (permission `messages.lire`, jamais donnée par défaut au secrétariat).
- Les compteurs du menu sont résolus en **une seule requête** pour les pages admin, afin de respecter les budgets de requêtes existants (PerformanceTest).
- Journal d'activité : traitement/suppression d'un message au curé ; aucun contenu, nom ou téléphone journalisé.

### Fichiers principaux créés

- `database/migrations/2026_11_26_1059*_create_{notifications_fidele,messages_cure}_table.php`
- `app/Models/{NotificationFidele,MessageCure}.php`, policies et factories associées
- `app/Events/{RendezVousValide,RendezVousDeplace}.php`, `app/Listeners/NotifierChangementsRendezVous.php`, `app/Providers/EventServiceProvider.php`
- `app/Jobs/SendRendezVousPushNotification.php`, `app/Support/WhatsAppUrl.php`
- `app/Http/Controllers/Public/{MessageCureController,NotificationController}.php`, `app/Http/Controllers/Admin/MessageCureController.php`
- `resources/js/Pages/Public/MessageCure/Create.vue`, `resources/js/Pages/Admin/MessageCure/Index.vue`, `resources/js/Pages/Fidele/Compte.vue`
- `tests/Feature/NotificationsRendezVousTest.php`

### Vérifications

- Tests ciblés : **37 tests réussis, 258 assertions** ; sous-ensemble performance/shared/intentions : **46 tests réussis, 483 assertions**.
- Suite complète : **376 tests réussis, 2292 assertions**, 0 échec (365 / 2178 avant l'étape).
- Frontend : **14 tests réussis** ; `npm run build` réussi (910 modules). JavaScript principal 120,89 → 120,96 kB gzip (+0,07), page paroisse 7,61 kB (inchangée), nouveaux chunks : message au curé 1,58 kB, compte fidèle 1,52 kB, messages admin 1,51 kB.
- `vendor/bin/pint --dirty --format agent` : aucun écart.

### Non vérifié

- Le transport « temps réel » (WebSocket/Echo) est prévu à l'étape 6 : pour l'instant les notifications apparaissent au chargement d'une page et le Web Push couvre les utilisateurs hors ligne.
- Le rendu visuel des pages et la réception réelle d'un Web Push n'ont pas été vérifiés dans un navigateur ; les clés VAPID de production restent à configurer par l'utilisateur.

## Étape 3 — Carte des paroisses proches (26 novembre 2026)

### Décision appliquée

- `leaflet` 1.9.4 est ajouté **à la demande explicite de l'utilisateur**, malgré la règle du projet « aucune bibliothèque JavaScript nouvelle ». Il n'est chargé dynamiquement que sur la carte et le sélecteur de coordonnées.

### Résultat

- Colonnes `paroisses.ville`, `latitude`, `longitude` (nullable), avec validation (latitude −90/90, longitude −180/180, les deux ensemble) et sélecteur sur carte dans `/admin/paroisse`.
- `Distance::km()` (haversine) et `ProchainesMesses::pourParoisse()` (messes actives, types `messe`, heures passées et périodes expirées exclues).
- Route publique `/paroisses/proches` : géolocalisation consentie par le navigateur, tri par distance, prochaines messes par paroisse, filtre par ville, annuaire complet en repli. Liens ajoutés sur l'accueil et la page de choix de paroisse.
- Coordonnées et ville exposées dans `PublicParoisseResource` ; aucun changement d'isolation (données publiques).
- Carte OSM et infobulles construites en texte brut (aucun `v-html`), marqueurs et tuiles chargés seulement sur la page carte.

### Fichiers principaux créés

- `database/migrations/2026_11_26_112237_add_localisation_to_paroisses_table.php`
- `app/Support/{Distance,ProchainesMesses}.php`, `app/Http/Controllers/Public/CarteController.php`
- `resources/js/Pages/Public/Carte.vue`, `resources/js/Components/Public/ParoisseMap.vue`, `resources/js/Components/Admin/CoordinatesPicker.vue`
- `tests/Feature/CarteParoissesTest.php`

### Vérifications

- Tests ciblés : **7 tests réussis, 75 assertions**.
- Suite complète : **383 tests réussis, 2367 assertions**, 0 échec (376 / 2292 avant l'étape).
- Frontend : **15 tests réussis** ; `npm run build` réussi (915 modules). Chunks à la demande : Leaflet 43,33 kB gzip + CSS 2,59 kB, page carte 3,06 kB, réglages paroisse 4,78 kB. JavaScript principal 120,96 → 120,77 kB gzip (−0,19), page paroisse 7,61 → 7,58 kB. **Dépassement justifié du budget de 10 kB gzip de la page publique** : la carte n'est chargée que sur `/paroisses/proches` et non sur `/p/{slug}`.
- `vendor/bin/pint --dirty --format agent` : aucun écart.

### Non vérifié

- Le rendu de la carte, le consentement de géolocalisation et les tuiles OpenStreetMap n'ont pas été ouverts dans un navigateur ; à tester par l'utilisateur sur mobile et desktop.

## Étape 4 — WhatsApp du curé (26 novembre 2026)

### Résultat

- Colonne `users.whatsapp_cure_url` (nullable, `wa.me` ou `chat.whatsapp.com` uniquement), éditable dans le profil **par les admins uniquement** ; les fidèles et secrétaires ne peuvent pas la définir.
- `CureContact::whatsappUrl()` retrouve le lien du curé d'une paroisse (admin actif). Version mise en cache (`cure-whatsapp`, 10 min) pour la page publique chaude, invalidée à la mise à jour du profil.
- Lien affiché sur la page publique de la paroisse, la page de rendez-vous et la page de message au curé. Les notifications préremplies (`WhatsAppUrl::pourParoisse`) privilégient désormais le lien du curé, avec repli sur le canal WhatsApp de la paroisse.
- Aucun lien vers une API WhatsApp payante.

### Fichiers principaux modifiés

- `database/migrations/2026_11_26_113439_add_whatsapp_cure_url_to_users_table.php`
- `app/Models/User.php`, `app/Http/Requests/ProfileUpdateRequest.php`, `app/Http/Controllers/ProfileController.php`, `app/Http/Middleware/ShareInertiaData.php`
- `app/Support/{CureContact,WhatsAppUrl}.php`, `app/Http/Controllers/PublicParoisseController.php`, `app/Http/Controllers/Public/{RendezVousController,MessageCureController}.php`
- `resources/js/Pages/Profile/Partials/UpdateProfileInformationForm.vue`, `resources/js/Pages/Public/{Paroisse.vue,RendezVous/Index.vue,MessageCure/Create.vue}`
- `tests/Feature/WhatsappCureTest.php`

### Vérifications

- Suite complète : **389 tests réussis, 2416 assertions**, 0 échec (383 / 2367 avant l'étape).
- Frontend : **16 tests réussis** ; `npm run build` réussi (915 modules). Aucune dépendance ajoutée. Page paroisse 7,58 → 7,65 kB gzip (+0,07) ; profil 2,50 → 2,77 kB (+0,27).
- `vendor/bin/pint --dirty --format agent` : aucun écart.

### Non vérifié

- L'ouverture réelle de wa.me / chat.whatsapp.com et l'affichage du bouton sur mobile n'ont pas été vérifiés dans un navigateur.

## Étape 5 — Export PDF et Word des intentions (26 novembre 2026)

### Décision appliquée

- `barryvdh/laravel-dompdf` 3.1 et `phpoffice/phpword` 1.4 ajoutés à la demande explicite de l'utilisateur (8 paquets transits). `composer audit` signale 5 avis de sécurité sur 3 paquets, à examiner avant la mise en production.

### Résultat

- Route admin `/admin/intentions/export` protégée par `viewAny` et `ExportIntentionRequest` (format `pdf`/`docx`, période, statut, type de messe).
- `IntentionExportService` produit une liste à la suite (nom du demandeur, intention, date effective = date programmée ou souhaitée, type, statut), avec en-tête-paroisse et aucun champ superflu. HTML échappé pour le PDF, texte brut pour le DOCX, téléchargement avec `Cache-Control: no-store`.
- Isolation : la requête utilise le scope `BelongsToParoisse` ; un admin n'exporte que sa paroisse et le secrétariat sans permission est refusé.
- Interface : bloc d'export avec période, type et statut, boutons PDF et Word, sur la liste des intentions.

### Fichiers principaux créés

- `app/Http/Requests/Admin/Intention/ExportIntentionRequest.php`
- `app/Http/Controllers/Admin/IntentionExportController.php`, `app/Services/IntentionExportService.php`
- `tests/Feature/IntentionExportTest.php`

### Vérifications

- Tests ciblés : **4 tests réussis, 25 assertions** (contenu transmis au service, filtres, permissions, fichiers PDF/DOCX réels).
- Suite complète : **393 tests réussis, 2441 assertions**, 0 échec (389 / 2416 avant l'étape).
- Frontend : **17 tests réussis** ; `npm run build` réussi (915 modules), aucun JavaScript ajouté. Liste des intentions 5,69 → 5,70 kB gzip (+0,01).
- `vendor/bin/pint --dirty --format agent` : aucun écart.

### Non vérifié

- L'ouverture des fichiers téléchargés dans Word et dans un lecteur PDF n'a pas été vérifiée manuellement ; les tests vérifient les en-têtes et les signatures de fichiers.

## Étape 6 — Temps réel (26 novembre 2026)

### Dépendances ajoutées

- PHP : `pusher/pusher-php-server` 7.3. JS : `laravel-echo`, `pusher-js` (tous deux à la demande explicite de l'utilisateur).

### Résultat

- `config/broadcasting.php` avec `BROADCAST_CONNECTION` comme point d'abstraction : `pusher`, `reverb` (même protocole), `log`, `null`. Variables ajoutées uniquement dans `.env.example` (`.env` intact).
- `routes/channels.php` enregistré via `withRouting(channels: ...)` : canal `user.{id}` (propriétaire uniquement) et `paroisse.{id}` (admin/super ou permissions via policies). Endpoint `/broadcasting/auth` disponible.
- Événements `ShouldBroadcast` : création/validation/déplacement/annulation de rendez-vous, créneau indisponible, notification au fidèle, message au curé, intention de messe. Les charges utiles exclu nom, motif, texte des messages et données de contact.
- `NotifierChangementsRendezVous` diffuse aussi `CreneauIndisponible` et `NotificationFideleCree`.
- Web Push de repli : `SendNotificationPush` pour les intentions et messages au curé (en plus du job de rendez-vous existant), sans contenu privé dans la charge utile.
- Côté client : `echo.js` chargé dynamiquement, `useRealtime.js` écoute les canaux et rafraîchit le menu, `NotificationBadge` dans l'admin et le compte fidèle. Sans configuration (`log`/`null`) aucun client n'est créé : dégradation silencieuse.

### Fichiers principaux créés

- `config/broadcasting.php`, `routes/channels.php`, `app/Support/BroadcastConfig.php`
- `app/Events/{RendezVousCree,RendezVousAnnule,CreneauIndisponible,MessageCureEnvoye,IntentionMesseCree,NotificationFideleCree}.php`, `app/Events/Concerns/DiffuseAuxCanaux.php`
- `app/Jobs/SendNotificationPush.php`
- `resources/js/{echo.js,Composables/useRealtime.js,Components/UI/NotificationBadge.vue}`
- `tests/Feature/TempsReelTest.php`

### Vérifications

- Suite complète : **398 tests réussis, 2466 assertions**, 0 échec (393 / 2441 avant l'étape).
- Frontend : **18 tests réussis** ; `npm run build` réussi (920 modules). Chunk Echo 25,71 kB gzip chargé uniquement quand le service est configuré. JavaScript principal 120,76 kB (stable).
- `vendor/bin/pint --dirty --format agent` : aucun écart.

### Non vérifié

- Aucune connexion Pusher/Reverb réelle n'a été testée : les variables restent vides dans `.env.example`, le driver par défaut reste `log`. À configurer par l'utilisateur pour la production.
- Le badge temps réel n'a pas été vérifié dans un navigateur.

## Étape 7 — Types de messe (26 novembre 2026)

### Résultat

- Table `types_messe` (paroisse, nom unique par paroisse, description, offrande indicative, actif), modèle, factory, policy et permission `types.messe.gerer` (admin/super uniquement ; jamais attribuée par défaut au secrétariat).
- Interface `/admin/types-messe` : création, modification, désactivation/réactivation, suppression, journal d'activité.
- Types personnalisés actifs proposés dans le formulaire public d'intention, la liste des intentions, le formulaire des horaires et les exports PDF/Word. Les types inactifs ne sont plus proposés ni acceptés. Les types historiques (`defunt`, `sante`, …) restent disponibles.
- `typeLabel()` résout le libellé d'un type personnalisé dans sa paroisse (aucun croisement inter-paroisses). Attention : l'union des tableaux de types utilise `+` et non `array_merge` afin de préserver les clés numériques des identifiants.

### Fichiers principaux créés

- `database/migrations/2026_11_26_123850_create_types_messe_table.php`
- `app/Models/TypeMesse.php`, `app/Policies/TypeMessePolicy.php`, factory
- `app/Http/Requests/Admin/TypeMesse/*`, `app/Http/Controllers/Admin/TypeMesseController.php`
- `resources/js/Pages/Admin/TypesMesse/Index.vue`
- `tests/Feature/TypesMesseTest.php`

### Vérifications finales (toutes étapes)

- Suite PHP complète : **403 tests réussis, 2512 assertions**, 0 échec (398 / 2466 avant l'étape).
- Frontend : **19 tests réussis** ; `npm run build` réussi (921 modules). JavaScript principal 120,76 → 120,79 kB gzip (+0,03), page intentions admin 5,69 → 5,59 kB, nouveaux chunks : types de messe 1,92 kB, Echo 25,71 kB (à la demande).
- `vendor/bin/pint --dirty --format agent` : aucun écart.
- Aucune donnée personnelle, aucun secret et aucun contenu de message dans les charges utiles temps réel, les journaux ou les notifications Web Push.

### Non vérifié

- Le rendu visuel des pages (créneaux, calendrier, carte, messages, export, types de messe) n'a pas été ouvert dans un navigateur : à tester par l'utilisateur.
- Pusher/Reverb, VAPID et l'envoi réel de Web Push restent à configurer dans `.env` à partir des variables vides de `.env.example` (`config:clear` après modification).
- `composer audit` signale 5 avis de sécurité sur 3 paquets (dont les dépendances d'export) : à examiner avant la mise en production.

## Corrections après retour utilisateur (26 novembre 2026)

1. **Créneau invisible pour le fidèle** : le seul créneau de la paroisse 4 (27/11, 09:00) portait déjà un rendez-vous **validé**. Il était donc marqué `reserve` et masqué par la page publique. La page affiche désormais aussi les créneaux indisponibles, désactivés et libellés « Déjà réservé » / « Indisponible ».
2. **Aucune notification chez le curé** : il n'existait qu'un événement diffusion (temps réel) sans trace persistante. Ajout d'un compteur `menu.rendezvous_nouveaux` (demandes `en_attente`) avec badge sur le menu « Rendez-vous », et d'un Web Push `SendNotificationPush` à chaque nouvelle demande.
3. **Déplacement sans créneau libre** : le formulaire propose désormais « Créer un nouveau créneau à cette date » (date + heure de début/fin). Le contrôleur crée un créneau ponctuel attribué au curé puis déplace le rendez-vous. L'heure de début est obligatoire dans ce mode.
4. **Accès au message au curé** : bouton « Écrire au curé » ajouté sur la page publique de la paroisse. Rappel : la page est réservée aux utilisateurs connectés ; une fois connecté, le fidèle peut écrire à tout moment (option anonyme disponible).
5. **`.env` Pusher** : `BROADCAST_CONNECTION=pusher`, `PUSHER_APP_ID`, `PUSHER_APP_KEY`, `PUSHER_APP_SECRET` et `PUSHER_APP_CLUSTER=eu` sont renseignés ; aucun cache de configuration présent et `config:show broadcasting.default` renvoie bien `pusher`. La configuration est correcte. La réception dépend de la session ouverte dans le navigateur (Echo) et/ou de l'acceptation des notifications Web Push sur `/p/{slug}/app`.

### Vérifications après corrections

- Tests ciblés : **4 tests réussis, 29 assertions** (`RendezVousCorrectionsTest`).
- Suite complète : **432 tests réussis, 2737 assertions** au dernier lancement. Deux lancements intermédiaires ont reproduit l'instabilité déjà documentée (cache/time leaks entre tests), sans lien avec ces corrections.
- Frontend : **19 tests réussis** ; `npm run build` réussi (931 modules).
- `vendor/bin/pint --dirty --format agent` : aucun écart.


