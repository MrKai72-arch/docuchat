<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Document $document;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Sleep::fake();

        $this->owner = User::factory()->create();
        $this->document = $this->owner->documents()->create([
            'title' => 'laporan.pdf',
            'file_path' => 'documents/laporan.pdf',
            'status' => 'ready',
            'page_count' => 3,
        ]);

        foreach ([2 => 'Hasil tahunan RM5 juta.', 3 => 'Pekerja seramai 40 orang.'] as $page => $content) {
            $this->document->chunks()->create([
                'content' => $content,
                'page_number' => $page,
                'embedding' => $this->vector(),
            ]);
        }
    }

    public function test_owner_can_view_chat(): void
    {
        $this->actingAs($this->owner)
            ->get("/documents/{$this->document->id}/chat")
            ->assertOk()
            ->assertSee('laporan.pdf');
    }

    public function test_other_user_gets_403_for_chat(): void
    {
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get("/documents/{$this->document->id}/chat")->assertForbidden();
        $this->actingAs($intruder)
            ->post("/documents/{$this->document->id}/chat", ['question' => 'Berapa hasil?'])
            ->assertForbidden();

        $this->assertDatabaseCount('messages', 0);
        Http::assertNothingSent();
    }

    public function test_answer_is_saved_with_cited_pages_only(): void
    {
        $this->fakeGemini('Hasil tahunan ialah RM5 juta [m.s. 2]. Lihat juga [m.s. 9].');

        $this->actingAs($this->owner)
            ->post("/documents/{$this->document->id}/chat", ['question' => 'Berapa hasil tahunan?'])
            ->assertRedirect("/documents/{$this->document->id}/chat")
            ->assertSessionHasNoErrors();

        $messages = $this->document->conversations()->sole()->messages()->orderBy('id')->get();

        $this->assertCount(2, $messages);
        $this->assertSame(['user', 'Berapa hasil tahunan?'], [$messages[0]->role, $messages[0]->content]);
        $this->assertSame('assistant', $messages[1]->role);
        $this->assertStringContainsString('RM5 juta', $messages[1]->content);
        // m.s. 9 tiada dalam petikan yang diambil, jadi tidak disimpan sebagai sumber
        $this->assertSame([2], $messages[1]->sources);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'gemini-3.8-flash:generateContent')
            && str_contains($request['contents'][0]['parts'][0]['text'], 'Hasil tahunan RM5 juta.'));
    }

    public function test_gemini_error_is_handled(): void
    {
        Http::fake([
            '*:batchEmbedContents' => Http::response(['embeddings' => [['values' => $this->vector()]]]),
            '*:generateContent' => Http::response(['error' => ['message' => 'quota']], 500),
        ]);

        $this->actingAs($this->owner)
            ->from("/documents/{$this->document->id}/chat")
            ->post("/documents/{$this->document->id}/chat", ['question' => 'Berapa hasil?'])
            ->assertRedirect("/documents/{$this->document->id}/chat")
            ->assertSessionHasErrors(['question' => 'Gagal mendapatkan jawapan. Cuba lagi sebentar.']);

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_busy_gemini_retries_once_and_shows_busy_message(): void
    {
        Http::fake([
            '*:batchEmbedContents' => Http::response(['embeddings' => [['values' => $this->vector()]]]),
            '*:generateContent' => Http::response(['error' => ['message' => 'high demand']], 503),
        ]);

        $this->actingAs($this->owner)
            ->post("/documents/{$this->document->id}/chat", ['question' => 'Berapa hasil?'])
            ->assertSessionHasErrors(['question' => 'Gemini sedang sibuk atau lambat bertindak balas. Cuba lagi dalam beberapa minit.']);

        // Satu cubaan + satu cubaan semula sahaja, supaya kekal di bawah had masa permintaan
        Http::assertSentCount(3);
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_gemini_timeout_shows_busy_message(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->actingAs($this->owner)
            ->post("/documents/{$this->document->id}/chat", ['question' => 'Berapa hasil?'])
            ->assertSessionHasErrors(['question' => 'Gemini sedang sibuk atau lambat bertindak balas. Cuba lagi dalam beberapa minit.']);

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_empty_gemini_answer_is_handled(): void
    {
        $this->fakeGemini('');

        $this->actingAs($this->owner)
            ->post("/documents/{$this->document->id}/chat", ['question' => 'Berapa hasil?'])
            ->assertSessionHasErrors('question');

        $this->assertDatabaseCount('messages', 0);
    }

    public function test_chat_is_throttled(): void
    {
        $this->fakeGemini('Jawapan [m.s. 2].');

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($this->owner)
                ->post("/documents/{$this->document->id}/chat", ['question' => "Soalan {$i}"])
                ->assertRedirect();
        }

        $this->actingAs($this->owner)
            ->post("/documents/{$this->document->id}/chat", ['question' => 'Satu lagi'])
            ->assertTooManyRequests();
    }

    public function test_chat_is_unavailable_until_document_is_ready(): void
    {
        $this->document->update(['status' => 'processing']);

        $this->actingAs($this->owner)->get("/documents/{$this->document->id}/chat")->assertNotFound();
    }

    private function fakeGemini(string $answer): void
    {
        Http::fake([
            '*:batchEmbedContents' => Http::response(['embeddings' => [['values' => $this->vector()]]]),
            '*:generateContent' => Http::response([
                'candidates' => [['content' => ['parts' => [
                    ['text' => 'fikiran dalaman', 'thought' => true],
                    ['text' => $answer],
                ]]]],
            ]),
        ]);
    }

    private function vector(): array
    {
        return array_fill(0, 768, 0.1);
    }
}
