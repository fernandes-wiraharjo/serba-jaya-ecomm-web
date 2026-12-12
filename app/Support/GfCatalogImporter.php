<?php

namespace App\Support;

use App\Models\Admin;
use App\Models\GfImport;
use App\Models\GfProduct;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Exceptions\NoTypeDetectedException;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Reader\Exception as SpreadsheetReaderException;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use SimpleXMLElement;
use Throwable;

class GfCatalogImporter
{
    /**
     * Create or update products from a GF XML or XLSX export.
     *
     * Stock, units, prices, and promotions on products in the file are replaced.
     * Products that are not in the file are left unchanged.
     */
    public function import(UploadedFile $file, Admin $admin): GfImportResult
    {
        $extension = strtolower($file->getClientOriginalExtension());

        $parsed = match ($extension) {
            'xml' => $this->parseXml($file->getContent()),
            'xlsx' => $this->parseXlsx($file),
            default => throw new InvalidArgumentException('This file is not a GF product export.'),
        };

        if ($parsed['products'] === [] && $parsed['promotion_only'] === []) {
            throw new InvalidArgumentException('This file has no GF products.');
        }

        return $this->persist($parsed, $admin, $this->filename($file));
    }

    /**
     * @param  array{
     *     products: array<string, array<string, mixed>>,
     *     promotion_only: array<string, list<array<string, mixed>>>
     * }  $parsed
     */
    private function persist(array $parsed, Admin $admin, string $filename): GfImportResult
    {
        return DB::transaction(function () use ($parsed, $admin, $filename): GfImportResult {
            $created = 0;
            $updated = 0;

            foreach ($parsed['products'] as $row) {
                $product = GfProduct::query()->where('code', $row['code'])->first();

                if ($product === null) {
                    $product = new GfProduct;
                    $product->code = $row['code'];
                    $created++;
                } else {
                    $updated++;
                }

                $product->fill($this->productAttributes($row));
                $product->save();
                $this->replaceChildren($product, $row);
            }

            foreach ($parsed['promotion_only'] as $code => $promotions) {
                $product = GfProduct::query()->where('code', $code)->first();

                if ($product === null) {
                    continue;
                }

                $product->promotions()->delete();
                $this->storePromotions($product, $promotions);
                $updated++;
            }

            GfImport::query()->create([
                'admin_id' => $admin->id,
                'admin_name' => $admin->name,
                'filename' => $filename,
            ]);

            return new GfImportResult($created, $updated);
        });
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function productAttributes(array $row): array
    {
        $attributes = [
            'name' => $row['name'],
            'group_id' => $row['group_id'],
            'group_name' => $row['group_name'],
            'base_unit' => $row['base_unit'],
            'stock' => $row['stock'],
        ];

        if (array_key_exists('status', $row)) {
            $attributes['status'] = $row['status'];
        }

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function replaceChildren(GfProduct $product, array $row): void
    {
        $product->units()->delete();
        $product->purchasePrices()->delete();
        $product->salePrices()->delete();
        $product->promotions()->delete();

        if ($row['units'] !== []) {
            $product->units()->createMany($row['units']);
        }

        if ($row['purchase_prices'] !== []) {
            $product->purchasePrices()->createMany($row['purchase_prices']);
        }

        if ($row['sale_prices'] !== []) {
            $product->salePrices()->createMany($row['sale_prices']);
        }

        $this->storePromotions($product, $row['promotions']);
    }

    /**
     * @param  list<array<string, mixed>>  $promotions
     */
    private function storePromotions(GfProduct $product, array $promotions): void
    {
        foreach ($promotions as $promotion) {
            $prices = $promotion['prices'];
            unset($promotion['prices']);

            $stored = $product->promotions()->create($promotion);

            if ($prices !== []) {
                $stored->prices()->createMany($prices);
            }
        }
    }

    /**
     * @return array{
     *     products: array<string, array<string, mixed>>,
     *     promotion_only: array<string, list<array<string, mixed>>>
     * }
     */
    private function parseXml(string $contents): array
    {
        $previous = libxml_use_internal_errors(true);
        $document = simplexml_load_string($contents, SimpleXMLElement::class, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $document instanceof SimpleXMLElement || $document->getName() !== 'masterBarang') {
            throw new InvalidArgumentException('This file is not a GF product export.');
        }

        $products = [];

        foreach ($document->barang as $barang) {
            $code = $this->text($barang->kode);

            if ($code === '') {
                continue;
            }

            $products[$code] = [
                'code' => $code,
                'name' => $this->text($barang->nama),
                'group_id' => $this->whole($barang->group['id'] ?? 0),
                'group_name' => $this->text($barang->group),
                'base_unit' => $this->text($barang->satuanDasar),
                'stock' => $this->whole($barang->sisaStock),
                'units' => $this->xmlUnits($barang),
                'purchase_prices' => $this->xmlPurchasePrices($barang),
                'sale_prices' => $this->xmlSalePrices($barang),
                'promotions' => $this->xmlPromotions($barang),
            ];
        }

        return [
            'products' => $products,
            'promotion_only' => [],
        ];
    }

    /**
     * @return list<array{position: int, gf_unit_id: int, name: string, conversion: int}>
     */
    private function xmlUnits(SimpleXMLElement $barang): array
    {
        $units = [];
        $position = 1;

        foreach ($barang->satuan as $satuan) {
            $name = $this->text($satuan);

            if ($name === '') {
                continue;
            }

            $units[] = [
                'position' => $position,
                'gf_unit_id' => $this->whole($satuan['id'] ?? 0),
                'name' => $name,
                'conversion' => $this->quantity($satuan['konversi'] ?? null),
            ];
            $position++;
        }

        return $units;
    }

    /**
     * @return list<array{gf_unit_id: int, unit: string, per: int, currency: int, amount: int}>
     */
    private function xmlPurchasePrices(SimpleXMLElement $barang): array
    {
        $prices = [];

        foreach ($barang->hargaBeli as $price) {
            $prices[] = [
                'gf_unit_id' => $this->whole($price['satuanId'] ?? 0),
                'unit' => $this->text($price['satuan'] ?? null),
                'per' => $this->quantity($price['per'] ?? null),
                'currency' => $this->currency($price['mataUang'] ?? null),
                'amount' => $this->whole($price),
            ];
        }

        return $prices;
    }

    /**
     * @return list<array{level: int, gf_unit_id: int, unit: string, per: int, currency: int, amount: int}>
     */
    private function xmlSalePrices(SimpleXMLElement $barang): array
    {
        $prices = [];

        foreach ($barang->hargaJual as $price) {
            $level = $this->whole($price['level'] ?? 0);

            if ($level < 1) {
                continue;
            }

            $prices[$level] = [
                'level' => $level,
                'gf_unit_id' => $this->whole($price['satuanId'] ?? 0),
                'unit' => $this->text($price['satuan'] ?? null),
                'per' => $this->quantity($price['per'] ?? null),
                'currency' => $this->currency($price['mataUang'] ?? null),
                'amount' => $this->whole($price),
            ];
        }

        ksort($prices);

        return array_values($prices);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function xmlPromotions(SimpleXMLElement $barang): array
    {
        $promotions = [];

        foreach ($barang->promo as $promo) {
            $startsOn = $this->date($promo['dari'] ?? null);
            $endsOn = $this->date($promo['sampai'] ?? null);

            if ($startsOn === null || $endsOn === null) {
                continue;
            }

            $percents = [1 => 0, 2 => 0, 3 => 0];
            $discountAmount = 0;
            $prices = [];

            foreach ($promo->children() as $child) {
                if ($child->getName() === 'diskonPersen') {
                    $order = $this->whole($child['urutan'] ?? 0);

                    if ($order >= 1 && $order <= 3) {
                        $percents[$order] = $this->whole($child);
                    }
                }

                if ($child->getName() === 'diskonNilai') {
                    $discountAmount = $this->whole($child);
                }

                if ($child->getName() === 'levelJual') {
                    $level = $this->whole($child['level'] ?? 0);

                    if ($level < 1) {
                        continue;
                    }

                    $levelPercents = [1 => 0, 2 => 0, 3 => 0];
                    $specialPrice = 0;

                    foreach ($child->children() as $nested) {
                        if ($nested->getName() === 'hargaSpesial') {
                            $specialPrice = $this->whole($nested);
                        }

                        if ($nested->getName() === 'diskonPersen') {
                            $order = $this->whole($nested['urutan'] ?? 0);

                            if ($order >= 1 && $order <= 3) {
                                $levelPercents[$order] = $this->whole($nested);
                            }
                        }
                    }

                    $prices[$level] = [
                        'level' => $level,
                        'special_price' => $specialPrice,
                        'discount_percent_1' => $levelPercents[1],
                        'discount_percent_2' => $levelPercents[2],
                        'discount_percent_3' => $levelPercents[3],
                    ];
                }
            }

            ksort($prices);

            $promotions[] = [
                'starts_on' => $startsOn,
                'ends_on' => $endsOn,
                'gf_unit_id' => $this->whole($promo['sat'] ?? 0),
                'note' => $this->nullableText($promo['catatan'] ?? null),
                'discount_percent_1' => $percents[1],
                'discount_percent_2' => $percents[2],
                'discount_percent_3' => $percents[3],
                'discount_amount' => $discountAmount,
                'prices' => array_values($prices),
            ];
        }

        return $promotions;
    }

    /**
     * @return array{
     *     products: array<string, array<string, mixed>>,
     *     promotion_only: array<string, list<array<string, mixed>>>
     * }
     */
    private function parseXlsx(UploadedFile $file): array
    {
        try {
            $sheets = Excel::toArray(new class implements ToArray
            {
                public function array(array $array): void {}
            }, $file, null, ExcelFormat::XLSX);
        } catch (NoTypeDetectedException|SpreadsheetReaderException) {
            throw new InvalidArgumentException('This file is not a GF product export.');
        }

        $products = [];
        $promotionsByCode = [];
        $sawProducts = false;

        foreach ($sheets as $sheet) {
            $parsed = $this->sheetRows($sheet);
            $headers = $parsed['headers'];

            if (in_array('Sisa Stok', $headers, true) && in_array('Kode Barang', $headers, true)) {
                $sawProducts = true;

                foreach ($parsed['rows'] as $row) {
                    $product = $this->productFromXlsxRow($row, $headers);

                    if ($product !== null) {
                        $products[$product['code']] = $product;
                    }
                }
            }

            if (in_array('Mulai', $headers, true) && in_array('Kode Barang', $headers, true)) {
                foreach ($parsed['rows'] as $row) {
                    $code = $this->text($row['Kode Barang'] ?? null);
                    $promotion = $this->promotionFromXlsxRow($row, $headers);

                    if ($code === '' || $promotion === null) {
                        continue;
                    }

                    $promotionsByCode[$code][] = $promotion;
                }
            }
        }

        if (! $sawProducts) {
            throw new InvalidArgumentException('This file is not a GF product export.');
        }

        foreach (array_keys($products) as $code) {
            $products[$code]['promotions'] = $promotionsByCode[$code] ?? [];
            unset($promotionsByCode[$code]);
        }

        return [
            'products' => $products,
            'promotion_only' => $promotionsByCode,
        ];
    }

    /**
     * @param  list<list<mixed>>  $sheet
     * @return array{headers: list<string>, rows: list<array<string, mixed>>}
     */
    private function sheetRows(array $sheet): array
    {
        if ($sheet === []) {
            return [
                'headers' => [],
                'rows' => [],
            ];
        }

        $headers = array_map(fn (mixed $header): string => trim((string) $header), $sheet[0]);
        $rows = [];

        foreach (array_slice($sheet, 1) as $row) {
            $assoc = [];

            foreach ($headers as $index => $header) {
                if ($header === '') {
                    continue;
                }

                $assoc[$header] = $row[$index] ?? null;
            }

            $rows[] = $assoc;
        }

        return [
            'headers' => array_values(array_filter($headers, fn (string $header): bool => $header !== '')),
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $headers
     * @return array<string, mixed>|null
     */
    private function productFromXlsxRow(array $row, array $headers): ?array
    {
        $code = $this->text($row['Kode Barang'] ?? null);

        if ($code === '') {
            return null;
        }

        $units = [];

        for ($position = 1; $position <= 10; $position++) {
            $header = "Satuan {$position}";

            if (! in_array($header, $headers, true)) {
                continue;
            }

            $name = $this->text($row[$header] ?? null);

            if ($name === '') {
                continue;
            }

            $units[] = [
                'position' => $position,
                'gf_unit_id' => null,
                'name' => $name,
                'conversion' => $this->quantity($row["Konversi {$position}"] ?? null),
            ];
        }

        $purchasePrices = [];

        if (in_array('Harga Beli', $headers, true) && $this->text($row['Harga Beli'] ?? null) !== '') {
            $purchasePrices[] = [
                'gf_unit_id' => null,
                'unit' => $this->text($row['Satuan Harga Beli'] ?? null),
                'per' => $this->quantity($row['Per Harga Beli'] ?? null),
                'currency' => $this->currency($row['Mata Uang Harga Beli'] ?? null),
                'amount' => $this->whole($row['Harga Beli']),
            ];
        }

        $salePrices = [];

        for ($level = 1; $level <= 5; $level++) {
            $header = "Harga Jual {$level}";

            if (! in_array($header, $headers, true) || $this->text($row[$header] ?? null) === '') {
                continue;
            }

            $salePrices[] = [
                'level' => $level,
                'gf_unit_id' => null,
                'unit' => $this->text($row["Satuan Harga Jual {$level}"] ?? null),
                'per' => $this->quantity($row["Per Harga Jual {$level}"] ?? null),
                'currency' => $this->currency($row["Mata Uang Harga Jual {$level}"] ?? null),
                'amount' => $this->whole($row[$header]),
            ];
        }

        $product = [
            'code' => $code,
            'name' => $this->text($row['Nama Barang'] ?? null),
            'group_id' => $this->whole($row['ID Grup'] ?? 0),
            'group_name' => $this->text($row['Grup'] ?? null),
            'base_unit' => $this->text($row['Satuan Dasar'] ?? null),
            'stock' => $this->whole($row['Sisa Stok'] ?? 0),
            'units' => $units,
            'purchase_prices' => $purchasePrices,
            'sale_prices' => $salePrices,
            'promotions' => [],
        ];

        if (in_array('Status', $headers, true)) {
            $product['status'] = $this->nullableText($row['Status'] ?? null);
        }

        return $product;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $headers
     * @return array<string, mixed>|null
     */
    private function promotionFromXlsxRow(array $row, array $headers): ?array
    {
        $startsOn = $this->date($row['Mulai'] ?? null);
        $endsOn = $this->date($row['Berakhir'] ?? null);

        if ($startsOn === null || $endsOn === null) {
            return null;
        }

        $prices = [];

        for ($level = 1; $level <= 5; $level++) {
            $header = "Harga Spesial {$level}";

            if (! in_array($header, $headers, true)) {
                continue;
            }

            $prices[] = [
                'level' => $level,
                'special_price' => $this->whole($row[$header] ?? null),
                'discount_percent_1' => $this->whole($row["Diskon % {$level}.1"] ?? null),
                'discount_percent_2' => $this->whole($row["Diskon % {$level}.2"] ?? null),
                'discount_percent_3' => $this->whole($row["Diskon % {$level}.3"] ?? null),
            ];
        }

        return [
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'gf_unit_id' => $this->whole($row['ID Satuan'] ?? 0),
            'note' => $this->nullableText($row['Catatan'] ?? null),
            'discount_percent_1' => $this->whole($row['Diskon % 1'] ?? null),
            'discount_percent_2' => $this->whole($row['Diskon % 2'] ?? null),
            'discount_percent_3' => $this->whole($row['Diskon % 3'] ?? null),
            'discount_amount' => $this->whole($row['Diskon Nilai'] ?? null),
            'prices' => $prices,
        ];
    }

    private function filename(UploadedFile $file): string
    {
        $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));
        $name = trim($name);

        if ($name === '' || $name === '.' || $name === '..') {
            $extension = strtolower($file->getClientOriginalExtension());

            return $extension === '' ? 'gf-export' : 'gf-export.'.$extension;
        }

        return mb_substr($name, 0, 255);
    }

    private function text(mixed $value): string
    {
        if ($value instanceof SimpleXMLElement) {
            $value = (string) $value;
        }

        if ($value === null) {
            return '';
        }

        return trim((string) $value);
    }

    private function nullableText(mixed $value): ?string
    {
        $text = $this->text($value);

        return $text === '' ? null : $text;
    }

    private function whole(mixed $value): int
    {
        if ($value instanceof SimpleXMLElement) {
            $value = (string) $value;
        }

        if ($value === null || $value === '') {
            return 0;
        }

        if (is_int($value)) {
            return $value;
        }

        if (is_float($value) || (is_string($value) && is_numeric($value))) {
            return (int) round((float) $value);
        }

        return 0;
    }

    private function quantity(mixed $value): int
    {
        if ($value instanceof SimpleXMLElement) {
            $value = (string) $value;
        }

        if ($value === null || $value === '') {
            return 1;
        }

        return $this->whole($value);
    }

    private function currency(mixed $value): int
    {
        if ($value instanceof SimpleXMLElement) {
            $value = (string) $value;
        }

        if ($value === null || $value === '') {
            return 1;
        }

        return $this->whole($value);
    }

    private function date(mixed $value): ?string
    {
        if ($value instanceof SimpleXMLElement) {
            $value = (string) $value;
        }

        if ($value === null || $value === '') {
            return null;
        }

        try {
            if (is_numeric($value)) {
                return Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
            }

            return Carbon::parse((string) $value)->toDateString();
        } catch (Throwable) {
            throw new InvalidArgumentException('This file is not a GF product export.');
        }
    }
}
