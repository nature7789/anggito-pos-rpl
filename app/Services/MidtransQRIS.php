<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pembayaran QRIS lewat Midtrans Core API (SANDBOX), permintaan dosen di luar SRS (S3-07).
 * Dipanggil TransaksiController; tidak punya route. Tanpa webhook: status selalu ditanyakan
 * server ke Midtrans. Server Key dibaca dari config (asal .env) dan hanya dikirim ke Midtrans
 * sebagai Basic auth: tidak pernah dikirim ke browser atau ditulis ke log.
 */
class MidtransQRIS
{
    // Alamat ditulis tetap supaya alamat produksi Midtrans tidak mungkin terpakai
    public const ALAMAT_SANDBOX = 'https://api.sandbox.midtrans.com';

    public const MASA_BERLAKU_MENIT = 15;

    // Jenis kegagalan terakhir (lihat getGalat())
    public const GALAT_KUNCI_DITOLAK = 'kunci_ditolak';

    public const GALAT_TIDAK_MERESPONS = 'tidak_merespons';

    // Midtrans menjawab 404: order_id tidak dikenal
    public const GALAT_TIDAK_DITEMUKAN = 'tidak_ditemukan';

    // Hasil bacaStatus()
    public const LUNAS = 'lunas';

    public const MENUNGGU = 'menunggu';

    public const KEDALUWARSA = 'kedaluwarsa';

    public const BATAL = 'batal';

    public const TIDAK_SESUAI = 'tidak_sesuai';

    private ?string $galat = null;

    // Peringatan "key kosong" cukup ditulis sekali per request
    private bool $kunciKosongDicatat = false;

