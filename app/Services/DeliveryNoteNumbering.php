<?php

namespace App\Services;

use App\Models\DeliveryNote;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DeliveryNoteNumbering
{
    private const MONTHS = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    // Both operations run in the caller's transaction after it locks the invoice.
    public function issue(CarbonImmutable $date): string
    {
        DB::table('delivery_note_sequences')->insertOrIgnore(['year' => $date->year, 'last_number' => 0]);

        $sequence = $this->sequence($date->year);
        $next = $sequence->lockForUpdate()->first()->last_number + 1;
        $sequence->update(['last_number' => $next]);

        return sprintf('%03d/SJ/SIS/%s/%d', $next, self::MONTHS[$date->month], $date->year);
    }

    public function delete(DeliveryNote $note): void
    {
        $year = $note->shipped_on->year;
        $sequence = $this->sequence($year);
        $counter = $sequence->lockForUpdate()->first();
        $note->deleteOrFail();

        if ($counter === null || (int) $counter->last_number !== $this->serial($note->number)) {
            return;
        }

        // Read the latest committed rows even if a snapshot was opened before taking the sequence lock.
        $lastNumber = DeliveryNote::query()
            ->where('shipped_on', '>=', "$year-01-01")
            ->where('shipped_on', '<', ($year + 1).'-01-01')
            ->lockForUpdate()
            ->pluck('number')
            ->map($this->serial(...))
            ->max();

        $sequence->update(['last_number' => $lastNumber ?? 0]);
    }

    private function sequence(int $year): Builder
    {
        return DB::table('delivery_note_sequences')->where('year', $year);
    }

    private function serial(string $number): int
    {
        return (int) Str::before($number, '/');
    }
}
