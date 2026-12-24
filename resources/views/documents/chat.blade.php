<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('documents.index') }}" class="text-gray-500 hover:text-gray-700 shrink-0" aria-label="Kembali ke senarai dokumen">&larr;</a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight truncate">{{ $document->title }}</h2>
        </div>
    </x-slot>

    <div class="py-6 sm:py-12">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @forelse ($messages as $message)
                <div class="p-4 rounded-lg shadow {{ $message->role === 'user' ? 'bg-indigo-100 ml-6 sm:ml-12' : 'bg-white mr-6 sm:mr-12' }}">
                    <p class="whitespace-pre-line break-words">{{ $message->content }}</p>
                    @if ($message->sources)
                        <p class="mt-2 text-sm text-gray-500">Sumber: muka surat {{ implode(', ', $message->sources) }}</p>
                    @endif
                </div>
            @empty
                <p class="text-gray-500">Tanya apa-apa tentang dokumen ini.</p>
            @endforelse

            <form method="POST" action="{{ route('documents.ask', $document) }}" class="bg-white p-4 shadow rounded-lg"
                  onsubmit="const b = this.querySelector('button'); b.disabled = true; b.textContent = 'Sedang berfikir...'">
                @csrf
                <textarea name="question" rows="2" required maxlength="1000" autofocus
                          class="w-full border-gray-300 rounded-md" placeholder="Taip soalan...">{{ old('question') }}</textarea>
                <x-input-error :messages="$errors->get('question')" class="mt-2" />
                <x-primary-button class="mt-2 w-full sm:w-auto justify-center">Tanya</x-primary-button>
            </form>
        </div>
    </div>
</x-app-layout>
