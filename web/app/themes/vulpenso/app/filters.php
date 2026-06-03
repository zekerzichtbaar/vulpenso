<?php

/**
 * Theme filters.
 */

namespace App;

/**
 * Add "… Continued" to the excerpt.
 *
 * @return string
 */
add_filter('excerpt_more', function () {
    return sprintf(' &hellip; <a href="%s">%s</a>', get_permalink(), __('Continued', 'sage'));
});

/**
 * Initialize Gravity Forms customizations
 */
\App\Helpers\GravityFormsHelper::init();

/**
 * Mail-flow voor de twee-staps onderhoudsaanvraag (geplande lead-mail +
 * foto-thumbnails in de notificatie).
 */
\App\Helpers\OnderhoudWizardMail::init();

/**
 * Populate Gravity Forms select field with available forms.
 *
 * Keyed on the field NAME so any block reusing a `gravity_form_id`
 * select (Contact, Onderhoud wizard, …) gets the form list.
 */
add_filter('acf/load_field/name=gravity_form_id', function ($field) {
    $field['choices'] = [];

    if (class_exists('GFAPI')) {
        $forms = \GFAPI::get_forms();

        foreach ($forms as $form) {
            $field['choices'][$form['id']] = $form['title'];
        }
    }

    return $field;
});

/**
 * Maakt van het "Anders"-tekstveld bij een radio met andere-keuze een veld
 * met echte placeholder i.p.v. de standaard ingevulde keuzewaarde ("Anders").
 */
add_filter('gform_field_content', function ($content, $field) {
    if ($field->type === 'radio' && ! empty($field->enableOtherChoice) && strpos($content, 'gchoice_other_control') !== false) {
        $content = preg_replace(
            '/(class=([\'"])gchoice_other_control\2[^>]*?)\svalue=([\'"]).*?\3/',
            '$1 value="" placeholder="Anders, namelijk…"',
            $content
        );
    }

    return $content;
}, 10, 2);
