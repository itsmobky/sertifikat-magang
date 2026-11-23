<?php
namespace App\Support;

class Evaluation
{
    public const GROUPS = ['prestasi' => 'PRESTASI (MUTU HASIL KERJA)', 'etos' => 'ETOS KERJA'];
    public static function predicate(float|int|string|null $score): string
    {
        if ($score === null || $score === '') return '-';
        return match (true) {
            $score < 30 => 'Kurang Sekali', $score < 51 => 'Kurang',
            $score < 65 => 'Cukup', $score < 80 => 'Baik', default => 'Baik Sekali',
        };
    }
    // Archived certificates retain the rubric used when they were issued.
    public static function legacyPredicate(float|int|string|null $score): string
    {
        if ($score === null || $score === '') return '-';
        return $score >= 85 ? 'Baik Sekali' : ($score >= 70 ? 'Baik' : ($score >= 55 ? 'Cukup' : 'Kurang'));
    }
    public static function average(array $items): ?float
    {
        if (!$items || count(array_filter($items, fn($i) => isset($i['score']) && is_numeric($i['score']))) !== count($items)) return null;
        return round(array_sum(array_column($items, 'score')) / count($items), 2);
    }
    public static function groupAverages(array $items): array
    {
        $result=[];
        foreach (self::GROUPS as $key=>$label) $result[$key]=self::average(array_values(array_filter($items, fn($i)=>($i['group']??null)===$key)));
        return $result;
    }
    public static function finalAverage(array $items): ?float
    {
        $groups=self::groupAverages($items);
        if (in_array(null,$groups,true)) return null;
        return round(array_sum($groups)/count($groups),2);
    }
    public static function normalizeItems(?array $items): array
    {
        if ($items) return array_values(array_map(fn($i)=>['name'=>(string)($i['name']??''),'group'=>$i['group']??'legacy','score'=>isset($i['score']) && is_numeric($i['score'])?(float)$i['score']:null],$items));
        $names=[
            'prestasi'=>['Perancangan dan Pengelolaan Basis Data','Pengembangan Aplikasi Berbasis Web','Implementasi Logika dan Arsitektur Aplikasi','Etos Kerja dan Kedisiplinan','Penerapan Kompetensi Teknis dalam Dunia Kerja'],
            'etos'=>['Kerajinan','Disiplin','Adaptasi','Kreatifitas','Skill dan Pengetahuan'],
        ];
        $result=[];
        foreach ($names as $group=>$rows) foreach($rows as $name) $result[]=['name'=>$name,'group'=>$group,'score'=>null];
        return $result;
    }
    public static function indicators(): array
    {
        return [
            ['Tidak mengerjakan tidak menghasilkan tanpa satu nilai atau tidak berguna','0–29','Kurang Sekali'],
            ['Tidak mencukupi untuk memenuhi persyaratan minimal yang diharapkan dan hasil kerja','30–50','Kurang'],
            ['Hanya mencukupi untuk persyaratan minimal yang diharapkan dari hasil pekerjaan','31–64','Cukup'],
            ['Semua tugas yang dibebankan dilaksanakan dengan lancar hanya terdapat kesalahan-kesalahan kecil mutu tinggi dalam pekerjaan','65–79','Baik'],
            ['Semua tugas yang dibebankan berhasil dengan baik mutu paling tinggi dalam standar pekerjaan','80–100','Baik Sekali'],
        ];
    }
}
