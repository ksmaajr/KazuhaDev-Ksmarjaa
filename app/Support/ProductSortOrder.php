<?php

namespace App\Support;

use App\Models\LicenseProduct;
use Illuminate\Support\Facades\DB;

class ProductSortOrder
{
    /**
     * Reindex display order as a sequential 1..N list, placing the given product
     * at the requested position (defaults to the end when null or out of range).
     */
    public static function apply(LicenseProduct $target, ?int $position = null): void
    {
        DB::transaction(function () use ($target, $position): void {
            $orderedIds = array_values(array_diff(
                LicenseProduct::query()->orderBy('sort_order')->orderBy('id')->pluck('id')->all(),
                [$target->id]
            ));

            $last = count($orderedIds) + 1;
            $position = ($position !== null && $position >= 1 && $position <= $last) ? $position : $last;

            array_splice($orderedIds, $position - 1, 0, [$target->id]);

            $i = 1;
            foreach ($orderedIds as $id) {
                LicenseProduct::whereKey($id)->update(['sort_order' => $i]);
                $i++;
            }
        });
    }
}
