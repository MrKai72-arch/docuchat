<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Document;
use App\Services\GeminiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function show(Request $request, Document $document)
    {
        $messages = $this->conversation($request, $document)->messages()->orderBy('id')->get();

        return view('documents.chat', compact('document', 'messages'));
    }

    public function store(Request $request, Document $document, GeminiService $gemini)
    {
        $conversation = $this->conversation($request, $document);
        $question = $request->validate(['question' => ['required', 'string', 'max:1000']])['question'];

        set_time_limit(180);

        try {
            $chunks = $document->chunks()
                ->whereNotNull('embedding')
                ->orderByRaw('embedding <=> ?::vector', [json_encode($gemini->embedQuery($question))])
                ->limit(5)
                ->get();

            $context = $chunks
                ->map(fn ($c) => "[m.s. {$c->page_number}]\n{$c->content}")
                ->implode("\n\n");

            $history = $conversation->messages()->latest('id')->limit(6)->get()
                ->reverse()->values()
                ->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])
                ->all();

            $answer = $gemini->answer($question, $context, $history);
        } catch (\Throwable $e) {
            report($e);

            $busy = $e instanceof ConnectionException
                || ($e instanceof RequestException && in_array($e->response->status(), [429, 503]));

            return back()->withInput()->withErrors([
                'question' => $busy
                    ? 'Gemini sedang sibuk atau lambat bertindak balas. Cuba lagi dalam beberapa minit.'
                    : 'Gagal mendapatkan jawapan. Cuba lagi sebentar.',
            ]);
        }

        // Simpan hanya muka surat yang benar-benar disebut dalam jawapan
        preg_match_all('/m\.s\.\s*(\d+)/', $answer, $matches);
        $sources = $chunks->pluck('page_number')->unique()
            ->intersect(array_map('intval', $matches[1]))
            ->sort()->values()->all();

        $conversation->messages()->create(['role' => 'user', 'content' => $question]);
        $conversation->messages()->create([
            'role' => 'assistant',
            'content' => $answer,
            'sources' => $sources,
        ]);

        return redirect()->route('documents.chat', $document);
    }

    private function conversation(Request $request, Document $document): Conversation
    {
        abort_unless($document->user_id === $request->user()->id, 403);
        abort_unless($document->status === 'ready', 404);

        return Conversation::firstOrCreate([
            'user_id' => $request->user()->id,
            'document_id' => $document->id,
        ]);
    }
}