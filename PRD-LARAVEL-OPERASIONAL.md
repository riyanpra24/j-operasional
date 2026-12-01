# Product Requirements Document (PRD)

## Sistem Operasional — Migrasi ke Laravel

**Status:** Draft berdasarkan audit aplikasi saat ini  
**Sumber acuan:** modul, rute, model, migrasi basis data, dan alur yang sudah berjalan pada aplikasi Operasional.  
**Tujuan dokumen:** menjadi acuan bisnis dan teknis untuk membangun aplikasi baru berbasis Laravel tanpa menghilangkan proses operasional yang telah digunakan.

> Catatan penting: fitur yang saat ini hanya berupa halaman informasi/placeholder tetap dicatat sebagai **discovery**. Fitur tersebut tidak boleh langsung dibangun dengan asumsi proses bisnis yang belum disetujui pengguna.

---

## 1. Ringkasan produk

Sistem Operasional adalah aplikasi internal untuk mengelola dokumen, kegiatan administrasi umum, SDM, akuntansi, aset, kendaraan, persediaan, serta kerja sama/PKS. Aplikasi baru harus menjadi satu sistem terpadu dengan akses berbasis peran, riwayat perubahan yang dapat diaudit, dan proses lintas unit yang jelas.

### Sasaran bisnis

1. Mencatat seluruh pergerakan dokumen masuk dan keluar secara dapat ditelusuri.
2. Mengelola agenda, disposisi, dan penyelesaian dokumen tanpa kehilangan riwayat.
3. Menyatukan data operasional yang saat ini tersebar per modul dalam basis data yang konsisten.
4. Mengurangi pekerjaan manual melalui impor Excel, ekspor laporan, dokumen PDF, dan notifikasi.
5. Memisahkan hak akses setiap unit namun tetap memungkinkan data lintas-unit yang memang diperlukan.
6. Menjadi basis yang siap dikembangkan dengan Laravel, API, dan panel administrasi modern.

### Indikator keberhasilan

- Setiap dokumen dapat diketahui status, penanggung jawab, dan riwayat perpindahannya.
- Semua transaksi stok memiliki bukti dan tidak menyebabkan stok negatif.
- Data anggaran dan laporan keuangan dapat ditelusuri kembali ke sumber impor atau pengaturan manualnya.
- Administrator dapat mengelola pengguna, sesi, data terhapus, serta audit tanpa mengubah basis data langsung.
- Pengguna dapat mencari, memfilter, mengekspor, dan membuka data besar tanpa memuat ulang seluruh halaman.

---

## 2. Peran pengguna dan hak akses

| Peran | Fungsi utama | Batas minimum pada aplikasi baru |
| --- | --- | --- |
| Administrator | Mengatur aplikasi secara menyeluruh | Akses penuh, akun, peran, sesi, pemulihan data, konfigurasi, audit, dan dashboard global. |
| Security | Menerima dan mendistribusikan dokumen | Mengelola dokumen masuk, melihat dokumen keluar, melakukan serah-terima shift, dan menyelesaikan distribusi. |
| Agendaris | Mengelola agenda dan tindak lanjut surat | Register agenda, disposisi, progres, lembar pengendalian, ATK, souvenir, dan inventaris. |
| Bagian Umum 1 | Administrasi umum dan kerja sama | Aset, PKS, SPK, arsip dokumen, serta modul pengadaan setelah prosesnya disetujui. |
| Bagian Umum 2 | Administrasi umum dan kendaraan | Arsip dokumen, PKS yang sama dengan Umum 1, serta monitoring kendaraan. |
| Akuntansi | Anggaran dan laporan keuangan | RKA, monitoring anggaran, bukti bayar, simulasi, laba/rugi, rekap, dan ekspor. |
| SDM & Teller | SDM, kehadiran, dan tindak lanjut dokumen | Disposisi dokumen, SDM Jatim, kehadiran, lembur, magang, serta SPPD. |
| Manager Operasional (target) | Pembacaan rekap manajerial | Akses lihat saja terhadap rekap PKS dan dashboard lintas-unit. Peran ini perlu dikonfirmasi karena pada sistem saat ini masih menggunakan akses administrator. |

### Aturan akses wajib

