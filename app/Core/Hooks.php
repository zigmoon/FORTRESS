<?php

declare(strict_types=1);

namespace Fortress\Core;

final class Hooks
{
    /** @var array<string, array<int, array<int, callable>>> */
    private static array $actions = [];
    /** @var array<string, array<int, array<int, callable>>> */
    private static array $filters = [];
    private static int $sequence = 0;

    public static function addAction(string $hook, callable $callback, int $priority = 10): void
    {
        self::$actions[$hook][$priority][self::$sequence++] = $callback;
    }

    public static function addFilter(string $hook, callable $callback, int $priority = 10): void
    {
        self::$filters[$hook][$priority][self::$sequence++] = $callback;
    }

    public static function doAction(string $hook, mixed ...$args): void
    {
        foreach (self::callbacks(self::$actions, $hook) as $callback) {
            self::invoke($hook, $callback, $args);
        }
    }

    public static function applyFilters(string $hook, mixed $value, mixed ...$args): mixed
    {
        foreach (self::callbacks(self::$filters, $hook) as $callback) {
            try {
                $value = $callback($value, ...$args);
            } catch (\Throwable $e) {
                error_log(sprintf('[hooks] filter %s failed: %s', $hook, $e->getMessage()));
            }
        }
        return $value;
    }

    /** @return array<string, int> */
    public static function registered(): array
    {
        $result = [];
        foreach (self::$actions as $hook => $priorities) {
            $result[$hook] = ($result[$hook] ?? 0) + array_sum(array_map('count', $priorities));
        }
        foreach (self::$filters as $hook => $priorities) {
            $result['filter:' . $hook] = array_sum(array_map('count', $priorities));
        }
        ksort($result);
        return $result;
    }

    public static function reset(): void
    {
        self::$actions = [];
        self::$filters = [];
        self::$sequence = 0;
    }

    /** @return list<callable> */
    private static function callbacks(array $registry, string $hook): array
    {
        if (!isset($registry[$hook])) {
            return [];
        }
        $priorities = $registry[$hook];
        ksort($priorities, SORT_NUMERIC);
        $callbacks = [];
        foreach ($priorities as $group) {
            ksort($group, SORT_NUMERIC);
            foreach ($group as $callback) {
                $callbacks[] = $callback;
            }
        }
        return $callbacks;
    }

    private static function invoke(string $hook, callable $callback, array $args): void
    {
        try {
            $callback(...$args);
        } catch (\Throwable $e) {
            error_log(sprintf('[hooks] action %s failed: %s', $hook, $e->getMessage()));
        }
    }
}
