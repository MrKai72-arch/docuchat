<?php

namespace App\Jobs;

use App\Services\GeminiService;
use App\Models\Document;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Smalot\PdfParser\Parser;

class ProcessDocument implements ShouldQueue
{
    use Queueable;

    public function __construct(public Document $document) {}

    public const NO_TEXT_ERROR = 'Tiada teks ditemui dalam PDF ini. Ia mungkin dokumen imbasan (gambar) dan OCR belum disokong.';

    public function handle(): void
    {
        $this->document->update(['status' => 'processing', 'error' => null]);

        try {
            $pdf = (new Parser())->parseFile(Storage::path($this->document->file_path));
            $pages = $pdf->getPages();

            $this->document->chunks()->delete();

            foreach ($pages as $index => $page) {
                $text = mb_convert_encoding($page->getText(), 'UTF-8', 'UTF-8');
                $text = trim(preg_replace('/\s+/', ' ', str_replace("\0", '', $text)));

                foreach ($this->chunkText($text) as $piece) {
                    $this->document->chunks()->create([
                        'content' => $piece,
                        'page_number' => $index + 1,
                    ]);
                }
            }

            // PDF imbasan tiada lapisan teks; jangan tandakan "ready" tanpa kandungan
            if (! $this->document->chunks()->exists()) {
                $this->document->update([
                    'status' => 'failed',
                    'error' => self::NO_TEXT_ERROR,
                    'page_count' => count($pages),
                ]);

                return;
            }

        foreach ($this->document->chunks()->orderBy('id')->get()->chunk(20) as $batch) {
    $batch = $batch->values();

    $vectors = app(GeminiService::class)->embedDocuments(
        $batch->pluck('content')->all(),
        $this->document->title
    );

    foreach ($batch as $i => $chunk) {
        $chunk->update(['embedding' => $vectors[$i]]);
    }
}

            $this->document->update([
                'status' => 'ready',
                'page_count' => count($pages),
            ]);
        } catch (\Throwable $e) {
            $this->document->update([
                'status' => 'failed',
                'error' => 'Dokumen gagal diproses. Cuba muat naik semula.',
            ]);
            throw $e;
        }
    }

    private function chunkText(string $text, int $size = 1000, int $overlap = 200): array
    {
        $chunks = [];
        $length = mb_strlen($text);

        for ($start = 0; $start < $length; $start += ($size - $overlap)) {
            $piece = trim(mb_substr($text, $start, $size));
            if ($piece !== '') {
                $chunks[] = $piece;
            }
            if ($start + $size >= $length) {
                break;
            }
        }

        return $chunks;
    }
}