1. Semua otorisasi harus menggunakan **Policy/Gate Laravel**, bukan hanya menyembunyikan menu.
2. Hak akses harus berbasis kemampuan: `view`, `create`, `update`, `delete`, `restore`, `export`, `approve`, dan `manage-settings`.
3. Data bersama—dokumen dan PKS—dapat dibaca sesuai kewenangan, tetapi tindakan ubah/hapus harus dicatat pada audit log.
4. Bagian Umum 1 dan Bagian Umum 2 memiliki akses PKS yang sama; data PKS tidak lagi dipisahkan berdasarkan PIC.
5. Setiap perubahan peran, reset sesi, penghapusan permanen, impor, dan ekspor wajib dicatat.

---

## 3. Peta domain sistem

```mermaid
flowchart TB
  AUTH[Identitas, peran & audit] --> DOC[Dokumen & Security]
  DOC --> AGEN[Agendaris & Disposisi]
  AGEN --> SDM[SDM & Teller]
  DOC --> GEN[Bagian Umum]
  GEN --> PKS[PKS, SPK, aset & kendaraan]
  AGEN --> STOCK[ATK, souvenir & inventaris]
  AUTH --> FIN[Akuntansi]
  FIN --> REPORT[Laporan & ekspor]
  PKS --> REPORT
  STOCK --> REPORT
  SDM --> REPORT
```

### Domain dan kepemilikan data

| Domain | Pemilik bisnis | Data utama | Konsumen data |
| --- | --- | --- | --- |
| Identitas & Administrasi | Administrator | pengguna, peran, sesi, audit | seluruh modul |
| Dokumen & Security | Security / Agendaris | dokumen masuk, dokumen keluar, distribusi, serah-terima | Agendaris, Umum, SDM |
| Agendaris | Agendaris | register agenda, disposisi, progres, lembar pengendalian | Security, SDM, Umum |
| Persediaan | Agendaris | master ATK/souvenir/inventaris, mutasi, bukti | dashboard dan laporan |
| Bagian Umum | Umum 1 dan Umum 2 | aset, PKS, SPK, kendaraan | Manager Operasional, Akuntansi |
| SDM | SDM & Teller | pegawai, kehadiran, lembur, magang, SPPD | dashboard dan ekspor |
| Akuntansi | Akuntansi | RKA, anggaran, laba/rugi, bukti bayar, simulasi | dashboard dan ekspor |

---

## 4. Kebutuhan fungsional lintas modul

### FR-CORE-01 — Autentikasi dan sesi

- Pengguna dapat masuk, keluar, dan melihat sesi aktif miliknya.
- Administrator dapat melihat sesi pengguna serta mengakhiri atau mereset sesi bila diperlukan.
- Sistem menyimpan waktu masuk, aktivitas terakhir, alamat IP/perangkat bila kebijakan organisasi mengizinkan, dan waktu keluar.
- Akun nonaktif atau dihapus lunak tidak dapat membuat sesi baru.
- Sesi kadaluarsa dan mekanisme heartbeat harus disediakan tanpa menghapus data bisnis.

### FR-CORE-02 — Data master dan pencarian

- Semua daftar mendukung pencarian, filter, urutkan, pagination, dan pilihan jumlah baris.
- Perubahan filter, halaman, dan aksi tabel memuat ulang hanya area tabel, bukan seluruh halaman.
- Dropdown yang memiliki data banyak harus mendukung pencarian ketik, status kosong **“No Data”**, dan akses keyboard.
- Seluruh pencarian harus disaring pada server; tidak boleh bergantung pada seluruh data dimuat di browser.

### FR-CORE-03 — Berkas, ekspor, dan dokumen bukti

- Sistem menyimpan metadata berkas: nama asli, nama penyimpanan, tipe MIME, ukuran, checksum, pembuat, dan lokasi penyimpanan.
- Berkas dapat berupa unggahan internal atau tautan eksternal; keduanya harus dibedakan secara eksplisit.
- Setiap unduhan bukti, PDF lembar pengendalian, template Excel, dan hasil ekspor memiliki otorisasi.
- Gunakan storage Laravel yang dapat diganti dari local disk ke object storage tanpa mengubah proses bisnis.

### FR-CORE-04 — Audit dan pemulihan

- Semua perubahan penting menyimpan: aktor, aksi, waktu, jenis data, ID data, nilai sebelum, nilai sesudah, dan konteks permintaan.
- Data yang dapat dipulihkan memakai penghapusan lunak.
- Halaman Pemulihan Data hanya menampilkan data yang berhak dipulihkan oleh administrator.
- Penghapusan permanen memerlukan konfirmasi kedua dan audit khusus.