    /**
     * Midtrans dipakai jika MIDTRANS_AKTIF=true dan Server Key terisi.
     * Key kosong: QRIS kembali dikonfirmasi manual, dan dicatat di log.
     */
    public function aktif(): bool
    {
        if (! filter_var(config('services.midtrans.aktif'), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        if ($this->serverKey() === '') {
            if (! $this->kunciKosongDicatat) {
                Log::warning('Midtrans tidak dipakai: MIDTRANS_SERVER_KEY kosong, QRIS dikonfirmasi manual');
                $this->kunciKosongDicatat = true;
            }

            return false;
        }

        return true;
    }

    /**
     * Membuat tagihan QRIS sebesar $total (dihitung server). Berhasil: ['url_qr' => string].
     * Gagal: null, jenisnya dari getGalat().
     *
     * @return array{url_qr: string}|null
     */
    public function buatTagihan(string $orderId, int $total): ?array
    {
        $respons = $this->kirim('buat tagihan', $orderId, fn (PendingRequest $http) => $http->post('/v2/charge', [
            'payment_type' => 'qris',
            'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $total],
            'qris' => ['acquirer' => 'gopay'],
            'custom_expiry' => ['expiry_duration' => self::MASA_BERLAKU_MENIT, 'unit' => 'minute'],
        ]));

        if ($respons === null) {
            return null;
        }

        $urlQr = collect($respons->json('actions', []))->firstWhere('name', 'generate-qr-code')['url'] ?? null;

        if ($respons->json('status_code') !== '201' || ! is_string($urlQr) || ! str_starts_with($urlQr, 'https://')) {
            return $this->gagal('buat tagihan', $orderId, $respons, self::GALAT_TIDAK_MERESPONS);
        }

        return ['url_qr' => $urlQr];
    }

    /**
     * Status transaksi langsung dari Midtrans. Gagal: null, jenisnya dari getGalat().
     *
     * @return array<string, mixed>|null
     */
    public function cekStatus(string $orderId): ?array
    {
        $respons = $this->kirim('cek status', $orderId,
            fn (PendingRequest $http) => $http->get('/v2/'.rawurlencode($orderId).'/status'));

        if ($respons === null) {
            return null;
        }

        if ($respons->status() === 404 || $respons->json('status_code') === '404') {
            return $this->gagal('cek status', $orderId, $respons, self::GALAT_TIDAK_DITEMUKAN);
        }

        if (! is_string($respons->json('transaction_status'))) {
            return $this->gagal('cek status', $orderId, $respons, self::GALAT_TIDAK_MERESPONS);
        }

        return $respons->json();
    }

    /**
     * Membatalkan tagihan yang masih menunggu. True jika Midtrans menyatakan dibatalkan.
     */
    public function batalkan(string $orderId): bool
    {
        $respons = $this->kirim('batalkan', $orderId,
            fn (PendingRequest $http) => $http->post('/v2/'.rawurlencode($orderId).'/cancel'));

        if ($respons === null) {
            return false;
        }

        if ($respons->json('transaction_status') !== 'cancel') {
            $this->gagal('batalkan', $orderId, $respons, self::GALAT_TIDAK_MERESPONS);

            return false;
        }

        return true;
    }

    /**
     * Lunas = settlement, jenis qris, order_id sama, dan nominal sama dengan total server.
     *
     * @param  array<string, mixed>  $status  hasil cekStatus()
     */
    public function isLunas(array $status, string $orderId, int $total): bool
    {
        return ($status['transaction_status'] ?? null) === 'settlement'
            && ($status['payment_type'] ?? null) === 'qris'
            && ($status['order_id'] ?? null) === $orderId
            && self::nominalSama($status['gross_amount'] ?? null, $total);
    }

    /**
     * Mengubah status Midtrans menjadi salah satu konstanta LUNAS / MENUNGGU / KEDALUWARSA / BATAL / TIDAK_SESUAI.
     *
     * @param  array<string, mixed>  $status  hasil cekStatus()
     */
    public function bacaStatus(array $status, string $orderId, int $total): string
    {
        return match ($status['transaction_status'] ?? null) {
            'settlement' => $this->isLunas($status, $orderId, $total) ? self::LUNAS : self::TIDAK_SESUAI,
            'pending' => self::MENUNGGU,
            'expire' => self::KEDALUWARSA,
            'cancel', 'deny', 'failure' => self::BATAL,
            default => self::TIDAK_SESUAI,
        };
    }

    /**
     * Jenis kegagalan terakhir: GALAT_KUNCI_DITOLAK (401), GALAT_TIDAK_DITEMUKAN (404),
     * atau GALAT_TIDAK_MERESPONS.
     */
    public function getGalat(): ?string
    {
        return $this->galat;
    }

    /**
     * gross_amount dibalas Midtrans sebagai teks, mis. "19000.00". Sama hanya jika bagian bulatnya
     * persis sama dengan total dan pecahannya nol. "19000.50", "1.9e4", "019000.00" ditolak.
     */
    public static function nominalSama(mixed $grossAmount, int $total): bool
    {
        if (is_int($grossAmount)) {
            return $grossAmount === $total;
        }

        if (! is_string($grossAmount) || preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $grossAmount, $bagian) !== 1) {
            return false;
        }

        return $bagian[1] === (string) $total && (int) ($bagian[2] ?? 0) === 0;
    }

    private function serverKey(): string
    {
        return trim((string) config('services.midtrans.server_key'));
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(self::ALAMAT_SANDBOX)
            ->withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(10);
    }

    /**
     * Mengirim permintaan. Null jika tidak ada respons atau key ditolak (401).
     *
     * @param  callable(PendingRequest): Response  $permintaan
     */
    private function kirim(string $aksi, string $orderId, callable $permintaan): ?Response
    {
        $this->galat = null;

        try {
            $respons = $permintaan($this->http());
        } catch (ConnectionException) {
            return $this->gagal($aksi, $orderId, null, self::GALAT_TIDAK_MERESPONS);
        }

        // Midtrans bisa membalas 401 di kode HTTP atau di isi status_code
        if ($respons->status() === 401 || $respons->json('status_code') === '401') {
            return $this->gagal($aksi, $orderId, $respons, self::GALAT_KUNCI_DITOLAK);
        }

        if ($respons->serverError() || $respons->json() === null) {
            return $this->gagal($aksi, $orderId, $respons, self::GALAT_TIDAK_MERESPONS);
        }

        return $respons;
    }

    /**
     * Mencatat kegagalan tanpa isi respons dan tanpa header (Server Key tidak ikut).
     */
    private function gagal(string $aksi, string $orderId, ?Response $respons, string $galat): null
    {
        $this->galat = $galat;

        Log::warning('Midtrans gagal', [
            'aksi' => $aksi,
            'order_id' => $orderId,
            'http' => $respons?->status(),
            'status_code' => $respons?->json('status_code'),
        ]);

        return null;
    }
}
