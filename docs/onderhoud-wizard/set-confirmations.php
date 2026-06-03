<?php
/**
 * Stelt op het bestaande "Onderhoud"-formulier (stap 1) de conditionele
 * bevestigingen in:
 *   - Bij keuze "CV-ketel"  -> redirect naar de voltooi-pagina (met eid/naam/tel).
 *   - Anders                -> gewone bedankt-melding (geen extra stap).
 *
 * PAS DE CONFIG HIERONDER AAN per omgeving (form-ID's, veld-ID's, pagina-URL),
 * want die kunnen op productie afwijken van lokaal.
 *
 * Gebruik (vanuit de WordPress-root):
 *   wp eval-file docs/onderhoud-wizard/set-confirmations.php
 */

// ---- CONFIG (controleer/aanpassen per omgeving) ----
$onderhoud_form_id   = 2;                                   // "Onderhoud" (stap 1)
$wat_onderhouden_id  = 9;                                   // veld "Wat wil je laten onderhouden"
$cv_ketel_waarde     = 'CV-ketel';                          // keuzewaarde die de redirect triggert
$naam_veld_id        = 4;                                   // veld "Naam"
$tel_veld_id         = 6;                                   // veld "Telefoonnummer"
$voltooi_url         = home_url('/aanvraag-voltooien/');    // doelpagina (stap 2)
$bedankt_tekst       = 'Bedankt voor je aanvraag! We nemen snel contact met je op voor een afspraak.';
// ----------------------------------------------------

$f = GFAPI::get_form($onderhoud_form_id);
if (! $f) { echo "Formulier $onderhoud_form_id niet gevonden\n"; return; }

$confs = $f['confirmations'];

foreach ($confs as $id => $c) {
    if (! empty($c['isDefault'])) {
        $confs[$id]['type']        = 'message';
        $confs[$id]['message']     = $bedankt_tekst;
        $confs[$id]['url']         = '';
        $confs[$id]['queryString'] = '';
        $confs[$id]['pageId']      = 0;
    }
}

$confs['cvketel_redirect'] = [
    'id'          => 'cvketel_redirect',
    'name'        => 'CV-ketel: extra info',
    'isDefault'   => false,
    'type'        => 'redirect',
    'url'         => $voltooi_url,
    'queryString' => 'eid={entry_id}&naam={Naam:' . $naam_veld_id . '}&tel={Telefoonnummer:' . $tel_veld_id . '}',
    'pageId'      => 0,
    'message'     => '',
    'conditionalLogic' => [
        'actionType' => 'show',
        'logicType'  => 'all',
        'rules'      => [
            ['fieldId' => $wat_onderhouden_id, 'operator' => 'is', 'value' => $cv_ketel_waarde],
        ],
    ],
];

$f['confirmations'] = $confs;

$r = GFAPI::update_form($f);
echo is_wp_error($r) ? ("FOUT: " . $r->get_error_message() . "\n") : "OK confirmations ingesteld\n";
