<?php

namespace App\Support;

use App\Models\Wilayah;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class WilayahSync
{
    /**
     * Download the wilayah SQL dump and upsert kode plus nama.
     * Existing delivery flags are kept. New rows stay inactive.
     *
     * @return array{created: int, updated: int, unchanged: int}
     */
    public function sync(): array
    {
        $rows = $this->parse($this->download());

        if ($rows === []) {
            throw new InvalidArgumentException('Berkas wilayah tidak berisi data.');
        }

        $created = 0;
        $updated = 0;
        $unchanged = 0;

        DB::transaction(function () use ($rows, &$created, &$updated, &$unchanged): void {
            foreach (array_chunk($rows, 500) as $chunk) {
                $existing = Wilayah::query()
                    ->whereIn('kode', array_column($chunk, 'kode'))
                    ->get(['kode', 'nama', 'parent_kode', 'level'])
                    ->keyBy('kode');

                $payload = [];

                foreach ($chunk as $row) {
                    $current = $existing->get($row['kode']);

                    if ($current === null) {
                        $created++;
                    } elseif (
                        $current->nama !== $row['nama']
                        || $current->parent_kode !== $row['parent_kode']
                        || $current->level !== $row['level']
                    ) {
                        $updated++;
                    } else {
                        $unchanged++;
                    }

                    $payload[] = [
                        'kode' => $row['kode'],
                        'nama' => $row['nama'],
                        'parent_kode' => $row['parent_kode'],
                        'level' => $row['level'],
                        'is_active' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                Wilayah::query()->upsert(
                    $payload,
                    uniqueBy: ['kode'],
                    update: ['nama', 'parent_kode', 'level', 'updated_at'],
                );
            }
        });

        return [
            'created' => $created,
            'updated' => $updated,
            'unchanged' => $unchanged,
        ];
    }

    private function download(): string
    {
        $url = (string) config('wilayah.source_url');

        try {
            $response = Http::connectTimeout(5)
                ->timeout(60)
                ->retry([200, 500, 1000], throw: false)
                ->get($url);
        } catch (ConnectionException) {
            throw new RuntimeException('Gagal mengunduh data wilayah.');
        }

        if (! $response->successful()) {
            throw new RuntimeException('Gagal mengunduh data wilayah.');
        }

        $body = $response->body();

        if (trim($body) === '') {
            throw new InvalidArgumentException('Berkas wilayah kosong.');
        }

        return $body;
    }

    /**
     * @return list<array{kode: string, nama: string, parent_kode: string|null, level: int}>
     */
    public function parse(string $sql): array
    {
        preg_match_all("/\\('((?:[^']|'')*)','((?:[^']|'')*)'\\)/", $sql, $matches, PREG_SET_ORDER);

        $rows = [];

        foreach ($matches as $match) {
            $kode = str_replace("''", "'", $match[1]);
            $nama = str_replace("''", "'", $match[2]);

            if (preg_match('/^\d{2}(?:\.\d{2}(?:\.\d{2}(?:\.\d{4})?)?)?$/', $kode) !== 1) {
                continue;
            }

            if ($nama === '' || mb_strlen($nama) > 100) {
                continue;
            }

            $rows[$kode] = [
                'kode' => $kode,
                'nama' => $nama,
                'parent_kode' => Wilayah::parentKode($kode),
                'level' => Wilayah::levelFor($kode),
            ];
        }

        return array_values($rows);
    }
}
