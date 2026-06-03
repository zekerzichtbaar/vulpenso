<?php

namespace App\Helpers;

/**
 * Mail-logica voor de twee-staps onderhoudsaanvraag.
 *
 * - Stap 1 ("Onderhoud") stuurt z'n beheerdersmail NIET direct, maar plant 'm
 *   in (DELAY). Maakt iemand stap 2 ("Aanvraag voltooien") af, dan wordt die
 *   geplande mail geannuleerd en stuurt stap 2 de complete mail. Zo komt er
 *   nooit een dubbele mail, en wordt een afgehaakte lead alsnog na DELAY gemaild.
 * - Foto-uploads worden in de notificatie als <img>-thumbnails getoond.
 *
 * Formulieren worden STRUCTUREEL herkend (niet op ID of titel), zodat het op
 * elke omgeving werkt:
 *   - stap 2 = het formulier met een verborgen veld inputName "eid";
 *   - stap 1 = het formulier dat in z'n bevestiging "eid={entry_id}" doorgeeft.
 */
class OnderhoudWizardMail
{
    const DELAY       = 1800;                 // 30 minuten
    const HOOK        = 'vlp_send_delayed_lead';
    const META_DONE   = 'vlp_step2_done';

    public static function init(): void
    {
        add_action(self::HOOK, [self::class, 'sendDelayedLead'], 10, 1);
        add_filter('gform_disable_notification', [self::class, 'maybeDisableStep1'], 10, 4);
        add_action('gform_after_submission', [self::class, 'afterSubmission'], 10, 2);
        add_filter('gform_merge_tag_filter', [self::class, 'photoThumbnails'], 10, 5);
        add_filter('gform_replace_merge_tags', [self::class, 'replaceStep1Tag'], 10, 7);
    }

    /**
     * Vervangt {aanvraag_stap1} in de stap-2 notificatie door de volledige
     * stap-1 aanvraag (opgehaald via het gekoppelde eid). Zo verschijnt elk
     * veld dat je aan stap 1 toevoegt automatisch in de mail.
     */
    public static function replaceStep1Tag($text, $form, $entry, $url_encode, $esc_html, $nl2br, $format)
    {
        if (strpos((string) $text, '{aanvraag_stap1}') === false) {
            return $text;
        }

        $rendered = '';
        $eid = self::linkedEid($entry, $form);
        if ($eid) {
            $e1 = \GFAPI::get_entry($eid);
            if (! is_wp_error($e1)) {
                $f1 = \GFAPI::get_form(rgar($e1, 'form_id'));
                if ($f1) {
                    $rendered = \GFCommon::get_submitted_fields(
                        $f1, $e1, false, true, $format ?: 'html', false, 'all_fields', 'nohidden'
                    );
                }
            }
        }

        return str_replace('{aanvraag_stap1}', $rendered, $text);
    }

    /** Onderdruk de directe beheerdersmail van stap 1 (wordt later gepland verstuurd). */
    public static function maybeDisableStep1($disabled, $notification, $form, $entry)
    {
        if (! empty($GLOBALS['vlp_allow_step1_notif'])) {
            return $disabled; // tijdens de geplande verzending wél toestaan
        }
        if (self::isStep1Form($form)) {
            return true;
        }

        return $disabled;
    }

    /** Plan stap-1 mail in, of annuleer 'm wanneer stap 2 wordt afgerond. */
    public static function afterSubmission($entry, $form): void
    {
        // Stap 2 eerst: koppel terug en annuleer de geplande lead-mail.
        if (self::isStep2Form($form)) {
            $eid = self::linkedEid($entry, $form);
            if ($eid) {
                gform_update_meta($eid, self::META_DONE, 1);
                wp_clear_scheduled_hook(self::HOOK, [$eid]);
            }
            return;
        }

        // Stap 1: plan de lead-mail in (wordt geannuleerd als stap 2 volgt).
        if (self::isStep1Form($form)) {
            $entry_id = (int) rgar($entry, 'id');
            if (! wp_next_scheduled(self::HOOK, [$entry_id])) {
                wp_schedule_single_event(time() + self::DELAY, self::HOOK, [$entry_id]);
            }
        }
    }

    /** Geplande verzending van de stap-1 lead-mail (alleen als stap 2 niet is afgemaakt). */
    public static function sendDelayedLead($entry_id): void
    {
        $entry_id = (int) $entry_id;

        if (gform_get_meta($entry_id, self::META_DONE)) {
            return; // stap 2 is alsnog afgerond -> stap 2 heeft de complete mail al gestuurd
        }

        $entry = \GFAPI::get_entry($entry_id);
        if (is_wp_error($entry)) {
            return;
        }
        $form = \GFAPI::get_form(rgar($entry, 'form_id'));
        if (! $form) {
            return;
        }

        $GLOBALS['vlp_allow_step1_notif'] = true;
        \GFAPI::send_notifications($form, $entry, 'form_submission');
        $GLOBALS['vlp_allow_step1_notif'] = false;
    }

    /** Foto-uploads als <img>-thumbnails in de notificatie. */
    public static function photoThumbnails($value, $merge_tag, $options, $field, $raw_value)
    {
        if (! $field || $field->type !== 'fileupload') {
            return $value;
        }

        $urls = json_decode((string) $raw_value, true);
        if (! is_array($urls)) {
            $urls = $raw_value ? [$raw_value] : [];
        }
        if (empty($urls)) {
            return $value;
        }

        $out = '';
        foreach ($urls as $url) {
            if (preg_match('/\.(jpe?g|png|gif|webp|heic)$/i', $url)) {
                $out .= '<a href="' . esc_url($url) . '"><img src="' . esc_url($url) . '" alt="" style="max-width:220px;height:auto;margin:4px 8px 4px 0;border-radius:6px;" /></a>';
            } else {
                $out .= '<a href="' . esc_url($url) . '">' . esc_html($url) . '</a><br>';
            }
        }

        return $out !== '' ? $out : $value;
    }

    /** Entry-ID van stap 1 dat in stap 2 is meegestuurd (verborgen veld inputName "eid"). */
    protected static function linkedEid($entry, $form): int
    {
        foreach ($form['fields'] as $fld) {
            if (($fld->inputName ?? '') === 'eid') {
                return (int) rgar($entry, (string) $fld->id);
            }
        }

        return 0;
    }

    /** Stap 2 = formulier met een verborgen veld inputName "eid". */
    protected static function isStep2Form($form): bool
    {
        foreach ((array) rgar($form, 'fields') as $fld) {
            if (($fld->inputName ?? '') === 'eid') {
                return true;
            }
        }

        return false;
    }

    /** Stap 1 = formulier dat in een bevestiging "eid={entry_id}" doorgeeft. */
    protected static function isStep1Form($form): bool
    {
        if (self::isStep2Form($form)) {
            return false;
        }
        foreach ((array) rgar($form, 'confirmations') as $c) {
            if (strpos((string) rgar($c, 'queryString'), 'eid={entry_id}') !== false) {
                return true;
            }
        }

        return false;
    }
}
