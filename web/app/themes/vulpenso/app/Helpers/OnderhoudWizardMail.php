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
 * Formulieren worden op TITEL herkend, zodat het ook op andere omgevingen werkt
 * waar de form-ID's afwijken.
 */
class OnderhoudWizardMail
{
    const STEP1_TITLE = 'Onderhoud';
    const STEP2_TITLE = 'Aanvraag voltooien';
    const DELAY       = 1800;                 // 30 minuten
    const HOOK        = 'vlp_send_delayed_lead';
    const META_DONE   = 'vlp_step2_done';

    public static function init(): void
    {
        add_action(self::HOOK, [self::class, 'sendDelayedLead'], 10, 1);
        add_filter('gform_disable_notification', [self::class, 'maybeDisableStep1'], 10, 4);
        add_action('gform_after_submission', [self::class, 'afterSubmission'], 10, 2);
        add_filter('gform_merge_tag_filter', [self::class, 'photoThumbnails'], 10, 5);
    }

    /** Onderdruk de directe beheerdersmail van stap 1 (wordt later gepland verstuurd). */
    public static function maybeDisableStep1($disabled, $notification, $form, $entry)
    {
        if (! empty($GLOBALS['vlp_allow_step1_notif'])) {
            return $disabled; // tijdens de geplande verzending wél toestaan
        }
        if ((int) rgar($form, 'id') === self::formIdByTitle(self::STEP1_TITLE)) {
            return true;
        }

        return $disabled;
    }

    /** Plan stap-1 mail in, of annuleer 'm wanneer stap 2 wordt afgerond. */
    public static function afterSubmission($entry, $form): void
    {
        $form_id = (int) rgar($form, 'id');

        if ($form_id === self::formIdByTitle(self::STEP1_TITLE)) {
            $entry_id = (int) rgar($entry, 'id');
            if (! wp_next_scheduled(self::HOOK, [$entry_id])) {
                wp_schedule_single_event(time() + self::DELAY, self::HOOK, [$entry_id]);
            }
            return;
        }

        if ($form_id === self::formIdByTitle(self::STEP2_TITLE)) {
            $eid = self::linkedEid($entry, $form);
            if ($eid) {
                gform_update_meta($eid, self::META_DONE, 1);
                wp_clear_scheduled_hook(self::HOOK, [$eid]);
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

    /** Form-ID op basis van titel (gecached). */
    protected static function formIdByTitle(string $title): int
    {
        static $cache = [];

        if (! isset($cache[$title])) {
            $cache[$title] = 0;
            if (class_exists('GFAPI')) {
                foreach (\GFAPI::get_forms() as $form) {
                    if (($form['title'] ?? '') === $title) {
                        $cache[$title] = (int) $form['id'];
                        break;
                    }
                }
            }
        }

        return $cache[$title];
    }
}
