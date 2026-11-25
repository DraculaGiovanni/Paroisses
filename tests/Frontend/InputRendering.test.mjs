import assert from 'node:assert/strict';
import { existsSync, readFileSync } from 'node:fs';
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
    '../../resources/js/Pages/Admin/Intentions/Index.vue',
    '../../resources/js/Pages/Admin/Intentions/Show.vue',
    '../../resources/js/Pages/Admin/Intentions/Feuille.vue',
    '../../resources/js/Components/UI/ThemeToggle.vue',
    '../../resources/js/Components/Public/AuthImageCarousel.vue',
    '../../resources/js/Pages/Welcome.vue',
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

  assert.ok(hero.includes('loading="eager"'), 'La bannière du hero doit être chargée sans attendre');
  assert.ok(hero.includes('object-cover'), 'La bannière doit couvrir toute la section');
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
  assert.ok(layout.includes('pb-bottom-nav'), 'Le contenu dégage la barre du bas');
  assert.ok(layout.includes('grid-cols-[auto_1fr_auto]'), 'L’en-tête mobile utilise trois zones');
  assert.ok(layout.includes('buildAdminNavigation'), 'Le menu vient de la définition centralisée');

  const configPath = fileURLToPath(new URL('../../resources/js/Composables/adminNavigation.js', import.meta.url));
  const config = readFileSync(configPath, 'utf8');
  const icons = [...config.matchAll(/from '@\/Components\/Icons\/([\w]+)\.vue'/g)].map((match) => match[1]);

  assert.equal(icons.length, 11, 'Onze entrées de menu, chacune avec son icône importée');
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
