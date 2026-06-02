# Ontwerp: onderhoudsaanvraag in twee stappen (wizard)

**Datum:** 2026-06-02
**Pagina:** `/plan-onderhoud/`
**Status:** goedgekeurd ontwerp, klaar voor implementatieplan

## Aanleiding

Van Vulpen plant nu standaard korte onderhoudsafspraken (bv. een kwartier/
drie kwartier), maar in de praktijk blijkt het werk regelmatig veel
omvangrijker. Door vooraf wat extra context over de ketel/installatie te
vragen, kan het werk beter ingeschat en ingepland worden.

De extra informatie is **een bonus, geen voorwaarde**: de aanvraag (lead) moet
altijd binnenkomen, ook als iemand de extra info overslaat.

## Doel

Na het versturen van de bestaande onderhoudsaanvraag de bezoeker uitnodigen om
— optioneel — aanvullende informatie over de ketel/installatie achter te laten:

- Leeftijd van de ketel
- Merk
- Datum laatste onderhoud
- 3 foto's (losse velden: typeplaatje, vooraanzicht, opstelling)

Alles optioneel.

## Gekozen aanpak: twee stappen op twee pagina's

De pagina `/plan-onderhoud/` is een informatieve marketingpagina; het
formulier staat er als call-to-action. Een meerstaps-wizard inline op die
pagina past daar niet. Daarom:

- **Stap 1** = het bestaande formulier op de info-pagina (lead).
- **Stap 2** = een aparte voltooi-pagina met wizard-look (de optionele info).

Voordelen:
- De lead wordt bij submit van stap 1 **direct** opgeslagen → nooit verloren,
  ook als iemand stap 2 overslaat. Geen "Partial Entries"-add-on nodig.
- De info-pagina blijft schoon en informatief.
- Het "voltooi je aanvraag"-gevoel (wizard) komt op een eigen, passende pagina.

### Overwogen alternatieven (verworpen)

- **Eén multi-page Gravity Form (wizard inline):** geeft één entry, maar past
  niet op een informatieve pagina waar het formulier als CTA staat, en de lead
  wordt pas bij de finale submit opgeslagen (afhaakrisico op de optionele stap).
- **Samengevoegd tot één entry via `gform_after_submission`-hook:** netter
  admin-overzicht, maar Gravity Forms-entries hangen vast aan de velden van hun
  eigen formulier, dus dit vraagt ~30–60 regels maatwerk met randgevallen
  (ontbrekend/ verwijderd entry-ID, beveiliging tegen URL-manipulatie). Het
  voordeel is vooral cosmetisch. Verworpen ten gunste van gekoppelde entries.

## Huidige situatie

- Het formulier wordt ingeladen via de ACF-block `Contact`
  (`resources/views/blocks/contact.blade.php`, regel ~76) met
  `gravity_form($gravity_form_id, …)`, AJAX aan. Het form-ID is per block
  instelbaar.
- Op `/plan-onderhoud/` stonden twee aparte formulieren:
  - **"Onderhoud"** (ID 2) — bovenste CTA, ~3,5% conversie. **Blijft.**
  - **"Onderhoud onderkant"** (ID 5) — onderste CTA, ~0,2% conversie.
    **Wordt verwijderd door de klant**, inclusief het onderste Contact-block.
- Gravity Forms 2.9.15, **geen add-ons** geïnstalleerd.
- `app/Helpers/GravityFormsHelper.php` restyle alleen de submit-knop.

## Te bouwen

### 1. Info-pagina opschonen (`/plan-onderhoud/`)
- Onderste Contact-block verwijderen (klant verwijdert form 5).
- Alleen de bovenste CTA met formulier "Onderhoud" (ID 2) blijft.

### 2. Stap 1 — formulier "Onderhoud" (ID 2)
- Velden ongewijzigd: Naam*, Adres, Telefoonnummer, Wat wil je laten
  onderhouden*.
- **Confirmation wijzigen** van bevestigingstekst naar **redirect** naar de
  voltooi-pagina, met merge tags in de query string:
  `/aanvraag-voltooien/?eid={entry_id}&naam={Naam}&tel={Telefoonnummer}`
  (exacte merge-tag-ID's bepalen we in het implementatieplan o.b.v. de
  veld-ID's van form 2).

### 3. Stap 2 — nieuw formulier "Aanvraag voltooien"
Alle velden optioneel. Bevat:
- **Verborgen veld** `eid` — dynamisch gevuld uit URL-parameter `eid`
  (Gravity Forms: "Allow field to be populated dynamically", parameter `eid`).
- **Verborgen velden** naam + telefoon — dynamisch uit URL (`naam`, `tel`), zodat
  de notificatiemail meteen toont bij wie de extra info hoort.
- Ketelleeftijd (keuzelijst of getal).
- Merk (tekst).
- Datum laatste onderhoud (datumveld).
- Foto typeplaatje (file upload, 1 bestand).
- Foto vooraanzicht ketel (file upload, 1 bestand).
- Foto opstelling/omgeving (file upload, 1 bestand).

Foto-velden: toegestane types jpg/png/heic, redelijke maximale bestandsgrootte
(definitief in implementatieplan).

Confirmation: bedankt-bevestiging ("we nemen contact op").

### 4. Voltooi-pagina (`/aanvraag-voltooien/`)
- Nieuwe WordPress-pagina.
- Wizard-progressbalk als **statische Blade-markup** (geen Gravity Forms eigen
  progress bar, want de twee stappen zijn aparte formulieren). Bv.
  "1. Gegevens ✓ › 2. Ketelinfo › 3. Klaar", met stap 2 actief.
- Toont formulier "Aanvraag voltooien". Lichte/wizard-styling passend bij de
  Eneco-achtige referentie.
- Werkt ook zonder `eid` in de URL (iemand die direct landt): alle velden zijn
  optioneel, het formulier blijft bruikbaar, alleen ontbreekt dan de koppeling.

### 5. Koppeling tussen de twee entries (zonder code)
- Form 1 geeft `eid` (+ naam/tel) mee in de redirect-URL.
- Form 2 vangt die op in verborgen velden via dynamische populatie.
- De **notificatiemail van form 2** bevat naam/telefoon + ketelinfo + foto's,
  plus het gekoppelde entry-ID, zodat het bedrijf in één mail ziet om welke
  lead het gaat.
- Resultaat: twee gekoppelde entries, geen custom PHP nodig.

## Buiten scope
- Het onderzoeken/verbeteren van de slechte conversie van form 5 (wordt
  verwijderd).
- Samenvoegen van beide entries tot één entry.
- Wijzigingen aan andere pagina's of formulieren.

## Aandachtspunten / randgevallen
- Directe toegang tot `/aanvraag-voltooien/` zonder `eid`: toegestaan, formulier
  werkt, geen koppeling.
- AJAX staat aan op de formulieren; redirect-confirmation werkt daar gewoon mee.
- Veld-ID's en merge-tag-namen worden in het implementatieplan exact vastgelegd
  na inspectie van de werkelijke formulierconfiguratie.
