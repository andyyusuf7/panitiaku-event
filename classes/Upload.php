<?php
/**
 * Kelas Upload
 * Menangani unggah gambar (foto profil dan pamflet) dengan validasi ukuran, tipe MIME asli,
 * dan nama berkas acak sehingga nama dari pengguna tidak pernah dipakai.
 */
class Upload
{
    private const MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public static function dir(string $sub): string
    {
        $d = dirname(__DIR__) . '/uploads/' . $sub;
        if (!is_dir($d)) {
            @mkdir($d, 0775, true);
        }
        return $d;
    }

    /** @return array{0:?string,1:?string} [nama berkas tersimpan, pesan error] */
    public static function gambar(array $f, string $sub, string $prefix, int $maks = 2097152): array
    {
        $kode = $f['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($kode === UPLOAD_ERR_NO_FILE) {
            return [null, 'Pilih berkas gambar terlebih dahulu.'];
        }
        if ($kode === UPLOAD_ERR_INI_SIZE || $kode === UPLOAD_ERR_FORM_SIZE) {
            return [null, 'Ukuran gambar melebihi batas server.'];
        }
        if ($kode !== UPLOAD_ERR_OK) {
            return [null, 'Unggah gagal (kode ' . (int)$kode . '). Coba berkas lain.'];
        }
        if ((int)($f['size'] ?? 0) > $maks) {
            return [null, 'Ukuran gambar maksimal ' . round($maks / 1048576) . ' MB.'];
        }
        $tmp = (string)($f['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return [null, 'Berkas tidak valid.'];
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!isset(self::MIME[$mime]) || @getimagesize($tmp) === false) {
            return [null, 'Format harus gambar JPG, PNG, atau WebP.'];
        }
        $nama = $prefix . '_' . bin2hex(random_bytes(6)) . '.' . self::MIME[$mime];
        if (!move_uploaded_file($tmp, self::dir($sub) . '/' . $nama)) {
            return [null, 'Gagal menyimpan berkas. Periksa izin tulis folder uploads.'];
        }
        return [$nama, null];
    }

    public static function hapus(?string $nama, string $sub): void
    {
        if ($nama && preg_match('/^[A-Za-z0-9_.-]+$/', $nama)) {
            $p = self::dir($sub) . '/' . $nama;
            if (is_file($p)) {
                @unlink($p);
            }
        }
    }
}
