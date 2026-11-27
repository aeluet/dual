<?php

namespace App\Domain\Imports\Support;

/**
 * A problem found in a row, stored in import_rows.errors as
 * ['level' => 'error'|'warning', 'key' => 'lang.key', 'params' => [...]].
 * Messages are translated at display time (UX-05, SC 3.3.3: they explain how to fix it).
 */
final class Issue
{
    public const ERROR = 'error';

    public const WARNING = 'warning';

    /**
     * @param  array<string, scalar|null>  $params
     * @return array{level: string, key: string, params: array<string, scalar|null>}
     */
    public static function error(string $key, array $params = []): array
    {
        return ['level' => self::ERROR, 'key' => $key, 'params' => $params];
    }

    /**
     * @param  array<string, scalar|null>  $params
     * @return array{level: string, key: string, params: array<string, scalar|null>}
     */
    public static function warning(string $key, array $params = []): array
    {
        return ['level' => self::WARNING, 'key' => $key, 'params' => $params];
    }

    /**
     * @param  list<array{level: string, key: string, params: array<string, scalar|null>}>  $issues
     */
    public static function hasErrors(array $issues): bool
    {
        foreach ($issues as $issue) {
            if ($issue['level'] === self::ERROR) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array{level?: string, key?: string, params?: array<string, scalar|null>}  $issue
     */
    public static function message(array $issue): string
    {
        $params = array_map(fn ($v): string => (string) $v, $issue['params'] ?? []);

        return (string) __((string) ($issue['key'] ?? ''), $params);
    }
}
