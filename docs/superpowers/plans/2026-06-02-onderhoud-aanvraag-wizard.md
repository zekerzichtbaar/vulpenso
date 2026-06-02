# Onderhoudsaanvraag wizard — Implementatieplan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Na het versturen van de onderhoudsaanvraag de bezoeker doorsturen naar een aparte voltooi-pagina met wizard-look, waar hij optioneel ketelinfo + 3 foto's achterlaat; de twee inzendingen worden via het entry-ID aan elkaar gekoppeld.

**Architecture:** Twee stappen op twee pagina's. Stap 1 is het bestaande Gravity Form "Onderhoud" (ID 2) op `/plan-onderhoud/`; de lead wordt bij submit direct opgeslagen. De confirmation redirect naar `/aanvraag-voltooien/?eid={entry_id}&naam=…&tel=…`. Stap 2 is een nieuw Gravity Form "Aanvraag voltooien" op een nieuwe WP-pagina, gerenderd via een nieuw ACF-block met voortgangsbalk. Koppeling en het meesturen van naam/telefoon gebeurt volledig met standaard Gravity Forms-functies (merge tags + dynamische veldpopulatie); geen custom PHP.

**Tech Stack:** WordPress, Roots Sage 10/11 (Blade), Log1x ACF Composer (blocks via acf-json), Gravity Forms 2.9.15 (geen add-ons), Tailwind CSS v4, Vite.

**Spec:** `docs/superpowers/specs/2026-06-02-onderhoud-aanvraag-wizard-design.md`

---

## Belangrijke context voor de uitvoerder

