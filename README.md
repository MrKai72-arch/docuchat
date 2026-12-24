# DocuChat

DocuChat ialah aplikasi Laravel untuk bertanya soalan kepada dokumen PDF. Ia menggunakan *retrieval-augmented generation* (RAG): teks PDF dipecahkan, ditukar kepada embedding, dan petikan yang paling berkaitan dihantar kepada model Gemini untuk menjawab. Setiap jawapan disertakan rujukan muka surat.

> Tangkap skrin: halaman utama
>
> `![Halaman utama](docs/screenshots/halaman-utama.png)`

## Ciri

- Daftar dan log masuk (Laravel Breeze, Blade)
- Muat naik PDF (maksimum 20MB), diproses di latar belakang oleh queue job
- Status dokumen berwarna: Menunggu, Sedang diproses, Sedia, Gagal (dengan mesej sebab)
- PDF tanpa teks (imbasan) ditanda *Gagal* dengan mesej yang jelas
- Carian semantik dengan pgvector (embedding `gemini-embedding-2`, 768 dimensi)
- Sembang dengan `gemini-3.8-flash`, dengan jawapan berasaskan dokumen dan rujukan `[m.s. X]`
- Sejarah sembang bagi setiap dokumen, dan padam dokumen beserta sembangnya
- Pengguna hanya boleh mengakses dokumen sendiri (403 untuk pengguna lain)
- Had kadar: 10 soalan/minit dan 5 muat naik/minit bagi setiap pengguna
- Paparan mesra telefon

> Tangkap skrin: senarai dokumen dan sembang
>
> `![Senarai dokumen](docs/screenshots/senarai-dokumen.png)`
> `![Sembang](docs/screenshots/sembang.png)`

## Seni bina

```mermaid
flowchart LR
    U[Pengguna] -->|Muat naik PDF| DC[DocumentController]
    DC -->|Simpan fail| S[(storage/app)]
    DC -->|dispatch| Q[(Jadual jobs)]
    Q --> W[Queue worker<br/>ProcessDocument]
    W -->|Ekstrak teks per muka surat<br/>smalot/pdfparser| S
    W -->|Chunk 1000 aksara, overlap 200| DB[(PostgreSQL + pgvector)]
    W -->|batchEmbedContents| G[Gemini API]
    G -->|Vektor 768 dimensi| W
    W -->|Simpan embedding, status ready/failed| DB

    U -->|Tanya soalan| CC[ChatController]
    CC -->|Embedding soalan| G
    CC -->|5 chunk terdekat<br/>embedding <=> vektor| DB
    CC -->|Petikan + sejarah + soalan<br/>generateContent| G
    G -->|Jawapan dengan m.s. X| CC
    CC -->|Simpan mesej + muka surat sumber| DB
```

Kod utama:

| Fail | Peranan |
| --- | --- |
| `app/Http/Controllers/DocumentController.php` | Senarai, muat naik dan padam dokumen |
| `app/Jobs/ProcessDocument.php` | Ekstrak teks, chunk, embedding, tetapkan status |
| `app/Http/Controllers/ChatController.php` | Carian vektor, panggil Gemini, simpan jawapan dan sumber |
| `app/Services/GeminiService.php` | Klien HTTP untuk embedding dan jawapan Gemini |

## Keperluan

- PHP 8.3+ dengan sambungan `pdo_pgsql`
- Composer
- Node.js dan npm (untuk membina CSS/JS)
- PostgreSQL dengan sambungan `vector` (contohnya Neon)
- Kunci API Google Gemini

## Cara pasang

```bash
git clone <url-repo> docuchat
cd docuchat
composer install
npm install
npm run build
cp .env.example .env
php artisan key:generate
```

Isi pemboleh ubah berikut dalam `.env`:

| Pemboleh ubah | Keterangan |
| --- | --- |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | Rentetan sambungan pangkalan data utama |
| `DB_TEST_URL` | Rentetan sambungan pangkalan data ujian (mesti bernama `docuchat_test`) |
| `GEMINI_API_KEY` | Kunci API Gemini |

Aktifkan pgvector pada pangkalan data (sekali sahaja), contohnya melalui SQL editor Neon:

```sql
CREATE EXTENSION IF NOT EXISTS vector;
```

Kemudian jalankan migration dan pelayan:

```bash
php artisan migrate
php artisan serve
```

## Menjalankan queue worker

Dokumen diproses oleh queue job (`QUEUE_CONNECTION=database`). Tanpa worker, dokumen kekal berstatus *Menunggu*. Jalankan dalam terminal berasingan:

```bash
php artisan queue:work --timeout=600 --tries=3
```

PDF besar memerlukan banyak panggilan embedding. Pastikan `--timeout` cukup panjang dan nilai `DB_QUEUE_RETRY_AFTER` (lalai 90 saat) lebih besar daripada `--timeout`. Jika tidak, job yang masih berjalan boleh diambil semula oleh worker lain.

Untuk pembangunan, `composer dev` menjalankan pelayan, queue dan Vite serentak.

## Cara uji

Ujian berjalan pada pangkalan data berasingan, **bukan** pangkalan data utama:

- `phpunit.xml` menetapkan `DB_CONNECTION=pgsql_testing`.
- Sambungan `pgsql_testing` (`config/database.php`) hanya membaca `DB_TEST_URL`, tanpa fallback ke `DB_URL`.
- `tests/TestCase.php` menghentikan ujian jika nama pangkalan data bukan `docuchat_test`.
- Semua panggilan Gemini dipalsukan dengan `Http::fake()`, dan `Http::preventStrayRequests()` menghalang panggilan sebenar.

Sediakan sekali: cipta pangkalan data `docuchat_test`, aktifkan `vector` padanya, dan isi `DB_TEST_URL`. Kemudian:

```bash
php artisan config:clear
php artisan test
```

Ujian meliputi: tetamu dihalang, muat naik PDF, penolakan fail bukan PDF, akses pengguna lain (403) untuk sembang dan padam, jawapan disimpan dengan muka surat yang betul, ralat dan jawapan kosong daripada Gemini, PDF imbasan menjadi *Gagal*, dan had kadar.

## Had sistem

- **Tiada OCR.** PDF imbasan atau gambar tanpa lapisan teks akan *Gagal*.
- Saiz fail maksimum 20MB. Jadual, rajah dan susun atur kompleks diekstrak sebagai teks biasa sahaja.
- Hanya 5 petikan paling berkaitan digunakan bagi setiap soalan. Soalan yang memerlukan ringkasan keseluruhan dokumen mungkin tidak lengkap.
- Sejarah sembang yang dihantar kepada model terhad kepada 6 mesej terakhir. Setiap dokumen mempunyai satu perbualan bagi setiap pengguna.
- Jawapan bergantung pada Gemini API: tertakluk kepada kuota, kependaman dan ketersediaan. Permintaan sembang adalah segerak (sehingga beberapa puluh saat).
- Jawapan dijana oleh AI dan mungkin tidak tepat. Sentiasa semak muka surat rujukan.
- Model dan dimensi embedding ditetapkan dalam `config/services.php`. Menukar model embedding memerlukan dokumen diproses semula.
- Fail disimpan pada cakera tempatan (`storage/app/private`).

## Lesen

MIT
