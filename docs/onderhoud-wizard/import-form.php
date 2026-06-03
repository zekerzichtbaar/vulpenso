<?php
/**
 * Importeert het "Aanvraag voltooien"-formulier (stap 2) uit de meegeleverde JSON.
 * Idempotent: bestaat een formulier met dezelfde titel al, dan wordt enkel het ID geprint.
 *
 * Gebruik (vanuit de WordPress-root):
 *   wp eval-file docs/onderhoud-wizard/import-form.php
 */

$json_path = __DIR__ . '/form-aanvraag-voltooien.json';

if (! class_exists('GFAPI')) { echo "GFAPI niet beschikbaar\n"; return; }
if (! file_exists($json_path)) { echo "JSON niet gevonden: $json_path\n"; return; }

$data = json_decode(file_get_contents($json_path), true);
unset($data['version']);          // GF-export bevat een version-sleutel
$form  = reset($data);            // eerste (enige) formulier
$title = $form['title'] ?? 'Aanvraag voltooien';

foreach (GFAPI::get_forms() as $bestaand) {
    if (($bestaand['title'] ?? '') === $title) {
        echo "BESTAAT_AL id=" . $bestaand['id'] . "\n";
        return;
    }
}

// id verwijderen zodat GF een nieuw ID toekent
unset($form['id']);

$result = GFAPI::add_form($form);
echo is_wp_error($result)
    ? ("FOUT: " . $result->get_error_message() . "\n")
    : ("AANGEMAAKT id=" . $result . "  <- noteer dit ID voor de pagina/blok\n");