- **Geen test-harness.** Deze theme heeft geen PHPUnit/Jest voor blocks of Gravity Forms. Verificatie is handmatig in de browser/admin, met expliciet beschreven verwachte uitkomsten. Schrijf hier GEEN nep-tests.
- **Twee soorten werk:**
  1. **Admin-configuratie** (Gravity Forms-formulieren, pagina's) — gebeurt in de WordPress-beheeromgeving, staat NIET in version control. Volg de klik-stappen exact.
  2. **Themacode** (ACF-block + Blade + eventueel CSS) — staat wél in git, hier committen we.
- **Blocks** registreren automatisch via ACF Composer op basis van de class + acf-json. Het block-slug wordt afgeleid van `$name` (slugified): `'Onderhoud wizard'` → `acf/onderhoud-wizard`.
- **ACF local JSON** laadt automatisch; geen build nodig voor `acf-json/*.json`. Voor Blade/CSS-wijzigingen wél assets bouwen: `npm run build` (of `npm run dev` voor live reload), uit te voeren in `web/app/themes/vulpenso`.
- **Form-IDs verschillen per omgeving.** Hardcode nooit een form-ID in code. Het block laat de redacteur het formulier kiezen via een ACF-select (zoals het Contact-block dat doet).

---

## File Structure

**Nieuw (themacode, in git):**
- `app/Blocks/OnderhoudWizard.php` — block-class, levert `gravity_form_id` + gemeenschappelijke velden aan de view.
- `acf-json/group_onderhoud_wizard_block.json` — ACF-veldgroep voor het block (layout-clone, herbruikbare content-clone, Gravity Form-select). Gekoppeld aan `acf/onderhoud-wizard`.
- `resources/views/blocks/onderhoud-wizard.blade.php` — voortgangsbalk + heading + Gravity Form (form-light styling).

**Admin-config (niet in git):**
- Gravity Form "Aanvraag voltooien" (nieuw).
- Gravity Form "Onderhoud" (ID 2) — confirmation aanpassen.
- WP-pagina `/aanvraag-voltooien/`.
- WP-pagina `/plan-onderhoud/` — onderste Contact-block verwijderen.
- Gravity Form "Onderhoud onderkant" (ID 5) — door de klant verwijderd.

**Patroon-referenties:** `app/Blocks/Contact.php`, `app/Blocks/Vacancies.php`, `acf-json/group_contact_block.json`, `acf-json/group_vacancies_block.json`, `resources/views/blocks/contact.blade.php`, `resources/css/form.css`.

---

## Task 1: Stap-2 formulier "Aanvraag voltooien" aanmaken (Gravity Forms admin)

Dit is admin-werk. Doel: een formulier met uitsluitend optionele velden + verborgen koppelvelden die uit de URL gevuld worden.

- [ ] **Step 1: Nieuw formulier aanmaken**

In WP-admin → Formulieren → Nieuw formulier. Titel: **Aanvraag voltooien**. Beschrijving leeg laten.

- [ ] **Step 2: Verborgen koppelvelden toevoegen (dynamische populatie uit URL)**

Voeg drie velden van type **Verborgen** (Hidden) toe. Zet bij elk veld onder *Geavanceerd → Veld dynamisch toestaan te vullen* (Allow field to be populated dynamically) de parameternaam:

| Label                 | Type      | Parameternaam |
|-----------------------|-----------|---------------|
| Gekoppelde aanvraag   | Verborgen | `eid`         |
| Naam (van stap 1)     | Verborgen | `naam`        |
| Telefoon (van stap 1) | Verborgen | `tel`         |

- [ ] **Step 3: Optionele inhoudelijke velden toevoegen**

Voeg toe (alle **niet** verplicht):

| Label                  | Type            | Opmerking |
|------------------------|-----------------|-----------|
| Hoe oud is de ketel?   | Keuzelijst      | Keuzes bv.: `Onbekend`, `0–5 jaar`, `5–10 jaar`, `10–15 jaar`, `15+ jaar` |
| Merk van de ketel      | Enkele regel    | — |
| Laatste onderhoud      | Datum (Date)    | Datumkiezer |
| Foto: typeplaatje      | Bestand uploaden (File Upload) | 1 bestand; toegestane extensies `jpg, jpeg, png, heic` |
| Foto: vooraanzicht ketel | Bestand uploaden | idem |
| Foto: opstelling/omgeving | Bestand uploaden | idem |

Zet voor de drie upload-velden onder *Geavanceerd*: **niet** "Meerdere bestanden" aanvinken (één bestand per veld), en vul "Toegestane bestandsextensies" met `jpg, jpeg, png, heic`. Maximale bestandsgrootte: laat op de servergrens of zet desgewenst expliciet (bv. 10 MB).

- [ ] **Step 4: Velden als optioneel bevestigen**

Controleer dat GEEN enkel veld "Verplicht" aan heeft staan. Alleen dan blijft stap 2 vrijblijvend.

- [ ] **Step 5: Submit-knoptekst en confirmation instellen**

- Knoptekst: bv. **Aanvraag voltooien** (Formulierinstellingen → knop, of via de knop-eigenschappen).
- Confirmation (Formulierinstellingen → Bevestigingen → Default): tekst, bv.:
  > "Bedankt! We hebben je aanvraag compleet ontvangen en nemen snel contact met je op."

- [ ] **Step 6: Notificatie instellen die alles bij elkaar toont**

Formulierinstellingen → Notificaties → de admin-notificatie (naar het bedrijf). Zorg dat de mailtekst de relevante merge tags bevat, bv.:

```
Aanvullende info bij aanvraag {Gekoppelde aanvraag:ID-van-eid-veld}

Naam (stap 1): {Naam (van stap 1)}
Telefoon (stap 1): {Telefoon (van stap 1)}

Ketelleeftijd: {Hoe oud is de ketel?}
Merk: {Merk van de ketel}
Laatste onderhoud: {Laatste onderhoud}

Foto's:
- Typeplaatje: {Foto: typeplaatje}
- Vooraanzicht: {Foto: vooraanzicht ketel}
- Opstelling: {Foto: opstelling/omgeving}
```

Gebruik de merge-tag-knop (`{..}`) om de exacte tags per veld te kiezen; typ ze niet uit het hoofd.

- [ ] **Step 7: Verifiëren**

Open de voorvertoning van het formulier met testparameters in de URL, bijvoorbeeld:
`…/?gf_page=preview&id=<FORM_ID>&eid=999&naam=Test&tel=0612345678`
Verwacht: het formulier toont alle optionele velden; de verborgen velden vangen de URL-waarden op (te controleren door een testinzending te doen en in de entry te kijken of `eid=999`, `naam=Test`, `tel=0612345678` zijn opgeslagen).

Noteer het **form-ID** van "Aanvraag voltooien" voor Task 4 (dropdown-keuze in het block).

---

## Task 2: Stap-1 formulier "Onderhoud" (ID 2) — confirmation naar redirect

Admin-werk op het bestaande formulier ID 2.

- [ ] **Step 1: Confirmation op "Redirect" zetten**

WP-admin → Formulieren → **Onderhoud** (ID 2) → Instellingen → Bevestigingen → Default → bewerken. Type: **Redirect** (Doorsturen).

- [ ] **Step 2: Redirect-URL met merge tags invullen**

Redirect-URL:
```
/aanvraag-voltooien/
```
Vink **"Querystring doorgeven"** (Pass Field Data via Query String) aan en vul:
```
eid={entry_id}&naam={Naam:VELD_ID}&tel={Telefoonnummer:VELD_ID}
```
Vervang `Naam:VELD_ID` en `Telefoonnummer:VELD_ID` door de echte velden via de merge-tag-knop. `{entry_id}` is een standaard merge tag die het zojuist opgeslagen entry-ID invult.

> Let op: dit is een **relatieve** URL naar de nieuwe pagina uit Task 4. Zorg dat de slug exact `aanvraag-voltooien` is.

- [ ] **Step 3: Verifiëren (na Task 4 volledig)**

Voor nu alleen opslaan. End-to-end test gebeurt in Task 5. Tussentijdse check: de instelling is opgeslagen als "Redirect" met de querystring-opties aangevinkt.

---

## Task 3: ACF-block "Onderhoud wizard" bouwen (themacode)

Werkmap voor alle codecommando's: `web/app/themes/vulpenso`.

- [ ] **Step 1: Block-class aanmaken**

Maak `app/Blocks/OnderhoudWizard.php`:

```php
<?php

namespace App\Blocks;

use StoutLogic\AcfBuilder\FieldsBuilder;

class OnderhoudWizard extends BaseBlock
{
    public $name = 'Onderhoud wizard';
    public $description = 'Voltooi-stap voor de onderhoudsaanvraag met voortgangsbalk en formulier.';
    public $category = 'formatting';
    public $keywords = ['onderhoud', 'wizard', 'formulier', 'aanvraag'];
    public $post_types = [];
    public $parent = [];
    public $mode = 'edit';
    public $view = 'blocks.onderhoud-wizard';

    public $supports = [
        'full_height' => false,
        'anchor' => false,
        'mode' => 'edit',
        'multiple' => true,
        'supports' => ['mode' => false],
        'jsx' => true,
    ];

    public function with(): array
    {
        return array_merge(
            $this->getCommonFields(),
            [
                'gravity_form_id' => get_field('gravity_form_id'),
            ]
        );
    }

    public function fields(): \StoutLogic\AcfBuilder\FieldsBuilder
    {
        $acfFields = new FieldsBuilder('OnderhoudWizard');

        return $acfFields;
    }

    public function enqueue(): void
    {
        //
    }
}
```

- [ ] **Step 2: ACF-veldgroep aanmaken**

Maak `acf-json/group_onderhoud_wizard_block.json`. Dit spiegelt `group_vacancies_block.json` (layout-clone `group_67975fa30ad15`, herbruikbare content-clone `group_67974cffaec92`) plus het Gravity Form-select uit `group_contact_block.json`. Location: `acf/onderhoud-wizard`.

```json
{
    "key": "group_onderhoud_wizard_block",
    "title": "Block: Onderhoud wizard",
    "fields": [
        {
            "key": "field_onderhoud_wizard_tab_layout",
            "label": "Layout",
            "name": "",
            "type": "tab",
            "instructions": "",
            "required": 0,
            "conditional_logic": 0,
            "wrapper": { "width": "", "class": "", "id": "" },
            "placement": "top",
            "endpoint": 0,
            "selected": 0
        },
        {
            "key": "field_onderhoud_wizard_layout",
            "label": "Layout",
            "name": "layout",
            "type": "clone",
            "instructions": "",
            "required": 0,
            "conditional_logic": 0,
            "wrapper": { "width": "", "class": "", "id": "" },
            "clone": [ "group_67975fa30ad15" ],
            "display": "seamless",
            "layout": "block",
            "prefix_label": 0,
            "prefix_name": 0
        },
        {
            "key": "field_onderhoud_wizard_tab_content",
            "label": "Inhoud",
            "name": "",
            "type": "tab",
            "instructions": "",
            "required": 0,
            "conditional_logic": 0,
            "wrapper": { "width": "", "class": "", "id": "" },
            "placement": "top",
            "endpoint": 0,
            "selected": 0
        },
        {
            "key": "field_onderhoud_wizard_reusable_content",
            "label": "Herbruikbare content",
            "name": "reusable_content",
            "type": "clone",
            "instructions": "",
            "required": 0,
            "conditional_logic": 0,
            "wrapper": { "width": "", "class": "", "id": "" },
            "clone": [ "group_67974cffaec92" ],
            "display": "seamless",
            "layout": "block",
            "prefix_label": 0,
            "prefix_name": 0
        },
        {
            "key": "field_onderhoud_wizard_tab_form",
            "label": "Formulier",
            "name": "",
            "type": "tab",
            "instructions": "",
            "required": 0,
            "conditional_logic": 0,
            "wrapper": { "width": "", "class": "", "id": "" },
            "placement": "top",
            "endpoint": 0,
            "selected": 0
        },
        {
            "key": "field_onderhoud_wizard_form_id",
            "label": "Gravity Form",
            "name": "gravity_form_id",
            "type": "select",
            "instructions": "Selecteer het 'Aanvraag voltooien'-formulier (stap 2)",
            "required": 0,
            "conditional_logic": 0,
            "wrapper": { "width": "", "class": "", "id": "" },
            "choices": [],
            "default_value": "",
            "return_format": "value",
            "multiple": 0,
            "allow_null": 1,
            "ui": 1,
            "ajax": 0,
            "placeholder": "Selecteer een formulier"
        }
    ],
    "location": [
        [
            {
                "param": "block",
                "operator": "==",
                "value": "acf/onderhoud-wizard"
            }
        ]
    ],
    "menu_order": 0,
    "position": "normal",
    "style": "default",
    "label_placement": "top",
    "instruction_placement": "label",
    "hide_on_screen": "",
    "active": true,
    "description": "",
    "show_in_rest": 0
}
```

> De `gravity_form_id`-select wordt door het thema/ACF gevuld met de beschikbare Gravity Forms (zelfde mechanisme als het Contact-block; de keuzes worden runtime gevuld). Controleer in Task 4 dat de dropdown de formulieren toont.

- [ ] **Step 3: Blade-view aanmaken**

Maak `resources/views/blocks/onderhoud-wizard.blade.php`:

```blade
<x-section
  :id="$id"
  :pt="$pt"
  :pb="$pb"
  background_color="bg-light"
>
  <div class="container relative z-10">
    <div class="mx-auto max-w-2xl flex flex-col gap-8 md:gap-10">
      {{-- Wizard voortgang --}}
      <ol class="flex flex-wrap items-center gap-x-3 gap-y-2 text-sm md:text-base font-medium" aria-label="Voortgang">
        <li class="flex items-center gap-2 text-primary">
          <span aria-hidden="true">✓</span>
          <span>1. Gegevens</span>
        </li>
        <li aria-hidden="true" class="opacity-40">›</li>
        <li class="flex items-center gap-2" aria-current="step">
          <span class="font-semibold">2. Ketelinfo</span>
        </li>
        <li aria-hidden="true" class="opacity-40">›</li>
        <li class="flex items-center gap-2 opacity-40">
          <span>3. Klaar</span>
        </li>
      </ol>

      {{-- Heading --}}
      <div class="flex flex-col gap-4">
        <x-content.subtitle
          :subtitle="$subtitle"
          :contentItems="$content_items"
          :background="$background_color"
        />
        <x-content.title
          :title="$title"
          :heading="$heading"
          :contentItems="$content_items"
          :background="$background_color"
        />
        <x-content.text
          :content="$content"
          :contentItems="$content_items"
          :background="$background_color"
          class="max-w-full"
        />
      </div>

      {{-- Stap 2 formulier --}}
      @if($gravity_form_id)
        <div class="form-light bg-light rounded-xl lg:rounded-3xl p-6 md:p-8 lg:p-10 border border-black/5">
          {!! gravity_form($gravity_form_id, false, false, false, null, true, 0, false) !!}
        </div>
      @else
        <p class="text-sm opacity-60">Selecteer een Gravity Form in de blokinstellingen.</p>
      @endif
    </div>
  </div>
</x-section>
```

- [ ] **Step 4: Assets bouwen**

Run (in `web/app/themes/vulpenso`):
```bash
npm run build
```
Verwacht: build slaagt zonder fouten; nieuwe/aangepaste Blade vereist geen aparte compile, maar de build bevestigt dat CSS/Tailwind-klassen (o.a. `form-light`, `bg-light`) bestaan.

- [ ] **Step 5: Block-registratie verifiëren in de editor**

Open in WP-admin een tijdelijke concept-pagina → blok toevoegen → zoek **"Onderhoud wizard"**.
Verwacht: het block verschijnt in de inserter (categorie "formatting"), met tabs Layout / Inhoud / Formulier, en een "Gravity Form"-dropdown onder Formulier.

- [ ] **Step 6: Committen**

```bash
git add app/Blocks/OnderhoudWizard.php acf-json/group_onderhoud_wizard_block.json resources/views/blocks/onderhoud-wizard.blade.php
git commit -m "feat: onderhoud-wizard block voor voltooi-stap aanvraag"
```

---

## Task 4: Voltooi-pagina aanmaken en block plaatsen (WP admin)

- [ ] **Step 1: Pagina aanmaken**

WP-admin → Pagina's → Nieuw. Titel bv. "Maak je aanvraag compleet". **Slug forceren op `aanvraag-voltooien`** (moet exact matchen met de redirect uit Task 2).

- [ ] **Step 2: Block plaatsen en formulier kiezen**

Voeg het block **Onderhoud wizard** toe. Onder tab **Inhoud**: vul een subtitel/titel/tekst in, bv. titel "Maak je aanvraag compleet" en tekst "Optioneel — hiermee kunnen we de afspraak beter inschatten." Onder tab **Formulier**: kies in de dropdown het formulier **Aanvraag voltooien** (uit Task 1).

- [ ] **Step 3: Pagina publiceren en visueel verifiëren**

Bezoek `/aanvraag-voltooien/`.
Verwacht: lichte pagina met voortgangsbalk (1. Gegevens ✓ › **2. Ketelinfo** › 3. Klaar), heading, en het optionele formulier met de drie upload-velden. Geen verplichte velden.

---

## Task 5: Info-pagina opschonen + end-to-end test

- [ ] **Step 1: Onderste Contact-block verwijderen**

WP-admin → Pagina's → `/plan-onderhoud/` bewerken. Verwijder het **onderste** Contact-block (dat naar form 5 wees). Alleen de bovenste CTA met formulier "Onderhoud" (ID 2) blijft staan. Pagina bijwerken.

> Form 5 ("Onderhoud onderkant") wordt door de klant verwijderd; dat hoeft niet door de uitvoerder gedaan te worden. Controleer enkel dat er geen blok meer op de pagina naar form 5 verwijst.

- [ ] **Step 2: End-to-end flow testen**

1. Open `/plan-onderhoud/`, vul stap 1 in (Naam, Adres, Telefoon, Wat onderhouden) en verstuur.
   - Verwacht: redirect naar `/aanvraag-voltooien/?eid=<nummer>&naam=<naam>&tel=<tel>`.
   - Verwacht: in Gravity Forms → Onderhoud → Inzendingen staat een nieuwe entry (de lead).
2. Op de voltooi-pagina: vul (deels) de optionele velden + foto's in en verstuur.
   - Verwacht: bedankt-bevestiging.
   - Verwacht: in Gravity Forms → Aanvraag voltooien → Inzendingen staat een entry met de verborgen velden `eid` (= het entry-ID uit stap 1), `naam`, `tel` correct gevuld, plus de geüploade foto's.
3. Controleer de admin-notificatiemail van form 2.
   - Verwacht: één mail met naam/telefoon + ketelinfo + foto-links + het gekoppelde entry-ID.

- [ ] **Step 3: Afhaak-scenario testen (lead blijft behouden)**

Vul stap 1 in en verstuur, maar sluit daarna de voltooi-pagina zonder iets in te vullen.
Verwacht: de lead-entry uit stap 1 staat gewoon in Gravity Forms (niet verloren). De optionele info ontbreekt simpelweg.

- [ ] **Step 4: Direct-bezoek-scenario testen**

Open `/aanvraag-voltooien/` zonder querystring.
Verwacht: pagina + formulier werken; bij submit een entry zonder `eid`/`naam`/`tel`. Geen fout.

---

## Self-Review (uitgevoerd door de planner)

**Spec-dekking:**
- Lead altijd opslaan → Task 2 (redirect ná opslaan) + Task 5 Step 3. ✔
- Optionele velden (leeftijd, merk, laatste onderhoud, 3 losse foto's) → Task 1 Step 3. ✔
- Wizard-look met voortgangsbalk → Task 3 Step 3 (Blade) + Task 4. ✔
- Koppeling via entry-ID, geen custom code → Task 1 Step 2 + Task 2 Step 2 + Task 5 Step 2. ✔
- Notificatie toont alles bij elkaar → Task 1 Step 6. ✔
- Onderste block/form 5 weg → Task 5 Step 1. ✔
- Buiten scope (form 5 conversie, entry-merge) → niet opgenomen. ✔

**Placeholder-scan:** geen TBD/TODO; merge-tag-veld-ID's worden bewust via de merge-tag-knop in de admin gekozen (kunnen per omgeving verschillen) — dit is een instructie, geen placeholder.

**Type-/naamconsistentie:** block-slug `acf/onderhoud-wizard` ↔ `$name = 'Onderhoud wizard'` ↔ view `blocks.onderhoud-wizard` ↔ JSON-location `acf/onderhoud-wizard` ↔ bestand `onderhoud-wizard.blade.php` — consistent. `gravity_form_id` veldnaam consistent met `get_field('gravity_form_id')` en de Contact-conventie.