### FR-CORE-05 — Notifikasi

- Notifikasi Security: dokumen yang perlu distribusi, serah-terima, atau tertunda.
- Notifikasi Agendaris: data hasil sinkronisasi, progres tertunda, dan dokumen yang dikembalikan dari SDM/Teller.
- Notifikasi dalam aplikasi wajib tersedia; email/WhatsApp merupakan perluasan setelah kebutuhan komunikasi disetujui.

---

## 5. Modul Dokumen dan Security

### 5.1 Dokumen masuk

**Tujuan:** mencatat surat/fisik yang diterima Security sampai menjadi data agenda dan selesai ditindaklanjuti.

#### Kebutuhan

1. Security dapat membuat, melihat, mengubah, dan menghapus lunak dokumen masuk yang berada dalam kewenangannya.
2. Data minimal: pengirim, perihal, penerima, hari/tanggal, jenis dokumen, jumlah, satuan, ekspedisi, metode pengambilan, tanggal diterima Security, dan penanggung jawab Security.
3. Sistem mendukung serah-terima antar shift Security tanpa mengubah riwayat petugas sebelumnya.
4. Security dapat membuka kembali dokumen yang sudah ditutup apabila pengguna berwenang.
5. Setiap dokumen memiliki status operasional yang jelas, misalnya `baru`, `dalam_distribusi`, `menunggu_penyelesaian`, `selesai`, dan `dikembalikan`.
6. Dokumen yang siap diproses Agendaris dapat disinkronkan atau dihubungkan ke register agenda tanpa duplikasi tidak terkendali.

### 5.2 Dokumen keluar dan distribusi

**Tujuan:** mencatat surat keluar, penerima distribusi, dan pengiriman oleh Security.

#### Kebutuhan

1. Unit yang berwenang dapat membuat dokumen keluar beserta nomor, tanggal, perihal, tautan/berkas, dan statusnya.
2. Satu dokumen keluar dapat memiliki lebih dari satu tujuan distribusi.
3. Security hanya melihat data yang relevan dan menyelesaikan status distribusi/pengiriman sesuai kewenangan.
4. Serah-terima Security untuk dokumen keluar memakai riwayat terpisah dari dokumen masuk.
5. Data dapat dibuka ulang oleh peran yang berwenang, dengan alasan pembukaan kembali tersimpan di audit log.

### 5.3 Alur wajib dokumen

```mermaid
flowchart LR
  A[Security menerima] --> B[Dokumen masuk]
  B --> C[Register Agendaris]
  C --> D[Disposisi tahap 1-5]
  D --> E[SDM/Teller atau unit tujuan]
  E --> F{Keputusan}
  F -->|Selesai| G[Arsip selesai]
  F -->|Kembalikan ke Agendaris| H[Menunggu Penyelesaian]
  H --> C
```

### Kriteria penerimaan utama

- Riwayat serah-terima tidak boleh hilang ketika penanggung jawab berubah.
- Dokumen yang dikembalikan dari SDM/Teller muncul lagi pada Progres Dokumen Agendaris dengan status `Menunggu Penyelesaian`.
- Lembar pengendalian tidak berubah otomatis hanya karena dokumen dikembalikan; perubahan hanya dilakukan oleh proses yang sah.
- Pengguna tanpa izin tidak dapat mengakses detail dokumen melalui URL atau API.

---

## 6. Modul Agendaris

### 6.1 Register agenda dan disposisi

1. Agendaris dapat membuat register surat masuk manual atau dari dokumen hasil Security.
2. Data register: nomor agenda, tanggal agenda, tanggal surat, nomor surat, pengirim, penerima, pengambilan, jenis, perihal, tautan berkas, dan status progres.
3. Sistem menghasilkan nomor agenda secara konsisten; nomor dapat diketik manual oleh pengguna berwenang dan divalidasi agar tidak duplikat.
4. Disposisi mendukung maksimal lima tahap, tiap tahap memuat tujuan/penerima, status, waktu, dan catatan.
5. Progres dokumen minimal meliputi: `Menunggu Penyelesaian`, `Selesai`, dan status tindak lanjut yang digunakan SDM/Teller: `Menunggu`, `Diterima`, `Diproses`, `Diteruskan`, `Selesai`, `Kembalikan ke Agendaris`.
6. Setelah simpan sukses, formulir/modal harus menutup otomatis dan daftar terkait diperbarui tanpa memuat ulang seluruh halaman.
7. Agendaris dapat mengunduh lembar pengendalian PDF yang mengambil data final dari agenda.

