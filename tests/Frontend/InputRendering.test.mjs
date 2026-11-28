import assert from 'node:assert/strict';
import { existsSync, readFileSync, readdirSync } from 'node:fs';
import { test } from 'node:test';
import { fileURLToPath } from 'node:url';
import { compileScript, parse } from 'vue/compiler-sfc';
import * as Vue from 'vue';
import { renderToString } from 'vue/server-renderer';
import { accentVars, contrastRatio, contrastWithWhite, hexToRgb, meetsMinimumContrast } from '../../resources/js/Composables/accent.js';

const inputPath = fileURLToPath(new URL('../../resources/js/Components/UI/Input.vue', import.meta.url));
const source = readFileSync(inputPath, 'utf8');
const compiled = compileScript(parse(source, { filename: inputPath }).descriptor, {
  id: 'input-rendering-test',
  inlineTemplate: true,
}).content;

const vueImports = [...compiled.matchAll(/^import \{([\s\S]*?)\} from ["']vue["'];?$/gm)];
const bindings = [];
let componentSource = compiled;

for (const vueImport of vueImports) {
  for (const binding of vueImport[1].split(',').map((item) => item.trim()).filter(Boolean)) {
    const [exportName, localName] = binding.split(/\s+as\s+/);
    bindings.push([exportName, localName || exportName]);
  }

  componentSource = componentSource.replace(vueImport[0], '');
}

componentSource = componentSource.replace('export default', 'return');

const Input = new Function(
  ...bindings.map(([, localName]) => localName),
  componentSource,
)(...bindings.map(([exportName]) => Vue[exportName]));

test('Input renders supported types and optional label, error, prefix, and suffix combinations', async () => {
  const types = {
    text: 'Texte',
    time: '09:30',
    email: 'paroisse@example.com',
    password: 'mot-de-passe',
    color: '#1E40AF',
  };
  let renderedCombinations = 0;

  for (const [type, value] of Object.entries(types)) {
    for (const withLabel of [false, true]) {
      for (const withError of [false, true]) {
        for (const withPrefix of [false, true]) {
          for (const withSuffix of [false, true]) {
            const props = { type, modelValue: value, id: 'test-input' };
            const slots = {};

            if (withLabel) {
              props.label = 'Champ';
            }

            if (withError) {
              props.error = 'Valeur invalide';
            }

            if (withPrefix) {
              slots.prefix = () => Vue.h('span', 'Préfixe');
            }

            if (withSuffix) {
              slots.suffix = () => Vue.h('span', 'Suffixe');
            }

            const warnings = [];
            const app = Vue.createSSRApp({
              render: () => Vue.h(Input, props, slots),
            });

            app.config.warnHandler = (message) => warnings.push(message);
            app.config.errorHandler = (error) => {
              throw error;
            };

            const html = await renderToString(app);

            assert.match(html, new RegExp(`type="${type}"`));
            assert.equal(html.includes('Champ'), withLabel);
            assert.equal(html.includes('Valeur invalide'), withError);
            assert.equal(html.includes('Préfixe'), withPrefix);
            assert.equal(html.includes('Suffixe'), withSuffix);
            assert.equal(html.includes('pl-10'), withPrefix);
            assert.equal(html.includes('pr-10'), withSuffix);
            assert.deepEqual(warnings, []);
            renderedCombinations++;
          }
        }
      }
    }
  }

  assert.equal(renderedCombinations, 80);
});

test('Phase 1 and Phase 2 pages compile as Vue single-file components', () => {
  const pages = [
    '../../resources/js/Pages/Admin/Annonces/Index.vue',
    '../../resources/js/Pages/Admin/Annonces/Form.vue',
    '../../resources/js/Pages/Admin/Horaires/Index.vue',
    '../../resources/js/Pages/Admin/Liturgie/Index.vue',
    '../../resources/js/Pages/Admin/Creneaux/Index.vue',
    '../../resources/js/Pages/Admin/RendezVous/Index.vue',
    '../../resources/js/Pages/Admin/RendezVous/Calendrier.vue',
    '../../resources/js/Pages/Public/RendezVous/Index.vue',
    '../../resources/js/Pages/Public/Carte.vue',
    '../../resources/js/Components/Public/ParoisseMap.vue',
    '../../resources/js/Components/Admin/CoordinatesPicker.vue',
    '../../resources/js/Components/UI/NotificationBadge.vue',
    '../../resources/js/Pages/Admin/TypesMesse/Index.vue',
    '../../resources/js/Pages/Fidele/Messages.vue',
    '../../resources/js/Pages/Admin/Intentions/Index.vue',
    '../../resources/js/Pages/Admin/Intentions/Show.vue',
    '../../resources/js/Pages/Admin/Intentions/Feuille.vue',
    '../../resources/js/Components/UI/ThemeToggle.vue',
    '../../resources/js/Components/Public/AuthImageCarousel.vue',
    '../../resources/js/Pages/Welcome.vue',
    '../../resources/js/Pages/Auth/Register.vue',
    '../../resources/js/Pages/Fidele/Compte.vue',
    '../../resources/js/Pages/Public/ChoisirParoisse.vue',
    '../../resources/js/Pages/Public/Paroisse.vue',
    '../../resources/js/Pages/Public/AppInstall.vue',
    '../../resources/js/Pages/Public/Annonces/Index.vue',
    '../../resources/js/Pages/Public/Annonces/Show.vue',
    '../../resources/js/Pages/Public/Intentions/Nouvelle.vue',
    '../../resources/js/Pages/Public/Intentions/Confirmation.vue',
    '../../resources/js/Pages/Public/Intentions/Suivi.vue',
    '../../resources/js/Components/Public/HeroSection.vue',
    '../../resources/js/Layouts/AdminLayout.vue',
    '../../resources/js/Pages/Profile/Edit.vue',
    '../../resources/js/Pages/Profile/Partials/UpdateProfileInformationForm.vue',
    '../../resources/js/Pages/Profile/Partials/UpdatePasswordForm.vue',
    '../../resources/js/Pages/Profile/Partials/DeleteUserForm.vue',
  ];

  for (const relativePath of pages) {
    const path = fileURLToPath(new URL(relativePath, import.meta.url));
    const source = readFileSync(path, 'utf8');
    const parsed = parse(source, { filename: path });
    assert.deepEqual(parsed.errors, []);

    const compiled = compileScript(parsed.descriptor, {
      id: `phase1-${relativePath}`,
      inlineTemplate: true,
    });
    assert.equal(typeof compiled.content, 'string');
  }
});

test('Phase 2 public intention forms keep the anti-spam protections and plain text', () => {
  const formPages = [
    '../../resources/js/Pages/Public/Intentions/Nouvelle.vue',
    '../../resources/js/Pages/Public/Intentions/Suivi.vue',
  ];

  for (const relativePath of formPages) {
    const path = fileURLToPath(new URL(relativePath, import.meta.url));
    const source = readFileSync(path, 'utf8');

    assert.ok(source.includes('reference_colis'), `${relativePath} doit contenir le honeypot reference_colis`);
    assert.ok(source.includes('tabindex="-1"'), `${relativePath} doit retirer le honeypot du parcours clavier`);
    assert.ok(source.includes('autocomplete="off"'), `${relativePath} doit désactiver l'autocomplétion du honeypot`);
    assert.ok(source.includes('aria-hidden="true"'), `${relativePath} doit masquer le honeypot aux lecteurs d'écran`);
    assert.ok(source.includes('form_token'), `${relativePath} doit transporter le jeton signé form_token`);
    assert.ok(source.includes('{{'), `${relativePath} doit rendre les données en texte brut via {{ }}`);
    assert.ok(!source.includes('v-html'), `${relativePath} ne doit jamais utiliser v-html`);
  }

  const confirmationPath = fileURLToPath(new URL('../../resources/js/Pages/Public/Intentions/Confirmation.vue', import.meta.url));
  const confirmationSource = readFileSync(confirmationPath, 'utf8');

  assert.ok(!confirmationSource.includes('v-html'), 'La confirmation ne doit jamais utiliser v-html');
  assert.ok(confirmationSource.includes('{{ code }}'), 'La confirmation doit afficher le code en texte brut');
  assert.equal(
    (confirmationSource.match(/\{\{\s*code\s*\}\}/g) || []).length,
    1,
    'La confirmation ne doit afficher le code qu’une seule fois',
  );
});

test('Registration form keeps anti-spam protections and asks for email and optional phone', () => {
  const path = fileURLToPath(new URL('../../resources/js/Pages/Auth/Register.vue', import.meta.url));
  const source = readFileSync(path, 'utf8');

  assert.ok(source.includes('reference_colis'), 'Le formulaire doit contenir le honeypot reference_colis');
  assert.ok(source.includes('tabindex="-1"'), 'Le honeypot doit être hors du parcours clavier');
  assert.ok(source.includes('autocomplete="off"'), 'Le honeypot doit désactiver l’autocomplétion');
  assert.ok(source.includes('aria-hidden="true"'), 'Le honeypot doit être masqué aux lecteurs d’écran');
  assert.ok(source.includes('form_token'), 'Le formulaire doit transporter le jeton signé');
  assert.ok(source.includes('type="email"'), 'L’adresse e-mail est l’identifiant');
  assert.ok(source.includes('type="tel"'), 'Le téléphone reste facultatif');
  assert.ok(source.includes('minlength="12"'), 'Le mot de passe doit rester long');
  assert.ok(!source.includes('v-html'), 'Le formulaire ne doit jamais utiliser v-html');

  const loginPath = fileURLToPath(new URL('../../resources/js/Pages/Auth/Login.vue', import.meta.url));
  const login = readFileSync(loginPath, 'utf8');
  assert.ok(login.includes("route('register')"), 'La connexion doit proposer la création de compte fidèle');
});

test('Booking pages keep the parish isolation, honeypot and plain-text rendering', () => {
  const publicPath = fileURLToPath(new URL('../../resources/js/Pages/Public/RendezVous/Index.vue', import.meta.url));
  const publicSource = readFileSync(publicPath, 'utf8');

  assert.ok(publicSource.includes('reference_colis'), 'Le formulaire public doit contenir le honeypot');
  assert.ok(publicSource.includes('tabindex="-1"'), 'Le honeypot doit être hors du parcours clavier');
  assert.ok(publicSource.includes('autocomplete="off"'), 'Le honeypot doit désactiver l’autocomplétion');
  assert.ok(publicSource.includes('form_token'), 'Le jeton signé doit être transmis');
  assert.ok(publicSource.includes("route('paroisse.rendezvous.store', props.paroisse.slug)"), 'La demande doit cibler la paroisse affichée');
  assert.ok(publicSource.includes('{{'), 'Les données doivent être rendues en texte brut');
  assert.ok(!publicSource.includes('v-html'), 'Aucune page de rendez-vous ne doit utiliser v-html');
  assert.ok(publicSource.includes('Déjà réservé'), 'Un créneau réservé doit rester visible avec un libellé explicite');
  assert.ok(publicSource.includes(':disabled="!occurrence.disponible"'), 'Un créneau indisponible ne doit pas être sélectionnable');

  const calendrierSource = readFileSync(fileURLToPath(new URL('../../resources/js/Pages/Admin/RendezVous/Calendrier.vue', import.meta.url)), 'utf8');

  assert.ok(calendrierSource.includes('nouveau_creneau'), 'Le calendrier doit pouvoir créer un créneau lors du déplacement');
  assert.ok(calendrierSource.includes('Créer un nouveau créneau à cette date'), 'L’option de création doit être explicite');

  const adminSource = readFileSync(fileURLToPath(new URL('../../resources/js/Pages/Admin/RendezVous/Index.vue', import.meta.url)), 'utf8');
  assert.ok(adminSource.includes("route('admin.rendezvous.valider'"), 'La validation doit utiliser la route admin');
  assert.ok(adminSource.includes("route('admin.rendezvous.deplacer'"), 'Le déplacement doit utiliser la route admin');
  assert.ok(adminSource.includes('{{ demande.motif }}'), 'Le motif doit rester du texte brut');
  assert.ok(adminSource.includes('nouveau_creneau'), 'La liste doit pouvoir créer un créneau lors du déplacement');

  const navigation = readFileSync(fileURLToPath(new URL('../../resources/js/Composables/adminNavigation.js', import.meta.url)), 'utf8');
  assert.ok(navigation.includes("permission: 'rendezvous.gerer'"), 'Les menus doivent être protégés par la permission dédiée');
});

test('Message to the cure and faithful notifications keep anonymity and plain text', () => {
  const messagePath = fileURLToPath(new URL('../../resources/js/Pages/Fidele/Messages.vue', import.meta.url));
  const message = readFileSync(messagePath, 'utf8');

  assert.ok(message.includes('ConversationThread'), 'Le message au curé s’écrit directement dans la conversation');
  assert.ok(message.includes("statut === 'en_attente'"), 'L’attente d’acceptation du curé doit être expliquée');
  assert.ok(!message.includes('anonyme'), 'Le message anonyme n’existe plus : les retours anonymes passent par les avis');
  assert.ok(!message.includes('v-html'), 'Le message ne doit jamais utiliser v-html');

  const paroissePath = fileURLToPath(new URL('../../resources/js/Pages/Public/Paroisse.vue', import.meta.url));
  const paroisse = readFileSync(paroissePath, 'utf8');
  assert.ok(paroisse.includes("route('compte.messages'"), 'La page publique doit proposer l’accès direct au message au curé');

  const comptePath = fileURLToPath(new URL('../../resources/js/Pages/Fidele/Compte.vue', import.meta.url));
  const compte = readFileSync(comptePath, 'utf8');
  assert.ok(compte.includes('Prévenir sur WhatsApp'), 'Le bouton WhatsApp doit être proposé après un déplacement');
  assert.ok(compte.includes('NotificationBadge'), 'Le compte doit afficher le badge de notifications non lues');
  assert.ok(!compte.includes('v-html'), 'Les notifications ne doivent jamais utiliser v-html');
});

test('Nearby parishes map asks for consent, uses OpenStreetMap and keeps an annuary fallback', () => {
  const pagePath = fileURLToPath(new URL('../../resources/js/Pages/Public/Carte.vue', import.meta.url));
  const page = readFileSync(pagePath, 'utf8');

  assert.ok(page.includes('navigator.geolocation.getCurrentPosition'), 'La géolocalisation doit être demandée via le navigateur');
  assert.ok(page.includes('paroisses.proches'), 'La position doit être envoyée à la page des paroisses proches');
  assert.ok(page.includes('Localisation refusée'), 'Un message de repli doit être affiché si la localisation est refusée');
  assert.ok(page.includes('Annuaire complet'), 'L’annuaire doit rester accessible sans géolocalisation');
  assert.ok(page.includes('{{ paroisse.nom }}'), 'Les noms doivent être rendus en texte brut');
  assert.ok(!page.includes('v-html'), 'La carte ne doit jamais utiliser v-html');

  const mapPath = fileURLToPath(new URL('../../resources/js/Components/Public/ParoisseMap.vue', import.meta.url));
  const map = readFileSync(mapPath, 'utf8');
  assert.ok(map.includes("await import('leaflet')"), 'Leaflet doit être chargé à la demande');
  assert.ok(map.includes('tile.openstreetmap.org'), 'La carte doit utiliser OpenStreetMap');
  assert.ok(map.includes('textContent'), 'Les infobulles doivent être construites en texte brut');

  const pickerPath = fileURLToPath(new URL('../../resources/js/Components/Admin/CoordinatesPicker.vue', import.meta.url));
  const picker = readFileSync(pickerPath, 'utf8');
  assert.ok(picker.includes("update:latitude"), 'Le sélecteur doit remettre à jour les coordonnées');
  assert.ok(picker.includes("await import('leaflet')"), 'Le sélecteur admin doit charger Leaflet à la demande');
});

test('Cure WhatsApp link is editable by the admin and shown on public booking pages', () => {
  const profilePath = fileURLToPath(new URL('../../resources/js/Pages/Profile/Partials/UpdateProfileInformationForm.vue', import.meta.url));
  const profile = readFileSync(profilePath, 'utf8');
  assert.ok(profile.includes("user.role === 'admin'"), 'Seul le curé/admin doit voir le champ WhatsApp');
  assert.ok(profile.includes('whatsapp_cure_url'), 'Le champ du lien WhatsApp du curé doit être présent');

  for (const page of ['Public/Paroisse.vue', 'Public/RendezVous/Index.vue']) {
    const source = readFileSync(fileURLToPath(new URL(`../../resources/js/Pages/${page}`, import.meta.url)), 'utf8');
    assert.ok(source.includes('cure_whatsapp_url'), `${page} doit recevoir le lien du curé`);
    assert.ok(source.includes('target="_blank"'), `${page} doit ouvrir WhatsApp dans un nouvel onglet`);
    assert.ok(source.includes('rel="noopener noreferrer"'), `${page} doit sécuriser l’ouverture du lien`);
  }

  const helper = readFileSync(fileURLToPath(new URL('../../resources/js/Components/Public/ParoisseMap.vue', import.meta.url)), 'utf8');
  assert.ok(!helper.includes('v-html'), 'Aucun composant de carte ne doit utiliser v-html');
});

test('Intention export offers PDF and DOCX with period, status and type filters', () => {
  const source = readFileSync(fileURLToPath(new URL('../../resources/js/Pages/Admin/Intentions/Index.vue', import.meta.url)), 'utf8');

  assert.ok(source.includes("route('admin.intentions.export'"), 'Les exports doivent utiliser la route admin protégée');
  assert.ok(source.includes("urlExport('pdf')"), 'Le bouton PDF doit être présent');
  assert.ok(source.includes("urlExport('docx')"), 'Le bouton Word doit être présent');
  assert.ok(source.includes('exportFiltres.debut') && source.includes('exportFiltres.fin'), 'La période doit être filtrable');
  assert.ok(source.includes('exportFiltres.statut') && source.includes('exportFiltres.type'), 'Le statut et le type doivent être filtrables');
});

test('Realtime client is lazy, scoped to private channels and degrades gracefully', () => {
  const echo = readFileSync(fileURLToPath(new URL('../../resources/js/echo.js', import.meta.url)), 'utf8');
  assert.ok(echo.includes("broadcaster: 'pusher'"), 'Echo doit utiliser le protocole Pusher/Reverb');
  assert.ok(!echo.includes('secret'), 'Aucun secret ne doit être embarqué côté client');

  const composable = readFileSync(fileURLToPath(new URL('../../resources/js/Composables/useRealtime.js', import.meta.url)), 'utf8');
  assert.ok(composable.includes("await import('@/echo')"), 'Echo doit être chargé à la demande');
  assert.ok(composable.includes('user.${utilisateur.id}'), 'Le canal utilisateur doit être privé et personnel');
  assert.ok(composable.includes('paroisse.${utilisateur.paroisse_id}'), 'Le canal paroisse doit être limité à la paroisse');
  assert.ok(composable.includes('router.reload'), 'Les notifications doivent être rafraîchies après un événement');
  assert.ok(composable.includes('catch'), 'Un service indisponible ne doit pas casser la page');

  const badge = readFileSync(fileURLToPath(new URL('../../resources/js/Components/UI/NotificationBadge.vue', import.meta.url)), 'utf8');
  assert.ok(badge.includes('nonLues'), 'Le badge doit afficher le nombre de notifications non lues');
});

test('Custom mass types are managed by the parish and reused in forms and exports', () => {
  const admin = readFileSync(fileURLToPath(new URL('../../resources/js/Pages/Admin/TypesMesse/Index.vue', import.meta.url)), 'utf8');
  assert.ok(admin.includes("route('admin.types-messe.store')"), 'La création doit utiliser la route admin');
  assert.ok(admin.includes('offrande'), 'L’offrande indicative doit être saisissable');
  assert.ok(admin.includes('Désactiver'), 'La désactivation doit être possible');

  const intention = readFileSync(fileURLToPath(new URL('../../resources/js/Pages/Admin/Intentions/Index.vue', import.meta.url)), 'utf8');
  assert.ok(intention.includes('props.types'), 'Le filtre d’export doit inclure les types de la paroisse');
  assert.ok(intention.includes("route('admin.intentions.export'"), 'L’export doit être accessible');

  const horaires = readFileSync(fileURLToPath(new URL('../../resources/js/Pages/Admin/Horaires/Index.vue', import.meta.url)), 'utf8');
  assert.ok(horaires.includes('typeOptions'), 'Les horaires doivent proposer les types de la paroisse');
});

test('App install page renders plain text, stores the parish locally and loads PWA code on demand', () => {
  const path = fileURLToPath(new URL('../../resources/js/Pages/Public/AppInstall.vue', import.meta.url));
  const source = readFileSync(path, 'utf8');

  assert.ok(!source.includes('v-html'), 'La page d’installation ne doit jamais utiliser v-html');
  assert.ok(source.includes('{{ paroisse.nom }}'), 'Le nom de la paroisse doit être rendu en texte brut');
  assert.ok(source.includes('localStorage.setItem(\'paroisses_paroisse_slug\''), 'La paroisse doit être conservée localement');
  assert.ok(source.includes('await import(\'@/pwa\')'), 'Le code PWA doit être chargé dynamiquement');
  assert.ok(source.includes('Notification.requestPermission()'), 'L’activation doit demander l’autorisation');
});

test('Home page uses the local image and routes parishioners through the stored parish', () => {
  const welcomePath = fileURLToPath(new URL('../../resources/js/Pages/Welcome.vue', import.meta.url));
  const welcome = readFileSync(welcomePath, 'utf8');

  assert.ok(welcome.includes("/image/t%C3%A9l%C3%A9chargement.jpg"), 'L’accueil doit utiliser l’image locale fournie');
  assert.ok(welcome.includes("localStorage.getItem('paroisses_paroisse_slug')"), 'L’accueil doit lire la paroisse mémorisée');
  assert.ok(welcome.includes("route('paroisses.choisir')"), 'Sans paroisse mémorisée, l’accueil doit proposer le choix');
  assert.ok(welcome.includes('acces_equipe'), 'Le lien d’équipe doit être conditionné au rôle');
  assert.ok(welcome.includes("acces_equipe === 'connexion'"), 'Un visiteur ne doit voir qu’un discret lien de connexion');
  assert.ok(welcome.includes('Administration'), 'Le bouton d’administration reste présent pour les admins');
  assert.ok(!welcome.includes('canRegister'), 'Aucun lien d’inscription ne doit être proposé');
  assert.ok(welcome.includes('absolute inset-0'), 'L’image doit occuper tout l’écran en fond');
  assert.ok(welcome.includes('object-cover'), 'L’image de fond doit couvrir l’écran');
  assert.ok(welcome.includes('ThemeToggle'), 'Le changement de thème doit être accessible depuis l’accueil');
  assert.ok(welcome.includes('<video'), 'L’accueil doit pouvoir afficher une vidéo de fond');
  assert.ok(welcome.includes('muted'), 'La vidéo doit être muette pour pouvoir démarrer automatiquement');
  assert.ok(welcome.includes('playsinline'), 'La vidéo doit rester en ligne sur mobile');
  assert.ok(welcome.includes("accueil_video: { type: String"), 'La prop vidéo doit porter le même nom que côté serveur');
  assert.ok(welcome.includes('imageAccueil'), 'L’image doit rester en repli (et en poster)');
  assert.ok(welcome.includes('video.muted = true'), 'La lecture automatique doit forcer muted sur l’élément DOM');
  assert.ok(welcome.includes('video.play()'), 'La lecture doit être lancée explicitement');

  const choicePath = fileURLToPath(new URL('../../resources/js/Pages/Public/ChoisirParoisse.vue', import.meta.url));
  const choice = readFileSync(choicePath, 'utf8');

  assert.ok(choice.includes("localStorage.setItem('paroisses_paroisse_slug'"), 'Le choix doit mémoriser la paroisse');
  assert.ok(choice.includes("route('paroisse.show', slug)"), 'Le choix doit rediriger vers la page publique');
  assert.ok(!choice.includes('v-html'), 'La liste des paroisses ne doit jamais utiliser v-html');
});

test('JS WCAG contrast agrees with the PHP rule and builds RGB accent variables', () => {
  for (const color of ['#1E40AF', '#7C3AED', '#C2410C', '#A16207', '#4D7C0F', '#047857', '#155E75', '#115E59']) {
    assert.equal(meetsMinimumContrast(color), true, `${color} doit passer le seuil 4.5:1`);
    assert.ok(contrastWithWhite(color) >= 4.5);
  }

  for (const color of ['#059669', '#EA580C', '#CA8A04', '#65A30D', '#0891B2', '#FFD700']) {
    assert.equal(meetsMinimumContrast(color), false, `${color} doit être rejeté`);
  }

  assert.deepEqual(accentVars('#1E40AF'), {
    '--accent': '30 64 175',
    '--accent-hover': '27 58 158',
    '--accent-soft': '228 232 245',
    '--on-accent': '255 255 255',
  });
});

test('Profile uses the project admin layout and no Breeze layout remains', () => {
  const profilePath = fileURLToPath(new URL('../../resources/js/Pages/Profile/Edit.vue', import.meta.url));
  const profile = readFileSync(profilePath, 'utf8');

  assert.ok(profile.includes("import AdminLayout from '@/Layouts/AdminLayout.vue'"));
  assert.ok(profile.includes('<AdminLayout>'));
  assert.ok(!profile.includes('AuthenticatedLayout'), 'Le layout Breeze ne doit plus être utilisé');

  const removed = [
    '../../resources/js/Layouts/AuthenticatedLayout.vue',
    '../../resources/js/Components/ApplicationLogo.vue',
    '../../resources/js/Components/NavLink.vue',
    '../../resources/js/Components/ResponsiveNavLink.vue',
    '../../resources/js/Components/Dropdown.vue',
    '../../resources/js/Components/DropdownLink.vue',
    '../../resources/js/Components/Modal.vue',
    '../../resources/js/Components/DangerButton.vue',
    '../../resources/js/Components/SecondaryButton.vue',
  ];

  for (const relativePath of removed) {
    assert.equal(
      existsSync(fileURLToPath(new URL(relativePath, import.meta.url))),
      false,
      `${relativePath} doit être supprimé (plus aucune référence)`,
    );
  }
});

test('Hero overlays keep text readable over both light and dark banners', () => {
  const melanger = (first, second, alpha) => {
    const a = hexToRgb(first);
    const b = hexToRgb(second);
    const canal = (key) => Math.round(a[key] * alpha + b[key] * (1 - alpha));

    return `#${[canal('r'), canal('g'), canal('b')]
      .map((value) => value.toString(16).padStart(2, '0'))
      .join('')}`.toUpperCase();
  };

  const images = ['#FFFFFF', '#000000'];
  const textes = { clair: '#111827', sombre: '#FFFFFF' };
  const calques = {
    clair: { couleur: '#FDFCFA', opacites: [0.95, 0.75], texte: 'clair' },
    sombre: { couleur: '#0B1B3A', opacites: [0.9, 0.7], texte: 'sombre' },
  };

  for (const [mode, calque] of Object.entries(calques)) {
    for (const image of images) {
      for (const opacite of calque.opacites) {
        const fond = melanger(calque.couleur, image, opacite);
        assert.ok(
          contrastRatio(fond, textes[calque.texte]) >= 4.5,
          `Contraste insuffisant en mode ${mode} sur ${image} avec une opacité de ${opacite}`,
        );
      }
    }
  }

  const heroPath = fileURLToPath(new URL('../../resources/js/Components/Public/HeroSection.vue', import.meta.url));
  const hero = readFileSync(heroPath, 'utf8');

  const defilante = readFileSync(fileURLToPath(new URL('../../resources/js/Components/Public/BanniereDefilante.vue', import.meta.url)), 'utf8');
  assert.ok(defilante.includes("'eager'"), 'La première bannière du hero doit être chargée sans attendre');
  assert.ok(defilante.includes('object-cover'), 'La bannière doit couvrir toute la section');
  assert.ok(!defilante.includes('<button'), 'Les visiteurs n’ont aucun bouton : le défilement se règle côté administration');
  assert.ok(defilante.includes('prefers-reduced-motion'), 'Le défilement respecte la préférence de mouvement réduit');
  assert.ok(hero.includes('backdrop-blur-md'), 'La carte prochaine messe doit rester lisible avec un léger flou');
  assert.ok(hero.includes('dark:opacity-100'), 'Le calque Sombre doit être actif en mode sombre');
  assert.ok(hero.includes('dark:opacity-0'), 'Le calque clair doit être masqué en mode sombre');
});

test('Admin layout has one theme toggle, one logout control and a mobile-safe header', () => {
  const layoutPath = fileURLToPath(new URL('../../resources/js/Layouts/AdminLayout.vue', import.meta.url));
  const layout = readFileSync(layoutPath, 'utf8');

  assert.equal((layout.match(/<ThemeToggle/g) || []).length, 1, 'Un seul bouton de thème dans l’application');
  assert.equal((layout.match(/aria-label="Déconnexion"/g) || []).length, 1, 'Une seule déconnexion, dans l’en-tête');
  assert.ok(!layout.includes('<Dropdown'), 'Le bloc utilisateur ne doit plus proposer de menu de déconnexion');
  assert.ok(layout.includes('safe-area-inset-top'), 'L’en-tête mobile respecte la zone sûre du haut');
  assert.ok(!layout.includes('Navigation mobile'), 'Plus de barre du bas : le menu s’ouvre depuis l’en-tête');
  assert.ok(layout.includes('grid-cols-[auto_1fr_auto]'), 'L’en-tête mobile utilise trois zones');
  assert.ok(layout.includes('buildAdminNavigation'), 'Le menu vient de la définition centralisée');

  const configPath = fileURLToPath(new URL('../../resources/js/Composables/adminNavigation.js', import.meta.url));
  const config = readFileSync(configPath, 'utf8');
  const icons = [...config.matchAll(/from '@\/Components\/Icons\/([\w]+)\.vue'/g)].map((match) => match[1]);

  assert.equal(icons.length, 26, 'Vingt-six icônes de menu, chacune importée une seule fois');
  assert.equal(new Set(icons).size, icons.length, 'Aucune icône ne doit être partagée par deux entrées');
  assert.ok(config.includes("key: 'profil'"), 'Le profil doit être accessible depuis le menu');
  assert.ok(config.includes("pattern: '*.profile.edit'"), 'Le profil doit être actif dans les deux espaces');
  assert.ok(
    config.includes("superAdmin ? 'super.profile.edit' : 'admin.profile.edit'"),
    'Le menu du super admin doit mener à /super, celui de l’équipe à /admin',
  );
});

test('Profile forms use project components with readable dark-mode text', () => {
  const partials = [
    '../../resources/js/Pages/Profile/Partials/UpdateProfileInformationForm.vue',
    '../../resources/js/Pages/Profile/Partials/UpdatePasswordForm.vue',
  ];

  for (const relativePath of partials) {
    const source = readFileSync(fileURLToPath(new URL(relativePath, import.meta.url)), 'utf8');

    assert.ok(source.includes("from '@/Components/UI/Input.vue'"), `${relativePath} doit utiliser le champ du projet`);
    assert.ok(source.includes("from '@/Components/UI/Button.vue'"), `${relativePath} doit utiliser le bouton du projet`);
    assert.ok(source.includes('dark:text-white'), `${relativePath} doit garder un texte lisible en mode sombre`);
    assert.ok(!source.includes('TextInput'), `${relativePath} ne doit plus utiliser le champ Breeze`);
    assert.ok(!source.includes('PrimaryButton'), `${relativePath} ne doit plus utiliser le bouton Breeze`);
  }

  const appPath = fileURLToPath(new URL('../../resources/js/app.js', import.meta.url));
  const bladePath = fileURLToPath(new URL('../../resources/views/app.blade.php', import.meta.url));

  assert.ok(!readFileSync(appPath, 'utf8').includes("|| 'Laravel'"), 'Le titre ne doit pas retomber sur Laravel');
  assert.ok(!readFileSync(bladePath, 'utf8').includes("'Laravel'"), 'La balise title ne doit pas retomber sur Laravel');
});

test('Auth pages show a rotating image panel on the field-free side', () => {
  const layoutPath = fileURLToPath(new URL('../../resources/js/Layouts/GuestLayout.vue', import.meta.url));
  const layout = readFileSync(layoutPath, 'utf8');

  assert.ok(layout.includes('AuthImageCarousel'), 'Le panneau sans champs doit afficher le carrousel');
  assert.ok(layout.includes('auth_images'), 'Le carrousel doit recevoir les images découvertes côté serveur');

  const carouselPath = fileURLToPath(new URL('../../resources/js/Components/Public/AuthImageCarousel.vue', import.meta.url));
  const carousel = readFileSync(carouselPath, 'utf8');

  assert.ok(carousel.includes('/image/t%C3%A9l%C3%A9chargement.jpg'), 'Le carrousel doit contenir l’image locale');
  assert.ok(carousel.includes('setInterval'), 'Le carrousel doit défilement automatique');
  assert.ok(carousel.includes('prefers-reduced-motion'), 'Le défilement doit respecter prefers-reduced-motion');
  assert.ok(carousel.includes('aria-label'), 'Les commandes du carrousel doivent être accessibles');
});

test('Statistics charts stay accessible, themable and free of financial data', () => {
  const dossier = fileURLToPath(new URL('../../resources/js/Components/Stats/', import.meta.url));
  const fichiers = readdirSync(dossier).filter((nom) => nom.endsWith('.vue'));
  const page = readFileSync(fileURLToPath(new URL('../../resources/js/Pages/Super/Statistiques.vue', import.meta.url)), 'utf8');

  assert.ok(fichiers.length >= 6, 'Les composants de graphiques doivent exister');

  for (const nom of [...fichiers.map((f) => `Components/Stats/${f}`), 'Pages/Super/Statistiques.vue']) {
    const source = readFileSync(fileURLToPath(new URL(`../../resources/js/${nom}`, import.meta.url)), 'utf8');

    assert.ok(!source.includes('v-html'), `${nom} ne doit jamais utiliser v-html`);
    assert.ok(!/#[0-9a-fA-F]{6}/.test(source), `${nom} ne doit coder aucune couleur : la palette vient des variables CSS`);
  }

  const canvas = readFileSync(`${dossier}ChartCanvas.vue`, 'utf8');
  assert.ok(canvas.includes('aria-label'), "Chaque graphique a une description pour les lecteurs d'écran");
  assert.ok(canvas.includes('prefers-reduced-motion') || readFileSync(fileURLToPath(new URL('../../resources/js/Composables/useStatsTheme.js', import.meta.url)), 'utf8').includes('prefers-reduced-motion'), 'Les animations respectent le mouvement réduit');

  const carte = readFileSync(`${dossier}CarteGraphique.vue`, 'utf8');
  assert.ok(carte.includes('Voir les données'), 'Chaque graphique propose ses données en tableau');
  assert.ok(carte.includes('Pas encore de données'), 'Chaque graphique a un état vide explicite');

  assert.ok(!/dons|quetes|montant|cotisation|finance/i.test(page.replace(/aucune donnée financière/gi, '').replace(/hors finances/gi, '')), "La page du super admin ne parle d'aucune donnée financière");
  assert.ok(!page.includes('/admin/dons') && !page.includes("route('admin."), 'Aucun lien vers une page financière');
});

test("l'éditeur de code ne charge Monaco que depuis jsDelivr, version épinglée, sans v-html", () => {
  const lire = (chemin) => readFileSync(fileURLToPath(new URL(`../../resources/js/${chemin}`, import.meta.url)), 'utf8');
  const fichiers = {
    page: lire('Pages/Support/Editeur.vue'),
    chargeur: lire('Composables/useMonaco.js'),
    arbre: lire('Components/Support/ArbreCode.vue'),
  };

  for (const [nom, contenu] of Object.entries(fichiers)) {
    assert.ok(!contenu.includes('v-html'), `Aucun v-html dans ${nom}`);
    assert.ok(!/\beval\(|new Function\(|innerHTML/.test(contenu), `Aucune exécution dynamique dans ${nom}`);

    const domaines = [...contenu.matchAll(/https?:\/\/([a-z0-9.-]+)/gi)].map((m) => m[1].toLowerCase());
    assert.ok(domaines.every((domaine) => domaine === 'cdn.jsdelivr.net'), `Seul cdn.jsdelivr.net est appelé dans ${nom} : ${domaines.join(', ')}`);
  }

  assert.match(fichiers.chargeur, /MONACO_VERSION = '\d+\.\d+\.\d+'/, 'La version de Monaco est épinglée');
  assert.ok(!/@latest|monaco-editor@\^|monaco-editor@~/.test(fichiers.chargeur), 'Aucune version flottante');
  assert.ok(fichiers.chargeur.includes('Blob'), 'Les workers passent par un blob');
  assert.ok(fichiers.page.includes('beforeunload'), 'Alerte avant de quitter avec des modifications non enregistrées');
  assert.ok(fichiers.page.includes('petitEcran'), "Lecture seule sur petit écran");
});

test('aucune boîte de dialogue native du navigateur dans le front', () => {
  const racine = fileURLToPath(new URL('../../resources/js/', import.meta.url));
  const fichiers = [];
  const parcourir = (dossier) => {
    for (const entree of readdirSync(dossier, { withFileTypes: true })) {
      const chemin = `${dossier}/${entree.name}`;
      if (entree.isDirectory()) parcourir(chemin);
      else if (/\.(vue|js)$/.test(entree.name)) fichiers.push(chemin);
    }
  };
  parcourir(racine);

  const fautifs = fichiers.filter((chemin) => /(^|[^.\w])(window\.)?(alert|confirm)\(/.test(readFileSync(chemin, 'utf8').replace(/\/\/.*$/gm, '')));
  assert.deepEqual(fautifs, [], 'Utiliser ConfirmDialog ou un message dans la page, jamais alert() ni confirm()');
});

test("le menu ne montre jamais une page sans la permission (ni grisée, ni avec un cadenas)", async () => {
  const { estVisible, aLaPermission } = await import('../../resources/js/Composables/navigationRegles.js');

  const pages = [
    { key: 'dons', scope: 'paroisse', permission: 'dons.gerer' },
    { key: 'avis', scope: 'paroisse', permission: 'avis.moderer' },
    { key: 'reglages', scope: 'paroisse', permission: 'paroisse.parametrer' },
    { key: 'activites', scope: 'plateforme', permission: 'journal.voir' },
    { key: 'equipe', scope: 'paroisse', roles: ['admin'] },
    { key: 'statistiques', scope: 'plateforme', superOnly: true },
    { key: 'agenda', scope: 'plateforme' },
  ];
  const visibles = (contexte) => pages.filter((page) => estVisible(page, { hasParoisse: true, ...contexte })).map((page) => page.key);

  assert.deepEqual(visibles({ role: 'secretariat', permissions: [] }), ['agenda'], 'Sans permission, seule la page ouverte à tous reste visible');
  assert.deepEqual(visibles({ role: 'secretariat', permissions: ['dons.gerer', 'avis.moderer'] }), ['dons', 'avis', 'agenda'], 'Chaque permission ouvre uniquement sa page');
  assert.ok(!visibles({ role: 'secretariat', permissions: ['dons.gerer', 'avis.moderer', 'paroisse.parametrer', 'journal.voir'] }).includes('equipe'), "La gestion de l'équipe reste au curé");
  assert.deepEqual(visibles({ role: 'admin', permissions: [] }), ['dons', 'avis', 'reglages', 'activites', 'equipe', 'agenda']);
  assert.deepEqual(visibles({ role: 'super_admin', permissions: [], hasParoisse: false }), ['activites', 'statistiques', 'agenda']);
  assert.equal(aLaPermission({ role: 'secretariat', permissions: ['dons.gerer'] }, 'quetes.gerer'), false);
  assert.equal(estVisible({ scope: 'paroisse' }, { role: 'secretariat', hasParoisse: false }), false, 'Pas de page de paroisse sans paroisse');

  const layout = readFileSync(fileURLToPath(new URL('../../resources/js/Layouts/AdminLayout.vue', import.meta.url)), 'utf8');
  const navigation = readFileSync(fileURLToPath(new URL('../../resources/js/Composables/adminNavigation.js', import.meta.url)), 'utf8');
  assert.ok(!layout.includes('item.locked') && !navigation.includes('locked'), 'Plus aucune entrée verrouillée dans le menu');
  assert.ok(navigation.includes('estVisible('), 'Le menu applique les règles de visibilité centralisées');
});
