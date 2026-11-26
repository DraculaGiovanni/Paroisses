#!/usr/bin/env node
/**
 * Génère un JSON liturgique par année avec romcal (calendrier France, locale fr).
 * À lancer EN LOCAL uniquement : jamais nécessaire en production.
 *
 * Usage :
 *   node generate.mjs                       # année en cours + 2 suivantes, contexte civil
 *   node generate.mjs --years=2026,2027     # années précises
 *   node generate.mjs --scope=liturgical    # année liturgique (1er dim. de l'Avent -> dernier samedi)
 *   node generate.mjs --out=../../database/liturgy
 */
import { createRequire } from 'node:module';
import { mkdirSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const require = createRequire(import.meta.url);
const Romcal = require('romcal');
const { France_Fr } = require('@romcal/calendar.france');

const here = dirname(fileURLToPath(import.meta.url));
const args = Object.fromEntries(
  process.argv.slice(2).map((arg) => {
    const [key, value = 'true'] = arg.replace(/^--/, '').split('=');
    return [key, value];
  }),
);

const currentYear = Number(
  new Intl.DateTimeFormat('en-CA', { timeZone: 'Africa/Porto-Novo', year: 'numeric' }).format(new Date()),
);
const years = args.years
  ? args.years.split(',').map(Number)
  : [currentYear, currentYear + 1, currentYear + 2];
const scope = args.scope === 'liturgical' ? 'liturgical' : 'gregorian';
const outDir = resolve(here, args.out ?? '../../database/liturgy');

const COLORS = { WHITE: 'blanc', GREEN: 'vert', RED: 'rouge', PURPLE: 'violet', ROSE: 'rose', BLACK: 'noir' };
const SEASONS = {
  ADVENT: ['avent', 'Avent'],
  CHRISTMAS_TIME: ['noel', 'Temps de Noël'],
  ORDINARY_TIME: ['ordinaire', 'Temps ordinaire'],
  LENT: ['careme', 'Carême'],
  PASCHAL_TRIDUUM: ['triduum', 'Triduum pascal'],
  EASTER_TIME: ['paques', 'Temps pascal'],
};
const RANKS = {
  SOLEMNITY: ['solennite', 'Solennité'],
  FEAST: ['fete', 'Fête'],
  SUNDAY: ['dimanche', 'Dimanche'],
  WEEKDAY: ['ferie', 'Férie'],
};

function rankOf(day) {
  if (day.rank === 'MEMORIAL') {
    return day.isOptional ? ['memoire_facultative', 'Mémoire facultative'] : ['memoire_obligatoire', 'Mémoire obligatoire'];
  }
  return RANKS[day.rank] ?? ['ferie', 'Férie'];
}

const lastSegment = (value) => (value ? String(value).split('_').pop() : null);

mkdirSync(outDir, { recursive: true });

for (const year of years) {
  const romcal = new Romcal({ localizedCalendar: France_Fr, scope });
  const calendar = await romcal.generateCalendar(year);

  const days = Object.keys(calendar).sort().map((date) => {
    const entries = calendar[date];
    const main = entries[0];
    const [season, seasonLabel] = SEASONS[main.seasons?.[0]] ?? SEASONS.ORDINARY_TIME;
    const [rank, rankLabel] = rankOf(main);
    const cycles = main.cycles ?? {};

    return {
      date,
      season,
      season_label: seasonLabel,
      season_week: main.calendar?.weekOfSeason ?? null,
      color: COLORS[main.colors?.[0]] ?? 'vert',
      rank,
      celebrations: entries.map((entry) => {
        const [entryRank, entryRankLabel] = rankOf(entry);
        return {
          name: entry.name,
          rank: entryRank,
          rank_label: entryRankLabel,
          color: COLORS[entry.colors?.[0]] ?? null,
          optional: Boolean(entry.isOptional),
          holy_day_of_obligation: Boolean(entry.isHolyDayOfObligation),
        };
      }),
      cycles: {
        sunday: lastSegment(cycles.sundayCycle),
        weekday: lastSegment(cycles.weekdayCycle),
        psalter: lastSegment(cycles.psalterWeek),
      },
    };
  });

  const file = resolve(outDir, `liturgie-${year}${scope === 'liturgical' ? '-liturgique' : ''}.json`);
  writeFileSync(
    file,
    JSON.stringify({ calendar: 'france', locale: 'fr', scope, year, generated_with: 'romcal 3.0.0-alpha.1', days }, null, 1),
  );
  console.log(`${file} — ${days.length} jours`);
}
