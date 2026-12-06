<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExpoPushService
{
    /**
     * Send push notifications to an array of Expo push tokens.
     *
     * @param  array<int, string>  $tokens
     * @return array{targeted: int, sent: int, failed: int}
     */
    public function send(array $tokens, string $title, string $body, array $data = []): array
    {
        $valid = array_values(array_unique(array_filter($tokens, function ($token) {
            return is_string($token)
                && (str_starts_with($token, 'ExponentPushToken[') || str_starts_with($token, 'ExpoPushToken['));
        })));

        $targeted = count($valid);
        if ($targeted === 0) {
            return ['targeted' => 0, 'sent' => 0, 'failed' => 0];
        }

        $sent = 0;
        $failed = 0;

        foreach (array_chunk($valid, 100) as $chunk) {
            $payload = array_map(fn ($to) => [
                'to' => $to,
                'sound' => 'default',
                'title' => $title,
                'body' => $body,
                'data' => $data,
            ], $chunk);

            try {
                $response = Http::timeout(10)
                    ->withHeaders([
                        'Accept' => 'application/json',
                        'Content-Type' => 'application/json',
                    ])
                    ->post('https://exp.host/--/api/v2/push/send', $payload);

                if ($response->successful()) {
                    $results = $response->json('data', []);
                    if (is_array($results) && count($results) > 0) {
                        foreach ($results as $r) {
                            if (($r['status'] ?? '') === 'ok') {
                                $sent++;
                            } else {
                                $failed++;
                            }
                        }
                    } else {
                        $sent += count($chunk);
                    }
                } else {
                    $failed += count($chunk);
                    Log::warning('Expo push HTTP error', ['status' => $response->status(), 'body' => $response->body()]);
                }
            } catch (\Throwable $e) {
                $failed += count($chunk);
                Log::warning('Expo push exception: ' . $e->getMessage());
            }
        }

        return ['targeted' => $targeted, 'sent' => $sent, 'failed' => $failed];
    }
}
