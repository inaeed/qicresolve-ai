# QICResolve

**AI-Based Decision Support System untuk Analisis Pelanggaran SLA dalam Penanganan Quality Issue dan Internal Customer Complaint pada Proses Manufaktur**

QICResolve adalah aplikasi web yang dikembangkan sebagai Proyek Inovasi Agile Politeknik Negeri Batam. Aplikasi ini mendigitalisasi pelaporan, penanganan, dan pemantauan *quality issue* serta keluhan internal di lingkungan manufaktur.

## Alur Penanganan

| Peran | Tanggung jawab |
| --- | --- |
| **Main Assy** | Melaporkan temuan dan mengunggah bukti berupa foto barang *reject* serta label material. |
| **Quality** | Memverifikasi laporan dan menugaskan issue yang valid kepada Auto Line. |
| **Auto Line** | Melakukan investigasi, menyusun respons 3C (*Concern, Cause, Countermeasure*), dan mencatat tindakan korektif beserta buktinya. |
| **Quality** | Meninjau respons 3C, memverifikasi tindakan korektif, dan menutup issue setelah persyaratan terpenuhi. |

## Fitur Utama

- **Workspace berbasis peran** untuk Main Assy, Auto Line, dan Quality.
- **Pelaporan dan pelacakan issue** dengan unggahan bukti, riwayat status, dan notifikasi.
- **Respons 3C dan tindakan korektif** dengan riwayat revisi dan keputusan Quality.
- **Pemantauan SLA simulasi** berdasarkan waktu proses, kalender kerja, shift, dan waktu istirahat.
- **AI Assistant** untuk membantu analisis temuan dan penyusunan atau peninjauan respons 3C. Tim Quality memegang keputusan akhir.
- **Dashboard dan laporan** untuk memantau status issue dan hasil penanganan.

## Teknologi

Laravel 13 · Livewire 4 · Blade · Tailwind CSS · Vite · SQLite

## Menjalankan Secara Lokal

Siapkan Git, PHP 8.3, Composer 2, dan Node.js 22 beserta npm. Aktifkan ekstensi `pdo_sqlite` untuk menggunakan konfigurasi database bawaan.

```bash
git clone https://github.com/inaeed/qicresolve-ai.git
cd qicresolve-ai
composer setup
composer dev
```

`composer setup` memasang dependensi, menyiapkan konfigurasi aplikasi, menjalankan migrasi, dan membangun aset frontend. Buka alamat lokal yang ditampilkan di terminal setelah `composer dev` berjalan. Workspace aplikasi memerlukan akun dengan peran yang sesuai.

Untuk menjalankan pemeriksaan kode dan pengujian:

```bash
composer test
```

## Backlog dan Pengembangan

Rencana sprint, pekerjaan teknis, dan kriteria penerimaan dicatat di [GitHub Issues QICResolve](https://github.com/inaeed/qicresolve-ai/issues).

## Tim Proyek

**PBLIF3-MD03 · Politeknik Negeri Batam**

- Della Desriani
- Aulia Ramadhani
