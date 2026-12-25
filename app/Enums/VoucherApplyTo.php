<?php

namespace App\Enums;

enum VoucherApplyTo: string
{
    case Cart = 'cart';
    case Products = 'products';
    case Shipping = 'shipping';
    case Items = 'items';
    case Categories = 'categories';

    public function label(): string
    {
        return match ($this) {
            self::Cart => 'Seluruh keranjang',
            self::Products => 'Total harga produk saja',
            self::Shipping => 'Ongkir saja',
            self::Items => 'Produk terpilih',
            self::Categories => 'Kategori terpilih',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Cart => 'Potongan berlaku untuk seluruh keranjang, termasuk ongkir.',
            self::Products => 'Potongan hanya untuk total harga produk. Ongkir tetap dibayar penuh.',
            self::Shipping => 'Potongan hanya untuk ongkir.',
            self::Items => 'Potongan hanya untuk produk yang dipilih.',
            self::Categories => 'Potongan hanya untuk produk di kategori yang dipilih.',
        };
    }
}
