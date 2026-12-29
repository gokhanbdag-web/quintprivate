<?php
declare(strict_types=1);
namespace Quint\Content;

use PDO;
use Quint\Admin\Records;
use Quint\Core\Locale;

/** Import the editorial layout once, keeping local changes and missing starter blocks intact. */
final class HomepageUpgrade
{
    public static function ensure(PDO $db): void
    {
        $marker = "SELECT 1 FROM settings WHERE setting_key='content.homepage_v2'";
        if ($db->query($marker)->fetchColumn()) { return; }
        // A bare Core installation has no published site content yet.
        if (!$db->query("SELECT 1 FROM admin_records WHERE section='blocks' LIMIT 1")->fetchColumn()) { return; }

        $hasSession = isset($_SESSION) && is_array($_SESSION);
        $actor = $hasSession ? ($_SESSION['uid'] ?? null) : null;
        if ($hasSession) { unset($_SESSION['uid']); }
        $db->beginTransaction();
        try {
            $db->query('SELECT id FROM roles ORDER BY id FOR UPDATE')->fetchAll();
            if (!$db->query($marker)->fetchColumn()) {
                self::apply(new Records($db));
                $db->exec("INSERT INTO settings(setting_key,setting_value) VALUES ('content.homepage_v2','1')");
            }
            $db->commit();
        } catch (\Throwable $error) {
            if ($db->inTransaction()) { $db->rollBack(); }
            throw $error;
        } finally {
            if ($hasSession && $actor !== null) { $_SESSION['uid'] = $actor; }
        }
    }

    private static function apply(Records $records): void
    {
        $dir = dirname(__DIR__, 2).'/database/';
        $seed = json_decode((string)file_get_contents($dir.'site-content.json'), true, 512, JSON_THROW_ON_ERROR);
        $defaults = [];
        foreach ($seed['records'] as $row) {
            if ($row['section'] === 'blocks') { $defaults[$row['key']] = $row; }
        }
        $changes = json_decode((string)file_get_contents($dir.'homepage.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach ($changes as $key => $entry) {
            $section = $entry['region'] === 'strings' ? 'strings' : 'blocks';
            $current = $records->byKey($section, $key);
            $old = $defaults[$key] ?? null;
            if ($old) {
                if (!$current || $current['payload']['region'] !== $entry['region']) { continue; }
                $translations = $current['translations'];
                foreach (Locale::ALL as $lang) {
                    // An editor may have translated just one language or supplied a custom CTA.
                    foreach ($translations[$lang] as $field => $value) {
                        if ($value !== ($old['t'][$lang][$field] ?? '')) { continue 2; }
                    }
                    $translations[$lang] = $entry['t'][$lang] + $translations[$lang];
                }
                if ($translations === $current['translations']) { continue; }
            } else {
                if ($current) { continue; }
                $translations = $entry['t'];
            }
            $records->save($section, (int)($current['id'] ?? 0), [
                'record_key' => $key,
                'enabled' => (string)($current['enabled'] ?? 1),
                'sort_order' => (string)($current['sort_order'] ?? $entry['order']),
                'data' => $current['payload'] ?? ['region' => $entry['region']],
                't' => $translations,
            ], true);
        }
    }
}
