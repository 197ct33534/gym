<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class GeminiService
{
    public function send(array $payload): Response
    {
        $model = $payload['model'];
        if (! preg_match('/^gemini-[a-zA-Z0-9._-]+$/D', $model)) {
            throw new AnalysisFailure('invalid_model');
        }
        $parts = [];
        if (is_string($payload['input'])) {
            $parts[] = ['text' => $payload['input']];
        } else {
            foreach ($payload['input'][0]['content'] as $part) {
                if ($part['type'] === 'input_text') {
                    $parts[] = ['text' => $part['text']];
                } elseif ($part['type'] === 'input_image' && str_starts_with($part['image_url'], 'data:image/jpeg;base64,')) {
                    $parts[] = ['inlineData' => ['mimeType' => 'image/jpeg', 'data' => substr($part['image_url'], strlen('data:image/jpeg;base64,'))]];
                } else {
                    throw new AnalysisFailure('invalid_input');
                }
            }
        }

        return Http::withHeaders(['x-goog-api-key' => config('services.gemini.key')])->acceptJson()
            ->connectTimeout(5)->timeout(30)->withoutRedirecting()
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'systemInstruction' => ['parts' => [['text' => $payload['instructions']]]],
                'contents' => [['role' => 'user', 'parts' => $parts]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'responseJsonSchema' => $payload['text']['format']['schema'],
                    'maxOutputTokens' => 4096,
                ],
            ]);
    }

    public function extract(Response $response): string
    {
        if ($response->json('promptFeedback.blockReason')) {
            throw new AnalysisFailure('refused');
        }
        if ($response->json('candidates.0.finishReason') !== 'STOP') {
            throw new AnalysisFailure('incomplete');
        }
        $text = '';
        foreach ($response->json('candidates.0.content.parts', []) as $part) {
            if (! empty($part['thought'])) {
                continue;
            }
            if (! is_string($part['text'] ?? null)) {
                throw new AnalysisFailure('invalid_response');
            }
            $text .= $part['text'];
        }
        if (trim($text) === '') {
            throw new AnalysisFailure('invalid_response');
        }

        return $text;
    }
}
