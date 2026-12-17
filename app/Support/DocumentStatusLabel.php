<?php

namespace App\Support;

class DocumentStatusLabel
{
    public static function security(?string $status): string
    {
        return match ($status) {
            'clean' => 'Pemeriksaan keamanan selesai',
            'pending', 'unavailable' => 'Menunggu pemeriksaan keamanan',
            'failed', 'quarantined' => 'Berkas belum dapat digunakan',
            default => 'Status keamanan belum tersedia',
        };
    }

    public static function review(?string $status): string
    {
        return match ($status) {
            'accepted' => 'Dokumen diterima setelah ditinjau',
            'rejected' => 'Dokumen ditolak',
            'pending' => 'Belum ditinjau panitia',
            default => 'Status peninjauan belum tersedia',
        };
    }
}