### 6.2 Dashboard Agendaris

- Tampilkan jumlah/progres dokumen masuk, stok ATK, dan stok souvenir dalam grafik yang ringkas.
- Dashboard menghitung dari data transaksi nyata, bukan angka statis.
- Gunakan warna dan pola komponen yang konsisten dengan dashboard keuangan.

### 6.3 ATK Kantor

1. Kelola master ATK: nama barang, merek, satuan, stok, jumlah, kondisi, dan keterangan.
2. Pengambilan ATK menggunakan transaksi header–detail: satu pemohon dapat mengambil banyak barang.
3. Pengambilan mengurangi stok secara atomik; transaksi ditolak bila jumlah melebihi stok tersedia.
4. Bukti pengambilan dapat dibuat sebagai PDF dan dapat diunduh ulang.
5. Hapus transaksi harus mengembalikan stok melalui layanan transaksi, bukan perhitungan di antarmuka.

### 6.4 Souvenir dan inventaris

1. Master barang bersama dibedakan lewat tipe `souvenir` dan `inventaris`.
2. Souvenir mendukung pengambilan dan pengembalian; inventaris mendukung peminjaman dan pengembalian.
3. Tiap transaksi menyimpan pemohon/peminjam, tanggal, catatan, detail item, jumlah, bukti, serta pembuatnya.
4. Pengembalian hanya boleh merujuk transaksi/persediaan yang sah dan menambah stok dengan aman.
5. Setiap dropdown pemilihan item harus mendukung pencarian dan tidak boleh merusak lebar kartu/formulir.

---

## 7. Modul Bagian Umum

### 7.1 Data aset

1. Kelola data aset melalui daftar, tambah, lihat detail, ubah, hapus lunak, dan impor Excel.
2. Data aset minimal mencakup identitas aset, kategori, lokasi, kondisi, nilai/periode yang tersedia pada sumber data lama, dan metadata impor.
3. Impor menghasilkan ringkasan baris berhasil/gagal; baris gagal dapat diunduh untuk diperbaiki.
4. Riwayat impor menyimpan berkas sumber, pengguna, waktu, dan hasil validasi.

### 7.2 PKS Barang dan Jasa

**Aturan akses:** Bagian Umum 1 dan Bagian Umum 2 melihat serta mengelola data PKS yang sama.

1. Kelola mitra PKS.
2. Kelola kerja sama: kode/nomor PKS, nama kerja sama, unit pengelola, PIC internal, mitra, status, masa berlaku, nilai terakhir, dan keterangan.
3. Satu PKS dapat memiliki banyak dokumen dan banyak item kerja sama.
4. Sistem menampilkan status masa berlaku, jumlah hari menuju jatuh tempo, dan indikator berakhir.
5. Daftar PKS menyediakan pencarian, filter, pagination, detail, edit, dan hapus lunak.
6. Kolom tampilan wajib memperlihatkan unit pengelola dan PIC internal secara bertumpuk; nomor PKS dan nama PIC memakai warna tautan yang konsisten.
7. Manager Operasional menerima rekap lihat-saja yang mengambil data PKS yang sama, bukan salinan tabel lain.

### 7.3 Dokumen SPK

1. Kelola dokumen Surat Perintah Kerja: tahun register, nomor SPK, tanggal dokumen, perihal, link/berkas, dan status kelengkapan.
2. Sistem dapat menghasilkan nomor SPK sesuai template nomor yang disetujui organisasi; pengguna berwenang tetap dapat mengoreksi nomor manual.
3. Nomor harus unik dalam ruang lingkup tahun/register yang ditentukan aturan bisnis.
4. Daftar mendukung pencarian, filter tahun/status, ringkasan jumlah dokumen, dan tindakan lihat/edit/hapus.
5. Data “Register n” teknis tidak ditampilkan sebagai informasi utama kecuali memang menjadi kebutuhan bisnis.

### 7.4 Monitoring kendaraan

