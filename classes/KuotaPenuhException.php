<?php
/**
 * Exception khusus: dilempar saat sebuah divisi sudah mencapai kuota.
 * Turunan RuntimeException (jadi bisa ditangkap lewat catch RuntimeException atau Throwable).
 */
class KuotaPenuhException extends RuntimeException
{
    private int $terisi;
    private int $kuota;

    public function __construct(string $divisi, int $terisi, int $kuota)
    {
        $this->terisi = $terisi;
        $this->kuota  = $kuota;
        parent::__construct('Kuota divisi ' . $divisi . ' sudah penuh (' . $terisi . ' dari ' . $kuota
            . '). Tolak calon ini atau minta Admin menambah kuota.');
    }

    public function get_terisi(): int { return $this->terisi; }
    public function get_kuota(): int  { return $this->kuota; }
}
