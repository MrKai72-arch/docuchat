<!DOCTYPE html>
<html lang="ms">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>DocuChat — Tanya soalan kepada PDF anda</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gray-50 text-gray-900">
        <header class="max-w-5xl mx-auto px-4 sm:px-6 py-5 flex items-center justify-between">
            <a href="/" class="flex items-center gap-2 font-bold text-lg">
                <x-application-logo class="h-8 w-8 fill-current text-indigo-600" />
                DocuChat
            </a>
            <nav class="flex items-center gap-2 text-sm">
                @auth
                    <a href="{{ route('documents.index') }}" class="rounded-md bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-500">Dokumen saya</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-md px-3 py-2 font-medium text-gray-700 hover:bg-gray-100">Log masuk</a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="rounded-md bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-500">Daftar</a>
                    @endif
                @endauth
            </nav>
        </header>

        <main>
            <section class="max-w-5xl mx-auto px-4 sm:px-6 pt-10 pb-16 sm:pt-20 text-center">
                <h1 class="text-3xl sm:text-5xl font-bold tracking-tight">Tanya soalan kepada PDF anda</h1>
                <p class="mt-4 text-base sm:text-lg text-gray-600 max-w-2xl mx-auto">
                    Muat naik laporan, manual atau nota kuliah. DocuChat mencari petikan yang berkaitan dan menjawab
                    berdasarkan dokumen itu sahaja, lengkap dengan rujukan muka surat.
                </p>
                <div class="mt-8 flex flex-col sm:flex-row gap-3 justify-center">
                    @auth
                        <a href="{{ route('documents.index') }}" class="rounded-md bg-indigo-600 px-6 py-3 font-medium text-white hover:bg-indigo-500">Buka dokumen saya</a>
                    @else
                        <a href="{{ route('register') }}" class="rounded-md bg-indigo-600 px-6 py-3 font-medium text-white hover:bg-indigo-500">Mula sekarang</a>
                        <a href="{{ route('login') }}" class="rounded-md bg-white px-6 py-3 font-medium text-gray-800 ring-1 ring-gray-300 hover:bg-gray-100">Saya sudah ada akaun</a>
                    @endauth
                </div>

                <div class="mt-12 mx-auto max-w-xl rounded-xl bg-white p-4 sm:p-6 shadow text-left space-y-3">
                    <div class="ml-8 rounded-lg bg-indigo-100 p-3 text-sm">Berapakah hasil syarikat tahun lalu?</div>
                    <div class="mr-8 rounded-lg bg-gray-100 p-3 text-sm">
                        Hasil tahunan ialah RM5.2 juta [m.s. 4].
                        <span class="block mt-1 text-xs text-gray-500">Sumber: muka surat 4</span>
                    </div>
                </div>
            </section>

            <section class="bg-white border-t">
                <div class="max-w-5xl mx-auto px-4 sm:px-6 py-14 grid gap-8 sm:grid-cols-3">
                    <div>
                        <div class="text-indigo-600 font-bold">1. Muat naik</div>
                        <p class="mt-2 text-sm text-gray-600">Pilih fail PDF berteks sehingga 20MB. Teks diekstrak dan dipecahkan mengikut muka surat.</p>
                    </div>
                    <div>
                        <div class="text-indigo-600 font-bold">2. Tanya</div>
                        <p class="mt-2 text-sm text-gray-600">Taip soalan dalam bahasa pilihan anda. Carian semantik memilih petikan yang paling berkaitan.</p>
                    </div>
                    <div>
                        <div class="text-indigo-600 font-bold">3. Semak sumber</div>
                        <p class="mt-2 text-sm text-gray-600">Setiap jawapan menyebut muka surat rujukan supaya anda boleh mengesahkannya sendiri.</p>
                    </div>
                </div>
            </section>
        </main>

        <footer class="max-w-5xl mx-auto px-4 sm:px-6 py-8 text-center text-xs text-gray-500">
            DocuChat · Jawapan dijana oleh AI dan mungkin tidak tepat. Sentiasa semak muka surat rujukan.
        </footer>
    </body>
</html>
