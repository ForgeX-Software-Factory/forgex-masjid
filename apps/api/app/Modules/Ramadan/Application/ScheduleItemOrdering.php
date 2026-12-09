<?php

namespace App\Modules\Ramadan\Application;

final class ScheduleItemOrdering
{
    /**
     * Gives items without an explicit display_order the next free position
     * within their day, in submission order.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    public static function assign(array $items): array
    {
        $used = [];
        foreach ($items as $item) {
            if (isset($item['display_order'])) {
                $used[(int) $item['day_number']][(int) $item['display_order']] = true;
            }
        }

        $next = [];
        foreach ($items as $index => $item) {
            if (isset($item['display_order'])) {
                continue;
            }

            $day = (int) $item['day_number'];
            $position = $next[$day] ?? 0;
            while (isset($used[$day][$position])) {
                $position++;
            }

            $items[$index]['display_order'] = $position;
            $used[$day][$position] = true;
            $next[$day] = $position + 1;
        }

        return $items;
    }
}
