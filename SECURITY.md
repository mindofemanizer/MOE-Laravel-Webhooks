# Security Policy

## Supported Versions

| Version | Supported |
| ------- | --------- |
| 1.x     | ✅        |

## Reporting a Vulnerability

Jika Anda menemukan celah keamanan pada paket ini, **jangan** membuka issue publik.

Kirim laporan ke **security@mindofemanizer.dev** dengan informasi berikut:

- Versi paket yang terdampak
- Deskripsi celah & dampaknya
- Langkah reproduksi (PoC bila ada)
- Saran perbaikan bila ada

Kami akan mengonfirmasi penerimaan dalam 3 hari kerja dan memberi pembaruan berkala
selama proses perbaikan. Mohon beri waktu sebelum memublikasikan detail secara terbuka.

## Cakupan

Paket ini mengirim webhook keluar dan (opsional) memverifikasi webhook masuk:

- **Signing HMAC-SHA256**: setiap payload ditandatangani dengan secret per-endpoint
  dan diberi timestamp. Penerima wajib memverifikasi tanda tangan **dan** toleransi
  waktu untuk mencegah serangan replay.
- **Secret endpoint** disimpan apa adanya agar dapat dipakai menandatangani; lindungi
  akses tabel `webhook_endpoints`. Jangan log nilai secret.
- **Body respons** yang disimpan dipotong (`max_response_bytes`) untuk mencegah
  penyimpanan berlebihan; hindari menaruh data sensitif pada payload webhook.
- **SSRF**: URL endpoint ditentukan oleh aplikasi/operator, bukan input publik.
  Validasi URL subscriber sebelum menyimpannya bila berasal dari pengguna.
