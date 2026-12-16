<?php
/**
 * Interface Meringkas (kontrak).
 * Setiap kelas yang mengimplementasikannya WAJIB menyediakan ringkasan() yang mengembalikan array.
 * Dipakai oleh kelas yang tidak berhubungan lewat pewarisan (KoorDivisi, Laporan, Rundown),
 * sehingga fungsi lain cukup bergantung pada tipe Meringkas, bukan pada kelas tertentu.
 */
interface Meringkas
{
    public function ringkasan(): array;
}