1. Kelola kendaraan, servis/perawatan, dokumen kendaraan, dan riwayat aktivitas/laporan.
2. Dokumen kendaraan dapat memiliki tanggal berlaku dan pengingat masa berakhir.
3. Servis/perawatan terhubung ke kendaraan dan dapat mencatat biaya, tanggal, vendor, kilometer, serta catatan.
4. Riwayat aktivitas tidak boleh dapat diubah tanpa jejak audit.

### 7.5 Pengadaan dan non-belanja modal

Pada aplikasi saat ini kedua menu masih berupa halaman tampilan. PRD fase awal hanya mensyaratkan menu dan hak akses. Sebelum dibangun sebagai transaksi, lakukan workshop proses untuk menyetujui:

- jenis permohonan dan tahap persetujuan;
- pihak pengusul, pemeriksa, dan penyetuju;
- dokumen wajib dan nomor dokumen;
- hubungan dengan aset, PKS, SPK, serta anggaran;
- SLA, notifikasi, dan laporan yang dibutuhkan.

---

## 8. Modul SDM & Teller

### 8.1 Disposisi dokumen

1. Menampilkan dokumen yang sedang menjadi tanggung jawab unit SDM & Teller.
2. Pengguna dapat memperbarui status, tanggal, dan catatan tindak lanjut.
3. Pilihan `Kembalikan ke Agendaris` mengirim dokumen kembali ke antrean Agendaris tanpa mengubah data lembar pengendalian.
4. Tombol lihat/edit/hapus yang muncul setelah filter atau pagination harus tetap berfungsi.

### 8.2 SDM Jatim

1. Kelola profil/data SDM Jatim.
2. Sediakan template, impor, ekspor, tambah, ubah, hapus, dan hapus semua dengan otorisasi khusus.
3. Validasi impor memastikan kolom wajib, format tanggal, dan duplikasi pegawai.

### 8.3 Kehadiran dan kalender

1. Impor data kehadiran dan simpan batch impor terpisah dari catatan harian.
2. Tampilkan dashboard kehadiran, data per karyawan/periode, serta anomali.
3. Kalender kerja menyimpan hari kerja, hari libur, dan pengecualian organisasi.
4. Mendukung rekap, koreksi anomali, ekspor Excel, dan hapus batch impor sesuai kewenangan.

### 8.4 Lembur, magang, dan SPPD

- **Lembur:** unggah/rekap, simpan batch dan baris detail, lihat serta hapus batch.
- **Magang:** CRUD, impor Excel, ekspor, dan penghapusan massal terkontrol.
- **SPPD:** CRUD data perjalanan dinas, termasuk identitas pegawai, tujuan, tanggal, dan keterangan sesuai data sumber.

---

## 9. Modul Akuntansi

### 9.1 RKA Kanwil

1. Unggah data RKA dari Excel dan validasi struktur file melalui template resmi.
2. Sediakan pengaturan/manual data RKA tanpa menghapus jejak sumber impor.
3. Tampilkan RKA per unit, periode, dan akun/uraian.
4. Penghapusan data RKA harus dapat dibatasi per batch/periode serta diaudit.

### 9.2 Monitoring anggaran

1. Tampilkan RKA, realisasi year-to-date, persentase realisasi, proporsi YTD, deviasi, sisa anggaran, dan penjelasan.
2. Filter unit kerja, bulan, tahun, deviasi, dan uraian.
3. Nilai awal menampilkan **semua deviasi**. Filter deviasi menyediakan semua, normal, dan minus sesuai definisi bisnis.
4. Baris kelompok dapat diekspansi/diciutkan bahkan setelah tabel diperbarui secara parsial.
5. Penjelasan lama ditampilkan abu-abu pada editor; ketika pengguna mengubahnya, teks baru ditampilkan hitam sebelum disimpan.
6. Penjelasan terkait kombinasi unit, periode, dan uraian yang benar; membuka editor dari filter Oktober tidak boleh memuat data November.
7. Penjelasan yang telah ada tetap muncul saat pengguna memilih filter deviasi apa pun, termasuk “Semua Deviasi”.
8. Mendukung ekspor monitoring anggaran.

### 9.3 Bukti bayar

1. CRUD bukti bayar, detail, status, dan berkas pendukung.
2. Berkas dapat diunduh oleh pengguna berwenang.
3. Aksi lihat/edit/hapus tetap aktif setelah filter/pagination tanpa memuat ulang seluruh halaman.

