# Onderhoudsaanvraag wizard — productie-replicatie

De wizard bestaat uit **themacode** (gaat mee via git) en **Gravity Forms /
WP-configuratie** (zit in de database, niet in git). Onderstaande stappen
repliceren de configuratie op staging/productie.

## Wat zit al in de code (via deploy)
- ACF-block **Onderhoud wizard** (`app/Blocks/OnderhoudWizard.php`,
  `acf-json/group_onderhoud_wizard_block.json`,
  `resources/views/blocks/onderhoud-wizard.blade.php`).
- Form-styling in `resources/css/form.css` (dark/light, chips, drop-zone, grid).
- Gegeneraliseerde Gravity Forms-select-filter + "Anders"-placeholder in `app/filters.php`.
- **Mail-flow** (`app/Helpers/OnderhoudWizardMail.php`): geen dubbele mail +
  foto-thumbnails — zie hieronder.

## Mail-flow (geen dubbele mail)
Stap 1 ("Onderhoud") en stap 2 ("Aanvraag voltooien") worden op **titel**
herkend (werkt dus ook met afwijkende form-ID's op productie):
- Stap 1 stuurt z'n beheerdersmail **niet direct**, maar plant 'm in (30 min).
- Maakt iemand stap 2 af → de geplande mail wordt **geannuleerd** en stap 2
  stuurt één complete mail (incl. foto's als thumbnails).
- Wordt stap 2 **niet** afgemaakt → na 30 min komt alsnog de lead-mail van stap 1.
- Draait op WordPress' ingebouwde wp-cron (geen server-config nodig).

Beide notificaties staan op `{admin_email}`. Zorg dat dat op productie het juiste
adres is (Instellingen → Algemeen → Administratie-e-mailadres), bv. info@vulpenso.nl.

## Te doen op productie (database/config)

Voer uit vanuit de WordPress-root (waar `wp` werkt).

### 1. Stap-2 formulier importeren

**Optie A — via de WP-admin (geen SSH nodig):**
Formulieren → Import/Export → *Formulieren importeren* → upload
`docs/onderhoud-wizard/form-aanvraag-voltooien.json`. Noteer daarna het **form-ID**.

**Optie B — via wp-cli:**
```bash
wp eval-file docs/onderhoud-wizard/import-form.php
```
Noteer het **form-ID** dat geprint wordt.

> Het JSON-bestand is een standaard Gravity Forms-export (incl. `version`),
> dus bruikbaar voor beide opties.

> Alle velden zijn optioneel. Merk = radio met "Anders"-optie; foto's = één
> multi-upload (max 3); leeftijd + laatste onderhoud = dropdowns naast elkaar;
> datumloze opzet, intro-tekst "Ketelinformatie" bovenaan.

### 2. Voltooi-pagina aanmaken
- Maak een pagina met slug **exact** `aanvraag-voltooien`.
- Voeg het block **Onderhoud wizard** toe.
- Kies onder tab *Formulier* het zojuist geïmporteerde formulier.

### 3. Redirect op het "Onderhoud"-formulier (stap 1)
Doel: **elke** aanvraag → redirect naar
`/aanvraag-voltooien/?eid=…&naam=…&tel=…&type=<gekozen type>`.

**Optie A — via de WP-admin:** bewerk het "Onderhoud"-formulier →
Instellingen → Bevestigingen → *Default* → type **Doorsturen (Redirect)**,
URL `/aanvraag-voltooien/`, en vink *Querystring doorgeven* aan met
(gebruik de merge-tag-knop voor de exacte veld-ID's):
```
eid={entry_id}&naam={Naam}&tel={Telefoonnummer}&type={Wat wil je laten onderhouden}
```

**Optie B — via wp-cli:** controleer eerst de CONFIG in
`set-confirmations.php` (form-/veld-ID's kunnen per omgeving afwijken —
check met `wp eval 'print_r(GFAPI::get_form(<id>)["fields"]);'`), dan:
```bash
wp eval-file docs/onderhoud-wizard/set-confirmations.php
```

### 4. Merken per type
Stap 2 toont op basis van het meegestuurde `type` (verborgen veld, uit de URL)
het juiste merk-veld via conditionele logica:
- **CV-ketel**, **Warmtepomp**, **Airco**, **Ventilatie** hebben elk een eigen
  merklijst; **Melders** heeft geen merk-veld.
- Merklijsten zitten in de form-export (`form-aanvraag-voltooien.json`) en zijn
  in de GF-editor per veld aan te passen.

### 5. Opschonen
- Verwijder op `/plan-onderhoud/` het onderste Contact-block (en het bijbehorende
  losse "Onderhoud onderkant"-formulier) — alleen de bovenste CTA blijft.

## Verifiëren
1. Vul `/plan-onderhoud/` in (welk type dan ook) → je belandt op de voltooi-pagina
   met `eid`/`naam`/`tel`/`type` in de URL; de lead staat als inzending in stap 1.
2. Op de voltooi-pagina verschijnt het merk-veld dat bij het gekozen type past
   (bv. `?type=Airco` toont airco-merken).
3. De verborgen velden `eid`/`naam`/`tel`/`type` worden uit de URL gevuld; de
   notificatiemail van stap 2 toont alles bij elkaar.
