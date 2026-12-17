<?php

return [

    'array' => ':attribute harus berupa daftar.',
    'boolean' => ':attribute harus bernilai benar atau salah.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'extensions' => ':attribute harus berekstensi: :values.',
    'file' => ':attribute harus berupa berkas.',
    'image' => ':attribute harus berupa gambar.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'max' => [
        'array' => ':attribute tidak boleh lebih dari :max item.',
        'file' => ':attribute tidak boleh lebih dari :max kilobita.',
        'numeric' => ':attribute tidak boleh lebih dari :max.',
        'string' => ':attribute tidak boleh lebih dari :max karakter.',
    ],
    'mimes' => ':attribute harus berupa berkas bertipe: :values.',
    'min' => [
        'array' => ':attribute minimal berisi :min item.',
        'file' => ':attribute minimal :min kilobita.',
        'numeric' => ':attribute minimal :min.',
        'string' => ':attribute minimal :min karakter.',
    ],
    'numeric' => ':attribute harus berupa angka.',
    'password' => [
        'letters' => ':attribute harus mengandung minimal satu huruf.',
        'mixed' => ':attribute harus mengandung huruf besar dan huruf kecil.',
        'numbers' => ':attribute harus mengandung minimal satu angka.',
        'symbols' => ':attribute harus mengandung minimal satu simbol.',
        'uncompromised' => ':attribute ini pernah muncul dalam kebocoran data. Pilih :attribute lain.',
    ],
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute sudah digunakan.',
    'uploaded' => ':attribute gagal diunggah.',

    'attributes' => [
        'category' => 'kategori',
        'description' => 'deskripsi',
        'email' => 'email',
        'file' => 'berkas',
        'image' => 'gambar',
        'kind' => 'jenis',
        'name' => 'nama',
        'password' => 'kata sandi',
        'password_confirmation' => 'ulangi kata sandi',
        'promos.1.amount' => 'harga promo satuan',
        'promos.1.starts_on' => 'tanggal mulai promo satuan',
        'promos.1.ends_on' => 'tanggal selesai promo satuan',
        'promos.2.amount' => 'harga promo grosir',
        'promos.2.starts_on' => 'tanggal mulai promo grosir',
        'promos.2.ends_on' => 'tanggal selesai promo grosir',
        'weight' => 'berat',
    ],

];