### 9.4 Laporan laba/rugi, BOPO, simulasi, dan ekspor

1. Impor sumber laba/rugi dari Excel/Oracle sesuai format sumber.
2. Simpan data impor, pemetaan akun/LOB, aturan formula, penyesuaian sumber, permintaan penyesuaian, dan rekonsiliasi/override.
3. Hitung realisasi laba/rugi memakai layanan perhitungan yang dapat diuji otomatis.
4. Tampilkan laporan laba/rugi, BOPO YTD, rekap laba/rugi, serta editor volume sesuai hak akses.
5. Simulasi hitung menyimpan berkas, menyediakan unduhan, dan dapat dihapus secara terkontrol.
6. Ekspor dokumen dibuat dari data yang sudah difilter dan mencatat pengguna serta parameter ekspor.

---

## 10. Model data target

### 10.1 Fondasi target Laravel

Gunakan tabel standar Laravel bila sesuai, kemudian perluas dengan tabel organisasi:

- `users`, `roles`, `permissions`, `model_has_roles`, `model_has_permissions`;
- `sessions`, `session_usage_logs`, `password_reset_tokens`, `personal_access_tokens` bila API digunakan;
- `audit_logs`, `files`, `notifications`, `imports`, `exports`.

### 10.2 Tabel bisnis yang perlu dimigrasikan

| Domain | Tabel sumber saat ini | Target dan catatan |
| --- | --- | --- |
| Dokumen | `dokumen_masuk`, `dokumen_keluar`, `distribusi_dokumen` | Pertahankan identitas dokumen; gunakan FK dan status terstandar. |
| Security | `security_handover_history`, `outgoing_security_handover_history` | Jadikan riwayat append-only. |
| Agendaris | `agendaris` | Pisahkan header agenda, tahap disposisi, dan riwayat status bila diperlukan agar tidak bergantung pada kolom `disposisi_1` sampai `disposisi_5`. |
| ATK | `agendaris_atk_kantor`, `agendaris_atk_pengambilan`, `agendaris_atk_pengambilan_item` | Pertahankan header–detail; tambah tabel mutasi stok sebagai sumber kebenaran. |
| Souvenir | `agendaris_souvenir_inventaris`, tabel pengambilan/pengembalian dan detailnya | Master bersama menurut tipe barang. |
| Inventaris | master bersama + tabel peminjaman/pengembalian dan detailnya | Tambah status pinjam per item bila diperlukan. |
| PKS | `pks_mitra`, `pks_kerjasama`, `pks_dokumen_kerjasama`, `pks_item_kerjasama` | Gunakan satu sumber PKS untuk Umum 1, Umum 2, dan Manager Operasional. |
| Bagian Umum | `data_aset`, `dokumen_spk`, `vehicles`, `vehicle_maintenance`, `vehicle_documents`, `vehicle_activity_logs` | Normalisasi file/dokumen ke tabel berkas terpadu jika memungkinkan. |
| SDM | seluruh tabel berawalan `sdm_` | Pisahkan batch impor dari data detail; jaga identitas pegawai. |
| Akuntansi | seluruh tabel berawalan `accounting_` | Pertahankan data sumber, konfigurasi perhitungan, penyesuaian, dan output laporan. |

### 10.3 Relasi kritis

```mermaid
erDiagram
  USERS ||--o{ AUDIT_LOGS : membuat
  DOKUMEN_MASUK ||--o{ SECURITY_HANDOVER_HISTORY : memiliki
  DOKUMEN_MASUK ||--o| AGENDAS : diregister
  AGENDAS ||--o{ DISPOSITIONS : memiliki
  DOKUMEN_KELUAR ||--o{ DISTRIBUSI_DOKUMEN : dikirim_ke
  DOKUMEN_KELUAR ||--o{ OUTGOING_HANDOVER_HISTORY : memiliki
  PKS_MITRA ||--o{ PKS_KERJASAMA : menjadi_mitra
  PKS_KERJASAMA ||--o{ PKS_DOCUMENTS : memiliki
  PKS_KERJASAMA ||--o{ PKS_ITEMS : memiliki
  STOCK_ITEMS ||--o{ STOCK_MUTATIONS : berubah
  STOCK_TRANSACTIONS ||--o{ STOCK_TRANSACTION_ITEMS : memiliki
  STOCK_ITEMS ||--o{ STOCK_TRANSACTION_ITEMS : direferensikan
```

