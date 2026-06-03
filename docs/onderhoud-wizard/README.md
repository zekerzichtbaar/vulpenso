# Onderhoudsaanvraag wizard — productie-replicatie

De wizard bestaat uit **themacode** (gaat mee via git) en **Gravity Forms /
WP-configuratie** (zit in de database, niet in git). Onderstaande stappen
repliceren de configuratie op staging/productie.

## Wat zit al in de code (via deploy)
- ACF-block **Onderhoud wizard** (`app/Blocks/OnderhoudWizard.php`,
  `acf-json/group_onderhoud_wizard_block.json`,
  `resources/views/blocks/onderhoud-wizard.blade.php`).
- Form-styling in `resources/css/form.css` (dark/light, chips, drop-zone, grid).
- Gegeneraliseerde Gravity Forms-select-filter in `app/filters.php`.

## Te doen op productie (database/config)

Voer uit vanuit de WordPress-root (waar `wp` werkt).

### 1. Stap-2 formulier importeren
```bash
wp eval-file docs/onderhoud-wizard/import-form.php
```
Noteer het **form-ID** dat geprint wordt (bijv. `id=5`).

> Alle velden zijn optioneel. Merk = radio met "Anders"-optie; foto's = één
> multi-upload (max 3); leeftijd + laatste onderhoud = dropdowns naast elkaar;
> datumloze opzet, intro-tekst "Ketelinformatie" bovenaan.

### 2. Voltooi-pagina aanmaken
- Maak een pagina met slug **exact** `aanvraag-voltooien`.
- Voeg het block **Onderhoud wizard** toe.
- Kies onder tab *Formulier* het zojuist geïmporteerde formulier.

### 3. Conditionele redirect op het "Onderhoud"-formulier (stap 1)
- Controleer in `docs/onderhoud-wizard/set-confirmations.php` de CONFIG-waarden
  (form-ID van "Onderhoud", veld-ID's voor Naam/Telefoon/"Wat onderhouden",
  en de keuzewaarde `CV-ketel`). Deze kunnen per omgeving afwijken — check ze
  via `wp eval 'print_r(GFAPI::get_form(<id>)["fields"]);'`.
- Voer uit:
```bash
wp eval-file docs/onderhoud-wizard/set-confirmations.php
```

Resultaat:
- **CV-ketel** gekozen → redirect naar `/aanvraag-voltooien/?eid=…&naam=…&tel=…`
- **Airco / Warmtepomp / Ventilatie / Melders** → gewone bedankt-melding.

### 4. Opschonen
- Verwijder op `/plan-onderhoud/` het onderste Contact-block (en het bijbehorende
  losse "Onderhoud onderkant"-formulier) — alleen de bovenste CTA blijft.

## Verifiëren
1. Vul `/plan-onderhoud/` in met **CV-ketel** → je belandt op de voltooi-pagina
   met `eid`/`naam`/`tel` in de URL; de lead staat als inzending in stap 1.
2. Vul in met **Airco** → gewone bedankt-melding, geen redirect.
3. Op de voltooi-pagina: de verborgen velden `eid`/`naam`/`tel` worden uit de URL
   gevuld; de notificatiemail van stap 2 toont alles bij elkaar.
