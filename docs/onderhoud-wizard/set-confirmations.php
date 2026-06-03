<?php
/**
 * Stelt op het bestaande "Onderhoud"-formulier (stap 1) de bevestiging in op
 * een redirect naar de voltooi-pagina (stap 2), met eid/naam/tel én het gekozen
 * type in de querystring. De stap-2 pagina toont op basis van dat type de juiste
 * merklijst (CV-ketel / Warmtepomp / Airco / Ventilatie).
 *
 * PAS DE CONFIG HIERONDER AAN per omgeving (form-ID, veld-ID's, pagina-URL),
 * want die kunnen op productie afwijken van lokaal.
 *
 * Gebruik (vanuit de WordPress-root):
 *   wp eval-file docs/onderhoud-wizard/set-confirmations.php
 */

// ---- CONFIG (controleer/aanpassen per omgeving) ----
$onderhoud_form_id   = 2;                                   // "Onderhoud" (stap 1)
$naam_veld_id        = 4;                                   // veld "Naam"
$tel_veld_id         = 6;                                   // veld "Telefoonnummer"
$wat_onderhouden_id  = 9;                                   // veld "Wat wil je laten onderhouden"
$voltooi_url         = home_url('/aanvraag-voltooien/');    // doelpagina (stap 2)
// ----------------------------------------------------

$f = GFAPI::get_form($onderhoud_form_id);
if (! $f) { echo "Formulier $onderhoud_form_id niet gevonden\n"; return; }

$confs = [];
foreach ($f['confirmations'] as $id => $c) {
    if (! empty($c['isDefault'])) {
        $c['type']        = 'redirect';
        $c['url']         = $voltooi_url;
        $c['queryString'] = 'eid={entry_id}'
            . '&naam={Naam:' . $naam_veld_id . '}'
            . '&tel={Telefoonnummer:' . $tel_veld_id . '}'
            . '&type={Wat wil je laten onderhouden:' . $wat_onderhouden_id . '}';
        $c['pageId']  = 0;
        $c['message'] = '';
        unset($c['conditionalLogic']);
        $confs[$id] = $c;
    }
    // eventuele oude conditionele bevestigingen worden hiermee verwijderd
}

$f['confirmations'] = $confs;

$r = GFAPI::update_form($f);
echo is_wp_error($r) ? ("FOUT: " . $r->get_error_message() . "\n") : "OK confirmation ingesteld (altijd redirect + type)\n";
