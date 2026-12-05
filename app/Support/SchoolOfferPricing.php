<?php

namespace App\Support;

final class SchoolOfferPricing
{
    public const WITH_CBT = ['cbt', 'pilihan', 'lengkap'];

    public const SERVICE_LABELS = [
        'portal' => 'Tarif Portal Sekolah',
        'pilihan' => 'Biaya modul pilihan',
        'lengkap' => 'Biaya Portal Sekolah',
        'website' => 'Biaya pembuatan website',
    ];

    public static function cbtSubtotal(?int $rate, ?int $students): ?int
    {
        return $rate === null || $students === null ? null : $rate * $students;
    }

    public static function rupiah(int $amount): string
    {
        return 'Rp '.preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', (string) $amount);
    }

    public static function packageTotal(string $package, ?int $cbtSubtotal, ?int $serviceFee): ?int
    {
        return match ($package) {
            'cbt' => $cbtSubtotal,
            'pilihan', 'lengkap' => $cbtSubtotal === null || $serviceFee === null ? null : $cbtSubtotal + $serviceFee,
            default => $serviceFee,
        };
    }
}
