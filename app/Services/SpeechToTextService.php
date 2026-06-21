<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SpeechToTextService
{
    /**
     * Transcribe audio using Groq Whisper (free tier).
     * Supported: mp3, mp4, mpeg, mpga, m4a, wav, webm, ogg, flac
     *
     * @param  string|null  $language  ISO 639-1: 'en', 'fr', 'ar' (null = auto-detect)
     * @return array { text: string, language: string }
     */
    public function transcribe(UploadedFile $audio, ?string $language = null): array
    {
        $apiKey = config('services.openai.api_key');
        $baseUrl = config('services.openai.base_url', 'https://api.openai.com');

        if (! $apiKey) {
            throw new \Exception('API key not configured.');
        }

        // Groq Whisper endpoint (same key as chat)
        $whisperUrl = str_replace('/openai', '', $baseUrl)
            .'/openai/v1/audio/transcriptions';

        $response = Http::withToken($apiKey)
            ->timeout(30)
            ->attach(
                'file',
                file_get_contents($audio->getRealPath()),
                'audio.'.($audio->getClientOriginalExtension() ?: 'webm')
            )
            ->post($whisperUrl, array_filter([
                'model' => 'whisper-large-v3', // Groq free model
                'language' => $language,           // null = auto-detect (multilingual)
            ]));

        if ($response->failed()) {
            Log::error('Whisper error', ['body' => $response->body()]);
            throw new \Exception('Transcription failed: '.$response->json('error.message', 'Unknown'));
        }

        return [
            'text' => trim($response->json('text', '')),
            'language' => $language ?? 'auto',
        ];
    }
}
