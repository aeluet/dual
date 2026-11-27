<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Arr;

/**
 * UX-11: every translation key must exist in lang/eu and lang/es (PHP and JSON files).
 * Run with `composer lang:check`; CI fails on any difference.
 */
class CheckLangParity extends Command
{
    protected $signature = 'lang:check {--base=eu : Reference locale} {--compare=es : Locale to compare}';

    protected $description = 'Check that the eu and es translation files have the same keys';

    public function handle(): int
    {
        $base = (string) $this->option('base');
        $compare = (string) $this->option('compare');

        $left = $this->keys($base);
        $right = $this->keys($compare);

        $missingRight = array_values(array_diff($left, $right));
        $missingLeft = array_values(array_diff($right, $left));

        foreach ($missingRight as $key) {
            $this->error("Missing in {$compare}: {$key}");
        }
        foreach ($missingLeft as $key) {
            $this->error("Missing in {$base}: {$key}");
        }

        if ($missingRight !== [] || $missingLeft !== []) {
            return self::FAILURE;
        }

        $this->info(sprintf('lang/%s and lang/%s have the same %d keys.', $base, $compare, count($left)));

        return self::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function keys(string $locale): array
    {
        $keys = [];
        $dir = lang_path($locale);

        foreach (glob($dir.'/*.php') ?: [] as $file) {
            $group = basename($file, '.php');
            $data = require $file;
            foreach (array_keys(Arr::dot(is_array($data) ? $data : [])) as $key) {
                $keys[] = $group.'.'.$key;
            }
        }

        $json = lang_path($locale.'.json');
        if (is_file($json)) {
            $data = json_decode((string) file_get_contents($json), true);
            foreach (array_keys(is_array($data) ? $data : []) as $key) {
                $keys[] = 'json:'.$key;
            }
        }

        sort($keys);

        return $keys;
    }
}
