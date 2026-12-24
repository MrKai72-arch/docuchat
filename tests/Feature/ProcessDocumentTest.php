<?php

namespace Tests\Feature;

use App\Jobs\ProcessDocument;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProcessDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Storage::fake();
    }

    public function test_scanned_pdf_without_text_is_marked_failed(): void
    {
        $document = $this->documentWithPdf($this->pdf([null, null]));

        ProcessDocument::dispatchSync($document);

        $document->refresh();
        $this->assertSame('failed', $document->status);
        $this->assertSame(ProcessDocument::NO_TEXT_ERROR, $document->error);
        $this->assertSame(0, $document->chunks()->count());
        Http::assertNothingSent();

        $this->actingAs($document->user)
            ->get('/documents')
            ->assertSee(ProcessDocument::NO_TEXT_ERROR);
    }

    public function test_pdf_with_text_becomes_ready(): void
    {
        Http::fake([
            '*:batchEmbedContents' => Http::response(['embeddings' => [
                ['values' => array_fill(0, 768, 0.1)],
                ['values' => array_fill(0, 768, 0.2)],
            ]]),
        ]);
        $document = $this->documentWithPdf($this->pdf(['Hello page one', 'Hello page two']));

        ProcessDocument::dispatchSync($document);

        $document->refresh();
        $this->assertSame('ready', $document->status);
        $this->assertNull($document->error);
        $this->assertSame(2, $document->page_count);
        $this->assertSame([1, 2], $document->chunks()->orderBy('id')->pluck('page_number')->all());
        $this->assertSame(0, $document->chunks()->whereNull('embedding')->count());
    }

    private function documentWithPdf(string $contents): Document
    {
        Storage::put('documents/test.pdf', $contents);

        return User::factory()->create()->documents()->create([
            'title' => 'test.pdf',
            'file_path' => 'documents/test.pdf',
        ]);
    }

    /**
     * Bina PDF ringkas. Halaman bernilai null tiada teks, seperti hasil imbasan.
     */
    private function pdf(array $pages): string
    {
        $objects = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 2 => null, 3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'];
        $kids = [];

        foreach ($pages as $text) {
            $stream = $text === null ? '' : "BT /F1 12 Tf 72 720 Td ({$text}) Tj ET";
            $contentId = count($objects) + 1;
            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream";
            $pageId = count($objects) + 1;
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 3 0 R >> >> /Contents {$contentId} 0 R >>";
            $kids[] = "{$pageId} 0 R";
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($kids).' >>';

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref
0 '.(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }
}