### Aturan data wajib

1. Semua FK memakai tipe yang konsisten dan terindeks.
2. Nomor bisnis yang unik diberi unique index sesuai ruang lingkupnya, misalnya nomor agenda per tahun.
3. Nilai uang menggunakan decimal/angka bulat satuan rupiah; jangan memakai float.
4. Stok tidak disimpan hanya sebagai angka hasil edit manual—setiap perubahan harus menciptakan mutasi stok.
5. Tanggal, waktu, zona waktu, pembuat, pengubah, dan penghapus disimpan konsisten.
6. Semua tabel bisnis penting mendukung soft delete kecuali tabel audit dan riwayat yang bersifat append-only.

---

## 11. Arsitektur Laravel yang direkomendasikan

### Pendekatan

Gunakan **modular monolith Laravel**. Satu aplikasi dan satu basis data utama memudahkan transaksi lintas modul, tetapi kode dipisahkan menurut domain agar dapat dipelihara dan suatu saat diekstrak bila diperlukan.

```text
app/
  Domain/
    Identity/          User, Role, Permission, Session, Audit
    Documents/         Incoming, Outgoing, Distribution, Handover
    Agendaris/         Agenda, Disposition, Progress, Control Sheet
    Inventory/         ATK, Souvenir, Inventaris, Stock Mutation
    GeneralAffairs/    Asset, PKS, SPK, Vehicle
    HumanResources/    Employee, Attendance, Overtime, Internship, SPPD
    Accounting/        RKA, Budget Monitoring, Laba Rugi, Payment Proof
  Actions/             Use case satu aksi per kelas
  Policies/            Otorisasi per sumber daya
  Jobs/                Impor, ekspor, PDF, perhitungan berat
  Notifications/       Notifikasi dalam aplikasi dan kanal lanjutan
  Support/             Parser, formatter, nomor dokumen, storage
```

### Ketentuan implementasi

- Controller hanya menerima request, menjalankan Policy, memanggil Action, dan mengembalikan response.
- Proses bisnis seperti mutasi stok, nomor dokumen, impor, dan penyelesaian disposisi ditempatkan pada Action/Service yang dapat diuji.
- Gunakan database transaction untuk aksi yang mengubah header, detail, status, dan stok sekaligus.
- Gunakan Queue untuk impor/export Excel, PDF besar, notifikasi, dan perhitungan laporan yang berat.
- Gunakan Events untuk perubahan penting: dokumen didistribusikan, disposisi berubah, dokumen dikembalikan, stok menipis, dan PKS mendekati jatuh tempo.
- UI dapat menggunakan Blade + Livewire untuk proses kerja interaktif. Filament cocok untuk panel administrasi, master data, dan tabel internal; proses yang kompleks tetap dapat menggunakan halaman Livewire/Blade khusus.
- Sediakan REST API versi 1 hanya untuk integrasi yang sudah disetujui; jangan membuka seluruh model secara otomatis.

---

## 12. Kebutuhan nonfungsional

### Keamanan

- CSRF, validasi request, rate limit login, hashing kata sandi standar Laravel, dan kebijakan unggahan berkas wajib digunakan.
- Akses berkas harus melalui URL yang memeriksa otorisasi; tidak menggunakan folder publik untuk berkas rahasia.
- Audit log tidak dapat diubah dari antarmuka pengguna biasa.
- Endpoint tidak memakai auto-routing dan seluruh rute diberi middleware autentikasi/otorisasi.

### Kinerja dan pengalaman pengguna

- Tabel besar dipagination pada server dan memiliki indeks filter utama.
- Filter/pagination memperbarui bagian data terkait saja.
- Impor dan ekspor besar berjalan melalui queue dengan status proses yang dapat dipantau.
- Formulir mencegah klik simpan ganda dan menampilkan hasil simpan yang jelas.
- Tampilan responsif minimal untuk desktop dan tablet; akses keyboard wajib untuk formulir dan dropdown pencarian.

### Kualitas dan operasional

- Setiap Action penting memiliki unit/feature test.
- Tersedia backup database, pemantauan gagal queue, pencatatan error, dan prosedur restore.
- Data sensitif pada log disamarkan.
- Lingkungan `development`, `staging`, dan `production` dipisah.

---

