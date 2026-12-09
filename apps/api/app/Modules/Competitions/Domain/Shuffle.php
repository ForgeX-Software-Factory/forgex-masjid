<?php

namespace App\Modules\Competitions\Domain;

/**
 * Deterministic per-attempt ordering. The same attempt always sees the same
 * order (so resuming is stable) and nothing extra is stored. Correctness is
 * tied to option ids, so reordering never changes scoring.
 */
final class Shuffle
{
    /**
     * @template T
     *
     * @param  list<T>  $items
     * @param  callable(T): string  $id
     * @return list<T>
     */
    public static function order(array $items, string $seed, callable $id): array
    {
        usort($items, static function (mixed $a, mixed $b) use ($seed, $id): int {
            return [hash('crc32b', $seed.'|'.$id($a)), $id($a)] <=> [hash('crc32b', $seed.'|'.$id($b)), $id($b)];
        });

        return $items;
    }
}
