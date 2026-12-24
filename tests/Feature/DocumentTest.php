<?php

namespace Tests\Feature;

use App\Jobs\ProcessDocument;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Storage::fake();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $document = Document::create([
            'user_id' => User::factory()->create()->id,
            'title' => 'a.pdf',
            'file_path' => 'documents/a.pdf',
            'status' => 'ready',
        ]);

        $this->get('/documents')->assertRedirect('/login');
        $this->post('/documents')->assertRedirect('/login');
        $this->get("/documents/{$document->id}/chat")->assertRedirect('/login');
        $this->post("/documents/{$document->id}/chat", ['question' => 'Hai'])->assertRedirect('/login');
        $this->delete("/documents/{$document->id}")->assertRedirect('/login');

        $this->assertDatabaseHas('documents', ['id' => $document->id]);
    }

    public function test_user_can_upload_pdf(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/documents', ['pdf' => UploadedFile::fake()->create('laporan.pdf', 100, 'application/pdf')])
            ->assertRedirect('/documents')
            ->assertSessionHasNoErrors();

        $document = $user->documents()->sole();
        $this->assertSame('laporan.pdf', $document->title);
        $this->assertSame('pending', $document->fresh()->status);
        Storage::assertExists($document->file_path);
        Queue::assertPushed(ProcessDocument::class, fn ($job) => $job->document->is($document));
    }

    public function test_upload_rejects_non_pdf(): void
    {
        Queue::fake();

        $this->actingAs(User::factory()->create())
            ->post('/documents', ['pdf' => UploadedFile::fake()->create('nota.txt', 10, 'text/plain')])
            ->assertSessionHasErrors('pdf');

        $this->assertDatabaseCount('documents', 0);
        Queue::assertNothingPushed();
    }

    public function test_upload_is_throttled(): void
    {
        Queue::fake();
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)
                ->post('/documents', ['pdf' => UploadedFile::fake()->create("d{$i}.pdf", 10, 'application/pdf')])
                ->assertRedirect('/documents');
        }

        $this->actingAs($user)
            ->post('/documents', ['pdf' => UploadedFile::fake()->create('lagi.pdf', 10, 'application/pdf')])
            ->assertTooManyRequests();

        $this->assertDatabaseCount('documents', 5);
    }

    public function test_owner_can_delete_document(): void
    {
        $user = User::factory()->create();
        Storage::put('documents/a.pdf', 'pdf');
        $document = $user->documents()->create(['title' => 'a.pdf', 'file_path' => 'documents/a.pdf']);

        $this->actingAs($user)->delete("/documents/{$document->id}")->assertRedirect('/documents');

        $this->assertModelMissing($document);
        Storage::assertMissing('documents/a.pdf');
    }

    public function test_other_user_cannot_delete_document(): void
    {
        Storage::put('documents/a.pdf', 'pdf');
        $document = User::factory()->create()->documents()->create([
            'title' => 'a.pdf',
            'file_path' => 'documents/a.pdf',
        ]);

        $this->actingAs(User::factory()->create())
            ->delete("/documents/{$document->id}")
            ->assertForbidden();

        $this->assertModelExists($document);
        Storage::assertExists('documents/a.pdf');
    }
}