## 13. Strategi migrasi data

### Tahap migrasi

1. **Inventarisasi:** daftar tabel sumber, jumlah data, kolom kosong, duplikasi, file, dan relasi yang putus.
2. **Pemetaan:** buat kamus data sumber-ke-target dan beri setiap sumber `legacy_id`/`legacy_table` selama masa transisi.
3. **Pembersihan:** normalisasi tanggal, angka uang, satuan, status, nama pengguna, dan nilai enum.
4. **Migrasi percobaan:** pindahkan salinan data ke staging, buat laporan jumlah sumber vs target, lalu validasi pemilik modul.
5. **Uji proses:** jalankan alur dokumen, stok, PKS, SDM, dan akuntansi memakai data hasil migrasi.
6. **Cutover:** kunci input lama, migrasikan delta terakhir, validasi jumlah, lalu aktifkan aplikasi Laravel.
7. **Masa stabilisasi:** sediakan akses baca untuk sistem lama sampai rekonsiliasi selesai.

### Validasi migrasi wajib

- Jumlah data aktif, terhapus lunak, dan berkas per modul cocok dengan sumber atau memiliki daftar pengecualian disetujui.
- Seluruh dokumen/agenda/PKS memiliki pemilik atau penanda data yang perlu ditinjau.
- Saldo stok hasil mutasi cocok dengan stok akhir yang disepakati.
- Nilai RKA dan rekap laba/rugi dibandingkan dengan laporan sumber pada periode yang sama.
- Password tidak dimigrasikan sebagai teks biasa; lakukan reset kata sandi bila format lama tidak aman.

---

## 14. Rencana rilis

| Fase | Cakupan | Hasil minimum |
| --- | --- | --- |
| 0. Discovery | Validasi proses placeholder, kamus data, matriks hak akses, desain UI | PRD final, ERD, wireframe, rencana migrasi disetujui. |
| 1. Fondasi | Login, peran, audit, file, tabel/filter global, notifikasi dasar | Pengguna dan akses aman. |
| 2. Dokumen & Agendaris | Security, dokumen masuk/keluar, agenda, disposisi, PDF pengendalian | Alur surat end-to-end berjalan. |
| 3. Operasional umum | ATK/souvenir/inventaris, PKS, SPK, aset, kendaraan | Transaksi stok dan administrasi umum berjalan. |
| 4. SDM | Dispo, SDM Jatim, kehadiran, lembur, magang, SPPD | Data SDM dan ekspor berjalan. |
| 5. Akuntansi | RKA, monitoring, bukti bayar, laba/rugi, simulasi, ekspor | Pelaporan keuangan berjalan dan tervalidasi. |
| 6. Cutover | Migrasi final, rekonsiliasi, pelatihan, monitoring | Produksi aktif dan data tervalidasi. |

---

## 15. Keputusan yang masih perlu disetujui

1. Apakah Manager Operasional menjadi peran pengguna mandiri atau tetap memakai akses Administrator lihat-saja?
2. Apakah Pengadaan Barang/Jasa dan Non-Belanja Modal akan dibangun sebagai workflow persetujuan penuh? Jika ya, siapa aktor dan tahapnya?
3. Apakah dokumen akan disimpan di server internal, object storage, atau hanya menggunakan tautan eksternal?
4. Apa format resmi nomor agenda, SPK, dan dokumen lain per tahun/unit?
5. Apakah notifikasi eksternal diperlukan; bila ya, kanal dan kebijakan persetujuannya apa?
6. Apakah data kehadiran/laba-rugi akan tetap diimpor Excel atau perlu integrasi API/Oracle langsung?
7. Berapa lama data audit, berkas, dan data terhapus harus disimpan sesuai kebijakan organisasi?

---

## 16. Definisi selesai untuk implementasi Laravel

Implementasi dapat dinyatakan siap produksi apabila:

- seluruh fitur fase yang disepakati lulus kriteria penerimaan;
- hak akses telah diuji untuk setiap peran;
- migrasi data dan rekonsiliasi disetujui pemilik modul;
- impor, ekspor, PDF, dan berkas dapat diuji dari awal hingga akhir;
- audit log, backup, pemulihan data, serta monitoring error tersedia;
- uji keamanan dasar, uji beban tabel/laporan, dan uji pengguna telah selesai;
- panduan pengguna serta panduan operasi/admin telah diserahkan.
