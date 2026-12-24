<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dokumen Saya</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="p-4 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
            @endif

            <div class="bg-white p-6 shadow sm:rounded-lg">
                <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="file" name="pdf" accept="application/pdf" required>
                    <x-input-error :messages="$errors->get('pdf')" class="mt-2" />
                    <x-primary-button class="mt-4">Muat naik</x-primary-button>
                </form>
            </div>

            <div class="bg-white p-6 shadow sm:rounded-lg">
                <h3 class="font-semibold mb-4">Senarai dokumen</h3>
                @forelse ($documents as $document)
                    <div class="flex justify-between py-2 border-b">
                        <div>
                            @if ($document->status === 'ready')
                                <a href="{{ route('documents.chat', $document) }}" class="text-indigo-600 hover:underline">{{ $document->title }}</a>
                            @else
                                <span>{{ $document->title }}</span>
                            @endif
                            @if ($document->error)
                                <p class="text-sm text-red-600">{{ $document->error }}</p>
                            @endif
                        </div>

                        <div class="flex items-center gap-4">
                            <span class="text-sm text-gray-500">{{ $document->status }}</span>
                            <form method="POST" action="{{ route('documents.destroy', $document) }}"
                                  onsubmit="return confirm('Padam dokumen ini dan semua sembangnya?')">
                                @csrf
                                @method('DELETE')
                                <button class="text-sm text-red-600 hover:underline">Padam</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="text-gray-500">Belum ada dokumen.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>