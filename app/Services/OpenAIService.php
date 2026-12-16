<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class OpenAIService
{
    public function send(array $payload): Response
    {
        return Http::withToken(config('services.openai.key'))->acceptJson()
            ->connectTimeout(5)->timeout(30)->withoutRedirecting()
            ->post('https://api.openai.com/v1/responses', $payload);
    }

    public function extract(Response $response): string
    {
        if ($response->json('status') !== 'completed') {
            throw new AnalysisFailure('incomplete');
        }
        $text = null;
        foreach ($response->json('output', []) as $message) {
            foreach ($message['content'] ?? [] as $part) {
                if (($part['type'] ?? null) === 'refusal') {
                    throw new AnalysisFailure('refused');
                }
                if (($part['type'] ?? null) === 'output_text') {
                    $text = $part['text'] ?? null;
                }
            }
        }
        if (! is_string($text)) {
            throw new AnalysisFailure('invalid_response');
        }

        return $text;
    }
}
