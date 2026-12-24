<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiService
{
    public function embedDocuments(array $texts, string $title = 'none'): array
    {
        return $this->embed(array_map(
            fn ($text) => "title: {$title} | text: {$text}",
            $texts
        ));
    }

    public function embedQuery(string $question): array
    {
        return $this->embed(["task: question answering | query: {$question}"])[0];
    }

    private function embed(array $texts): array
    {
        $model = 'models/' . config('services.gemini.embedding_model');
        $dimensions = config('services.gemini.embedding_dimensions');

        $response = Http::withHeaders(['x-goog-api-key' => config('services.gemini.key')])
            ->timeout(60)
            ->retry([2000, 10000, 30000])
            ->post("https://generativelanguage.googleapis.com/v1beta/{$model}:batchEmbedContents", [
                'requests' => array_map(fn ($text) => [
                    'model' => $model,
                    'content' => ['parts' => [['text' => $text]]],
                    'outputDimensionality' => $dimensions,
                ], $texts),
            ]);

        $vectors = array_column($response->json('embeddings') ?? [], 'values');

        if (count($vectors) !== count($texts) || count($vectors[0]) !== $dimensions) {
            throw new RuntimeException('Embedding Gemini tidak seperti yang dijangka.');
        }

        return $vectors;
    }
}