<?php

namespace App\Support;

class Qris
{
    /**
     * Nama file QRIS yang didukung, berurutan dari prioritas tertinggi.
     *
     * @var array<int, string>
     */
    private const CANDIDATES = [
        'qris.jpeg',
        'qris.jpg',
        'qris.png',
    ];

    /**
     * Nama file QRIS merchant yang tersedia di public/images.
     */
    public static function filename(): ?string
    {
        foreach (self::CANDIDATES as $filename) {
            if (is_file(public_path('images/'.$filename))) {
                return $filename;
            }
        }

        return null;
    }

    /**
     * URL publik QRIS merchant, atau null jika belum ada gambar.
     */
    public static function url(): ?string
    {
        $filename = self::filename();

        return $filename === null ? null : asset('images/'.$filename);
    }
}
