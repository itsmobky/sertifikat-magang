<?php

namespace App\Support;

class Evaluation
{
    /**
     * Predikat baku dari satu nilai 0-100. Dipakai di semua tempat
     * (lampiran, PDF, dashboard) agar tidak ada dua predikat berbeda
     * untuk angka yang sama.
     */
    public static function predicate(float|int|string|null $score): string
    {
        if ($score === null || $score === '') {
            return '-';
        }
        $s = (float) $score;
        if ($s >= 85) {
            return 'Baik Sekali';
        }
        if ($s >= 70) {
            return 'Baik';
        }
        if ($s >= 55) {
            return 'Cukup';
        }

        return 'Kurang';
    }

    /**
     * Rata-rata sederhana dari daftar nilai komponen (nilai boleh null,
     * diabaikan). Mengembalikan null bila tidak ada komponen terisi.
     */
    public static function average(array $items): ?float
    {
        $scores = [];
        foreach ($items as $item) {
            $score = $item['score'] ?? null;
            if ($score !== null && $score !== '' && is_numeric($score)) {
                $scores[] = (float) $score;
            }
        }

        return $scores === [] ? null : round(array_sum($scores) / count($scores), 2);
    }

    /**
     * Normalisasi bentuk evaluation_items menjadi struktur tetap:
     * [['name' => string, 'score' => ?float], ...]
     */
    public static function normalizeItems(mixed $items): array
    {
        $defaults = ['Kedisiplinan', 'Tanggung jawab', 'Kerja sama', 'Kualitas hasil kerja'];
        $out = [];
        $rows = is_array($items) ? array_values($items) : [];
        if ($rows === []) {
            $rows = array_map(fn ($name) => ['name' => $name, 'score' => null], $defaults);
        }
        foreach ($rows as $i => $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $score = $row['score'] ?? null;
            $out[] = [
                'name' => $name !== '' ? $name : ($defaults[$i] ?? 'Komponen '.($i + 1)),
                'score' => ($score !== null && $score !== '' && is_numeric($score)) ? (float) $score : null,
            ];
        }

        return $out;
    }
}
