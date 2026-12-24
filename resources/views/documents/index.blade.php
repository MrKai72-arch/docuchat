<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dokumen Saya</h2>
    </x-slot>

    <div class="py-6 sm:py-12">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="p-4 bg-green-100 text-green-800 rounded-lg">{{ session('status') }}</div>
            @endif

            <div class="bg-white p-4 sm:p-6 shadow rounded-lg">
                <h3 class="font-semibold mb-1">Muat naik PDF</h3>
                <p class="text-sm text-gray-500 mb-4">PDF berteks sahaja, maksimum 20MB. PDF imbasan (gambar) belum disokong.</p>
                <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data"
                      class="flex flex-col sm:flex-row sm:items-center gap-3">
                    @csrf
                    <input type="file" name="pdf" accept="application/pdf" required
                           class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-sm file:font-medium file:text-indigo-700 hover:file:bg-indigo-100">
                    <x-primary-button class="justify-center shrink-0">Muat naik</x-primary-button>
                </form>
                <x-input-error :messages="$errors->get('pdf')" class="mt-2" />
            </div>

            <div class="bg-white p-4 sm:p-6 shadow rounded-lg">
                <h3 class="font-semibold mb-2">Senarai dokumen</h3>
                <ul class="divide-y">
                    @forelse ($documents as $document)
                        <li class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 py-3">
                            <div class="min-w-0">
                                @if ($document->status === 'ready')
                                    <a href="{{ route('documents.chat', $document) }}" class="font-medium text-indigo-600 hover:underline break-words">{{ $document->title }}</a>
                                @else
                                    <span class="font-medium text-gray-800 break-words">{{ $document->title }}</span>
                                @endif
                                <p class="text-xs text-gray-500">
                                    {{ $document->created_at->diffForHumans() }}
                                    @if ($document->page_count)
                                        · {{ $document->page_count }} muka surat
                                    @endif
                                </p>
                                @if ($document->error)
                                    <p class="text-sm text-red-600 mt-1">{{ $document->error }}</p>
                                @endif
                            </div>

                            <div class="flex items-center gap-4 shrink-0">
                                <x-status-badge :status="$document->status" />
                                @if ($document->status === 'ready')
                                    <a href="{{ route('documents.chat', $document) }}" class="text-sm text-indigo-600 hover:underline">Sembang</a>
                                @endif
                                <form method="POST" action="{{ route('documents.destroy', $document) }}"
                                      onsubmit="return confirm('Padam dokumen ini dan semua sembangnya?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-sm text-red-600 hover:underline">Padam</button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="py-3 text-gray-500">Belum ada dokumen. Muat naik PDF pertama anda di atas.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    @if ($documents->whereIn('status', ['pending', 'processing'])->isNotEmpty())
        {{-- Muat semula sehingga semua dokumen selesai diproses --}}
        <script>setTimeout(() => location.reload(), 5000);</script>
    @endif
</x-app-layout>
