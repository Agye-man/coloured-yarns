<?php
require_once APP_ROOT . '/classes/SettingsClass.php';

/**
 * Controller: site settings the admin can change (views/admin/settings.php).
 */
class SettingsController
{
    /** Parts of the Christmas theme, as shown on the Settings page: key => [label, hint]. */
    public const FESTIVE_PARTS = [
        'bar'     => ['Message bar', 'A green ribbon above the menu with your message (below).'],
        'lights'  => ['Snowy menu bar', 'Snow along the menu bar, glowing lights, swaying baubles and a Santa hat on the logo.'],
        'snow'    => ['Falling snow', 'Snowflakes drifting down the page. They never block clicks.'],
        'banner'  => ['Home page Christmas banner', 'A "give something handmade" banner under the main photo, linking to Gift Box.'],
        'snowmen' => ['Snowy footer', 'A snow bank with snowmen, pine trees and presents along the top of the footer.'],
    ];

    public const DEFAULT_MESSAGE = 'Merry Christmas from Accra! Free gift wrapping on every gift box.';
    public const MESSAGE_MAX = 140;

    private static ?array $cache = null;

    private static function all(): array
    {
        if (self::$cache === null) {
            try {
                self::$cache = (new SettingsClass())->getAll();
            } catch (Throwable $e) {
                // Table not created yet (migration 006 not run): behave as "all off".
                error_log('Settings unavailable: ' . $e->getMessage());
                self::$cache = [];
            }
        }
        return self::$cache;
    }

    /**
     * Christmas theme for the shop pages: each part is true only while the main switch is on.
     * @return array{on: bool, bar: bool, lights: bool, snow: bool, banner: bool, snowmen: bool, message: string}
     */
    public static function festive(): array
    {
        $form = self::festiveForm();
        $out = ['on' => $form['on'], 'message' => $form['message']];
        foreach (array_keys(self::FESTIVE_PARTS) as $part) {
            $out[$part] = $form['on'] && $form[$part];
        }
        if (trim($out['message']) === '') {
            $out['bar'] = false;
        }
        return $out;
    }

    /** Raw values for the Settings form (parts keep their state while the main switch is off). */
    public static function festiveForm(): array
    {
        $s = self::all();
        $out = [
            'on'      => ($s['festive_on'] ?? '0') === '1',
            'message' => $s['festive_message'] ?? self::DEFAULT_MESSAGE,
        ];
        foreach (array_keys(self::FESTIVE_PARTS) as $part) {
            $out[$part] = ($s['festive_' . $part] ?? '1') === '1';
        }
        return $out;
    }

    // ---- Custom order prices ----------------------------------------------------------

    /**
     * Extras added to the shop price of a custom piece, and the usual making time.
     * colour / measure: fixed amounts. size_pct: a size the piece isn't sold in costs this % of the shop price on top.
     */
    public const CUSTOM_DEFAULTS = ['auto' => '1', 'colour' => '50', 'size_pct' => '35', 'measure' => '80', 'lead' => '2–3 weeks'];
    public const CUSTOM_MAX_EXTRA = 10000;
    public const CUSTOM_MAX_PCT = 200;

    /** @return array{auto: bool, colour: float, size_pct: float, measure: float, lead: string} */
    public static function customPricing(): array
    {
        $s = self::all();
        $get = fn (string $k) => $s['custom_' . $k] ?? self::CUSTOM_DEFAULTS[$k];
        return [
            'auto'    => $get('auto') === '1',
            'colour'  => (float) $get('colour'),
            'size_pct' => (float) $get('size_pct'),
            'measure' => (float) $get('measure'),
            'lead'    => (string) $get('lead'),
        ];
    }

    /** Save the custom order prices. Returns an error message, or null when saved. */
    public static function saveCustomPricing(array $post): ?string
    {
        $values = ['custom_auto' => !empty($post['custom_auto']) ? '1' : '0'];
        $pct = trim((string) ($post['custom_size_pct'] ?? ''));
        if (!preg_match('/^\d+(\.\d{1,2})?$/', $pct) || (float) $pct > self::CUSTOM_MAX_PCT) {
            return 'Enter the extra for "a size we don\'t stock" as a percentage, e.g. 35 (0 for no extra).';
        }
        $values['custom_size_pct'] = rtrim(rtrim(number_format((float) $pct, 2, '.', ''), '0'), '.');
        $names = ['colour' => 'different colour', 'measure' => 'made to measure'];
        foreach ($names as $key => $label) {
            $raw = trim((string) ($post['custom_' . $key] ?? ''));
            if (!preg_match('/^\d+(\.\d{1,2})?$/', $raw) || (float) $raw > self::CUSTOM_MAX_EXTRA) {
                return 'Enter an amount for "' . $label . '" such as 50 or 50.00 (0 for no extra).';
            }
            $values['custom_' . $key] = number_format((float) $raw, 2, '.', '');
        }
        $lead = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($post['custom_lead'] ?? ''))));
        if (mb_strlen($lead) < 2 || mb_strlen($lead) > 60) {
            return 'Say how long a custom piece usually takes, e.g. "2–3 weeks".';
        }
        $values['custom_lead'] = $lead;
        (new SettingsClass())->save($values);
        self::$cache = null;
        return null;
    }

    /** Save the Christmas switches and message from the Settings form. */
    public static function saveFestive(array $post): void
    {
        $values = ['festive_on' => !empty($post['festive_on']) ? '1' : '0'];
        foreach (array_keys(self::FESTIVE_PARTS) as $part) {
            $values['festive_' . $part] = !empty($post['festive_' . $part]) ? '1' : '0';
        }
        $message = trim(preg_replace('/\s+/', ' ', (string) ($post['festive_message'] ?? '')));
        $values['festive_message'] = mb_substr($message, 0, self::MESSAGE_MAX);
        (new SettingsClass())->save($values);
        self::$cache = null;
    }
}
