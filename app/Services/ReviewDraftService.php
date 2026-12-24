<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ReviewDraftService
{
    /**
     * Generate 3 natural, editable first-person gym review drafts grounded strictly in the customer's
     * own answers — never inventing experiences or pressuring a specific rating.
     * Supports English ('en') and Tamil ('ta') with adjustable tone ('natural', 'warm', 'concise').
     *
     * @return array{source: string, language: string, tone: string, drafts: array<int, string>}
     */
    public function generateDrafts(
        string $gymName,
        int $rating,
        array $answers = [],
        ?string $reviewerName = null,
        string $language = 'en',
        string $tone = 'natural'
    ): array {
        $rating = max(1, min(5, $rating));
        $language = in_array($language, ['en', 'ta'], true) ? $language : 'en';
        $tone = in_array($tone, ['natural', 'warm', 'concise'], true) ? $tone : 'natural';

        $cleanAnswers = collect($answers)
            ->filter(fn ($v) => is_string($v) && trim($v) !== '')
            ->map(fn ($v) => trim($v))
            ->all();

        $apiKey = $this->resolveApiKey();
        if (! empty($apiKey)) {
            $aiDrafts = $this->callOpenAi($apiKey, $gymName, $rating, $cleanAnswers, $reviewerName, $language, $tone);
            if (count($aiDrafts) >= 2) {
                return [
                    'source' => 'openai',
                    'language' => $language,
                    'tone' => $tone,
                    'drafts' => array_slice($aiDrafts, 0, 3),
                ];
            }
        }

        return [
            'source' => 'template',
            'language' => $language,
            'tone' => $tone,
            'drafts' => $this->buildFallbackDrafts($gymName, $rating, $cleanAnswers, $language, $tone),
        ];
    }

    protected function resolveApiKey(): ?string
    {
        $envKey = env('OPENAI_API_KEY') ?: config('services.openai.key');
        if (! empty($envKey)) {
            return trim((string) $envKey);
        }

        try {
            $adminSettings = settingsById(1);
            if (! empty($adminSettings['openai_api_key'])) {
                return trim((string) $adminSettings['openai_api_key']);
            }
        } catch (\Throwable $e) {
            // Ignore if settings table unavailable
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    protected function callOpenAi(
        string $apiKey,
        string $gymName,
        int $rating,
        array $answers,
        ?string $reviewerName,
        string $language,
        string $tone
    ): array {
        try {
            $answerLines = [];
            foreach ($answers as $q => $a) {
                $answerLines[] = "- {$q}: {$a}";
            }
            $context = count($answerLines) > 0 ? implode("\n", $answerLines) : '- General gym visit';

            $langLabel = $language === 'ta' ? 'natural, everyday Tamil (தமிழ்)' : 'natural, plain English';
            $toneGuide = match ($tone) {
                'warm' => 'warm, personal, appreciative tone (2-3 sentences)',
                'concise' => 'short, crisp, direct tone (1-2 sentences)',
                default => 'natural, authentic first-person tone (2-3 sentences)',
            };

            $prompt = "Write 3 distinct first-person Google review drafts in {$langLabel} with a {$toneGuide} for a gym named \"{$gymName}\" reflecting a {$rating}/5 experience.\n"
                . "STRICT RULES:\n"
                . "- Use ONLY the customer's actual answers below; do NOT invent facts, facilities, or experiences not mentioned.\n"
                . "- No emojis, no hashtags, no quotation marks, no exaggerated marketing hype.\n"
                . "Customer answers:\n{$context}\n"
                . ($reviewerName ? "Customer name: {$reviewerName}\n" : '')
                . 'Return ONLY valid JSON: {"drafts": ["draft 1", "draft 2", "draft 3"]}';

            $response = Http::withToken($apiKey)
                ->timeout(12)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => env('OPENAI_REVIEW_MODEL', 'gpt-4o-mini'),
                    'temperature' => 0.7,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => 'You polish genuine customer feedback into natural, honest first-person reviews without fabricating details or adding emojis.'],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('OpenAI review draft API error', ['status' => $response->status()]);
                return [];
            }

            $content = data_get($response->json(), 'choices.0.message.content');
            $parsed = is_string($content) ? json_decode($content, true) : null;
            $drafts = data_get($parsed, 'drafts', []);

            return collect($drafts)
                ->filter(fn ($d) => is_string($d) && trim($d) !== '')
                ->map(fn ($d) => trim($d))
                ->values()
                ->all();
        } catch (\Throwable $e) {
            Log::warning('OpenAI review draft exception', ['message' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * @return array<int, string>
     */
    protected function buildFallbackDrafts(
        string $gymName,
        int $rating,
        array $answers,
        string $language,
        string $tone
    ): array {
        $values = array_values($answers);
        $program = $values[0] ?? null;
        $highlight = $values[1] ?? null;
        $shoutout = $values[2] ?? null;

        if ($language === 'ta') {
            $progPart = $program ? "{$program} பயிற்சிக்காக " : '';
            $highPart = $highlight ? "குறிப்பாக {$highlight} மிகவும் நன்றாக உள்ளது. " : '';
            $shoutPart = $shoutout ? "{$shoutout} அவர்களின் வழிகாட்டுதல் மிக உதவியாக இருந்தது. " : '';

            if ($rating >= 4) {
                return [
                    "{$gymName} ஜிம்மில் {$progPart}பயிற்சி செய்வது நல்ல அனுபவமாக உள்ளது. {$highPart}{$shoutPart}தொடர்ந்து உடற்பயிற்சி செய்ய சிறந்த இடம்.",
                    "{$gymName}-இல் என் அனுபவம் மிகவும் திருப்தியாக இருந்தது. {$highPart}{$shoutPart}நண்பர்களுக்கும் நிச்சயம் பரிந்துரைப்பேன்.",
                    "{$progPart}{$gymName} ஜிம்மை தேர்வு செய்தது சரியான முடிவு. {$highPart}{$shoutPart}நல்ல சூழல் மற்றும் நேர்த்தியான பராமரிப்பு.",
                ];
            }

            return [
                "{$gymName} ஜிம்மில் {$progPart}என் அனுபவம் சராசரியாக இருந்தது. {$highPart}இன்னும் கொஞ்சம் கவனம் செலுத்தினால் நன்றாக இருக்கும்.",
                "{$gymName}-இல் சில விஷயங்களை மேம்படுத்தலாம் என்று தோன்றியது. {$highPart}{$shoutPart}என் நேர்மையான கருத்தை பகிர்ந்துள்ளேன்.",
                "{$progPart}{$gymName} ஜிம்மில் என் அனுபவத்தை பகிர்ந்துள்ளேன். {$highPart}விரைவில் மேம்பாடுகள் வரும் என நம்புகிறேன்.",
            ];
        }

        $progClause = $program ? " for {$program}" : '';
        $highClause = $highlight ? " What stood out to me was {$highlight}." : '';
        $shoutClause = $shoutout ? " Thanks to {$shoutout} for the support." : '';

        if ($rating >= 4) {
            if ($tone === 'concise') {
                return [
                    "Great experience training at {$gymName}{$progClause}.{$highClause}{$shoutClause}",
                    "Really happy with {$gymName}{$progClause}.{$highClause}{$shoutClause} Would recommend.",
                    "Solid gym experience at {$gymName}.{$highClause}{$shoutClause}",
                ];
            }

            if ($tone === 'warm') {
                return [
                    "I genuinely enjoy working out at {$gymName}{$progClause}.{$highClause}{$shoutClause} It feels welcoming every time I walk in.",
                    "Training at {$gymName}{$progClause} has been a really positive experience for me.{$highClause}{$shoutClause} Happy to recommend this gym to others.",
                    "Grateful to have found {$gymName}{$progClause}.{$highClause}{$shoutClause} Makes staying consistent with fitness much easier.",
                ];
            }

            return [
                "Had a great experience at {$gymName}{$progClause}.{$highClause}{$shoutClause} Easy to stay consistent with my workouts here.",
                "I have been training at {$gymName}{$progClause} and the overall experience has been really good.{$highClause}{$shoutClause}",
                "{$gymName} has been a reliable place to train{$progClause}.{$highClause}{$shoutClause} Worth checking out if you are looking for a gym nearby.",
            ];
        }

        return [
            "My experience at {$gymName}{$progClause} was mixed.{$highClause}{$shoutClause} Sharing this honestly so the team knows what could be better.",
            "I trained at {$gymName}{$progClause} and felt there is room for improvement.{$highClause}{$shoutClause}",
            "Sharing honest feedback from my visit to {$gymName}{$progClause}.{$highClause}{$shoutClause} Hope to see improvements soon.",
        ];
    }
}
