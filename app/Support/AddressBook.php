<?php

namespace App\Support;

use App\Models\Address;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AddressBook
{
    /**
     * @return Collection<int, Address>
     */
    public function listFor(User $user): Collection
    {
        return Address::query()
            ->with(['province', 'city', 'district', 'village'])
            ->where('user_id', $user->id)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array{label: string, recipient_name: string, phone: string, province_kode: string, city_kode: string, district_kode: string, village_kode: string, postal_code: string, address_line: string, courier_note: string|null, latitude: float|null, longitude: float|null, is_default: bool}  $data
     */
    public function create(User $user, array $data): Address
    {
        return DB::transaction(function () use ($user, $data): Address {
            $this->lockBuyer($user);

            $makeDefault = $data['is_default'] || ! Address::query()->where('user_id', $user->id)->exists();

            if ($makeDefault) {
                $this->clearDefault($user);
            }

            $address = Address::query()->create([
                ...$data,
                'user_id' => $user->id,
                'is_default' => $makeDefault,
            ]);

            $this->ensureDefault($user);

            return $address->refresh()->load(['province', 'city', 'district', 'village']);
        });
    }

    /**
     * @param  array{label: string, recipient_name: string, phone: string, province_kode: string, city_kode: string, district_kode: string, village_kode: string, postal_code: string, address_line: string, courier_note: string|null, latitude: float|null, longitude: float|null, is_default: bool}  $data
     */
    public function update(Address $address, array $data): Address
    {
        return DB::transaction(function () use ($address, $data): Address {
            $user = $address->user()->firstOrFail();
            $this->lockBuyer($user);

            $onlyAddress = ! Address::query()
                ->where('user_id', $user->id)
                ->whereKeyNot($address->id)
                ->exists();
            $makeDefault = $onlyAddress || $data['is_default'] || $address->is_default;

            if ($makeDefault) {
                $this->clearDefault($user);
            }

            $address->fill([
                ...$data,
                'is_default' => $makeDefault,
            ])->save();

            $this->ensureDefault($user);

            return $address->refresh()->load(['province', 'city', 'district', 'village']);
        });
    }

    public function makeDefault(Address $address): Address
    {
        return DB::transaction(function () use ($address): Address {
            $user = $address->user()->firstOrFail();
            $this->lockBuyer($user);
            $this->clearDefault($user);
            $address->update(['is_default' => true]);

            return $address->refresh()->load(['province', 'city', 'district', 'village']);
        });
    }

    public function delete(Address $address): void
    {
        DB::transaction(function () use ($address): void {
            $user = $address->user()->firstOrFail();
            $this->lockBuyer($user);
            $address->delete();
            $this->ensureDefault($user);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(Address $address): array
    {
        $province = $this->wilayah($address->province);
        $city = $this->wilayah($address->city);
        $district = $this->wilayah($address->district);
        $village = $this->wilayah($address->village);

        return [
            /**
             * @example 01k3exampleaddress00000001
             */
            'id' => $address->id,
            /**
             * @example Rumah
             */
            'label' => $address->label,
            /**
             * @example Nadia Putri
             */
            'recipient_name' => $address->recipient_name,
            /**
             * @example 6281234567890
             */
            'phone' => $address->phone,
            'province' => [
                /**
                 * @example "61"
                 */
                'kode' => (string) $province['kode'],
                /**
                 * @example "Kalimantan Barat"
                 */
                'nama' => $province['nama'],
            ],
            'city' => [
                /**
                 * @example "61.71"
                 */
                'kode' => (string) $city['kode'],
                /**
                 * @example "Kota Pontianak"
                 */
                'nama' => $city['nama'],
            ],
            'district' => [
                /**
                 * @example "61.71.01"
                 */
                'kode' => (string) $district['kode'],
                /**
                 * @example "Pontianak Selatan"
                 */
                'nama' => $district['nama'],
            ],
            'village' => [
                /**
                 * @example "61.71.01.1002"
                 */
                'kode' => (string) $village['kode'],
                /**
                 * @example "Benuamelayu Laut"
                 */
                'nama' => $village['nama'],
            ],
            /**
             * @example 78121
             */
            'postal_code' => $address->postal_code,
            /**
             * @example Jl. Melati No. 12, RT 003 / RW 005
             */
            'address_line' => $address->address_line,
            /**
             * @example Pagar putih, dekat pos satpam.
             */
            'courier_note' => $address->courier_note,
            /**
             * @example -0.02633
             */
            'latitude' => $address->latitude,
            /**
             * @example 109.3425
             */
            'longitude' => $address->longitude,
            /**
             * @example true
             */
            'is_default' => $address->is_default,
            /**
             * @example Jl. Melati No. 12, RT 003 / RW 005, Kel. Benuamelayu Laut, Kec. Pontianak Selatan, Kota Pontianak, Kalimantan Barat 78121
             */
            'full_address' => $this->fullAddress($address, $province, $city, $district, $village),
        ];
    }

    private function lockBuyer(User $user): void
    {
        User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
    }

    private function clearDefault(User $user): void
    {
        Address::query()
            ->where('user_id', $user->id)
            ->where('is_default', true)
            ->update(['is_default' => false]);
    }

    private function ensureDefault(User $user): void
    {
        $hasDefault = Address::query()
            ->where('user_id', $user->id)
            ->where('is_default', true)
            ->exists();

        if ($hasDefault) {
            return;
        }

        Address::query()
            ->where('user_id', $user->id)
            ->orderBy('id')
            ->first()
            ?->update(['is_default' => true]);
    }

    /**
     * @return array{kode: string, nama: string|null}
     */
    private function wilayah(?Wilayah $wilayah): array
    {
        return [
            'kode' => $wilayah?->kode ?? '',
            'nama' => $wilayah?->nama,
        ];
    }

    /**
     * @param  array{kode: string, nama: string|null}  $province
     * @param  array{kode: string, nama: string|null}  $city
     * @param  array{kode: string, nama: string|null}  $district
     * @param  array{kode: string, nama: string|null}  $village
     */
    private function fullAddress(Address $address, array $province, array $city, array $district, array $village): string
    {
        return implode(', ', array_filter([
            $address->address_line,
            $village['nama'] !== null ? 'Kel. '.$village['nama'] : null,
            $district['nama'] !== null ? 'Kec. '.$district['nama'] : null,
            $city['nama'],
            trim(($province['nama'] ?? '').' '.$address->postal_code),
        ]));
    }
}
