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
