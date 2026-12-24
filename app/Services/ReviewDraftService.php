<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ReviewDraftService
{
    /**
     * Generate 3 unique, natural, local-SEO-aware first-person gym review drafts.
     * - Weaves in exact gym name, precise location/area, and 1-2 local SEO keywords naturally.
     * - Uses randomized narrative angles + presence/frequency penalties + recent-review history
     *   + Jaccard deduplication so every generation produces fresh, non-duplicate reviews.
     *
     * @param  array<string, string>  $answers
     * @param  array<int, string>  $seoKeywords
     * @param  array<int, string>  $recentReviews
     * @return array{source: string, language: string, tone: string, drafts: array<int, string>}
     */
    public function generateDrafts(
        string $gymName,
        int $rating = 5,
        array $answers = [],
        ?string $reviewerName = null,
        string $language = 'en',
        string $tone = 'natural',
        ?string $gymLocation = null,
        array $seoKeywords = [],
        array $recentReviews = []
    ): array {
        $rating = max(1, min(5, $rating));
        $language = in_array($language, ['en', 'ta'], true) ? $language : 'en';
        $tone = in_array($tone, ['natural', 'warm', 'concise'], true) ? $tone : 'natural';
        $gymLocation = $gymLocation ? trim($gymLocation) : null;

        $cleanAnswers = collect($answers)
            ->filter(fn ($v) => is_string($v) && trim($v) !== '')
            ->map(fn ($v) => trim($v))
            ->all();

        $cleanKeywords = collect($seoKeywords)
            ->filter(fn ($v) => is_string($v) && trim($v) !== '')
            ->map(fn ($v) => trim($v))
            ->unique()
            ->values()
            ->all();

        $apiKey = $this->resolveApiKey();
        if (! empty($apiKey)) {
            $aiDrafts = $this->callOpenAi(
                $apiKey,
                $gymName,
                $rating,
                $cleanAnswers,
                $reviewerName,
                $language,
                $tone,
                $gymLocation,
                $cleanKeywords,
                $recentReviews
            );

            $uniqueAi = $this->deduplicateDrafts($aiDrafts, $recentReviews);
            if (count($uniqueAi) >= 2) {
                // Top up to 3 if deduplication trimmed one
                if (count($uniqueAi) < 3) {
                    $extras = $this->buildFallbackDrafts($gymName, $cleanAnswers, $language, $tone, $gymLocation, $cleanKeywords, array_merge($recentReviews, $uniqueAi));
                    foreach ($extras as $ex) {
                        if (count($uniqueAi) >= 3) {
                            break;
                        }
                        $uniqueAi[] = $ex;
                    }
                }

                return [
                    'source' => 'openai',
                    'language' => $language,
                    'tone' => $tone,
                    'drafts' => array_slice($uniqueAi, 0, 3),
                ];
            }
        }

        return [
            'source' => 'template',
            'language' => $language,
            'tone' => $tone,
            'drafts' => $this->buildFallbackDrafts($gymName, $cleanAnswers, $language, $tone, $gymLocation, $cleanKeywords, $recentReviews),
        ];
    }

    protected function resolveApiKey(): ?string
    {
        $cfgKey = config('services.openai.key') ?: env('OPENAI_API_KEY');
        if (! empty($cfgKey)) {
            return trim((string) $cfgKey);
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
     * @param  array<string, string>  $answers
     * @param  array<int, string>  $seoKeywords
     * @param  array<int, string>  $recentReviews
     * @return array<int, string>
     */
    protected function callOpenAi(
        string $apiKey,
        string $gymName,
        int $rating,
        array $answers,
        ?string $reviewerName,
        string $language,
        string $tone,
        ?string $gymLocation,
        array $seoKeywords,
        array $recentReviews
    ): array {
        try {
            $answerLines = [];
            foreach ($answers as $q => $a) {
                $answerLines[] = "- {$q}: {$a}";
            }
            $context = count($answerLines) > 0 ? implode("\n", $answerLines) : '- General gym workout experience';

            $langLabel = $language === 'ta' ? 'natural, everyday spoken Tamil (தமிழ்)' : 'natural, everyday human English';
            $toneGuide = match ($tone) {
                'warm' => 'warm, personal, appreciative tone (2-3 sentences)',
                'concise' => 'short, crisp, direct tone (1-2 sentences)',
                default => 'authentic, conversational first-person tone (2-3 sentences)',
            };

            // Pick 3 randomized narrative angles so every single call sounds genuinely fresh
            $anglePool = [
                'daily workout routine and consistency',
                'atmosphere, cleanliness, and training vibe',
                'guidance from coaches and personal progress',
                'equipment quality and smooth gym experience',
                'why a local resident enjoys training here',
                'honest first-person story of a recent session',
            ];
            shuffle($anglePool);
            $chosenAngles = array_slice($anglePool, 0, 3);
            $nonce = bin2hex(random_bytes(4));

            $locationLine = $gymLocation ? "Precise gym location: {$gymLocation}\n" : '';
            $seoLine = count($seoKeywords) > 0
                ? 'Local SEO keywords to weave in naturally (use 1-2 per draft, never stuff): ' . implode(', ', $seoKeywords) . "\n"
                : '';

            $avoidBlock = '';
            if (count($recentReviews) > 0) {
                $snippets = collect($recentReviews)
                    ->take(10)
                    ->map(fn ($r) => '- "' . mb_substr(trim($r), 0, 75) . '..."')
                    ->implode("\n");
                $avoidBlock = "DO NOT repeat or paraphrase any of these recent review openings:\n{$snippets}\n";
            }

            $prompt = "Request ID: {$nonce}\n"
                . "Write 3 COMPLETELY DIFFERENT first-person Google review drafts in {$langLabel} with a {$toneGuide} for the gym \"{$gymName}\".\n"
                . $locationLine
                . $seoLine
                . "Give each draft a distinct opening and perspective:\n"
                . "1) Focus on: {$chosenAngles[0]}\n"
                . "2) Focus on: {$chosenAngles[1]}\n"
                . "3) Focus on: {$chosenAngles[2]}\n"
                . "STRICT RULES:\n"
                . "- Naturally mention \"{$gymName}\"" . ($gymLocation ? " and the location \"{$gymLocation}\"" : '') . " in a human, non-robotic way.\n"
                . "- Ground every detail in the member's answers below; do NOT invent fake awards or exaggerated claims.\n"
                . "- Every draft MUST start with a different first 4 words and vary sentence rhythm.\n"
                . "- No emojis, no hashtags, no quotation marks.\n"
                . $avoidBlock
                . "Member answers:\n{$context}\n"
                . ($reviewerName ? "Member name: {$reviewerName}\n" : '')
                . 'Return ONLY valid JSON: {"drafts": ["draft 1", "draft 2", "draft 3"]}';

            $response = Http::withToken($apiKey)
                ->timeout(14)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => config('services.openai.review_model', 'gpt-4o-mini'),
                    'temperature' => 0.92,
                    'presence_penalty' => 0.65,
                    'frequency_penalty' => 0.45,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => 'You write authentic, unique, local-SEO-friendly gym member reviews in plain human language with zero emojis, zero clichés, and zero repetition across calls.'],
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
     * Filter out any draft that is too similar (Jaccard >= 0.72) to recent reviews or earlier drafts.
     *
     * @param  array<int, string>  $candidates
     * @param  array<int, string>  $existing
     * @return array<int, string>
     */
    protected function deduplicateDrafts(array $candidates, array $existing): array
    {
        $accepted = [];
        $referencePool = $existing;

        foreach ($candidates as $cand) {
            $clean = trim($cand);
            if ($clean === '') {
                continue;
            }
            if (! $this->isTooSimilar($clean, $referencePool)) {
                $accepted[] = $clean;
                $referencePool[] = $clean;
            }
        }

        return $accepted;
    }

    /**
     * @param  array<int, string>  $pool
     */
    protected function isTooSimilar(string $text, array $pool, float $threshold = 0.72): bool
    {
        $tokensA = $this->tokenize($text);
        if (count($tokensA) === 0) {
            return true;
        }

        foreach ($pool as $other) {
            $tokensB = $this->tokenize($other);
            if (count($tokensB) === 0) {
                continue;
            }
            $intersection = count(array_intersect($tokensA, $tokensB));
            $union = count(array_unique(array_merge($tokensA, $tokensB)));
            if ($union > 0 && ($intersection / $union) >= $threshold) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    protected function tokenize(string $text): array
    {
        $lower = mb_strtolower($text);
        $clean = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $lower);
        $parts = preg_split('/\s+/u', trim((string) $clean)) ?: [];

        return array_values(array_unique(array_filter($parts, fn ($w) => mb_strlen($w) > 2)));
    }

    /**
     * High-variety combinator fallback (hundreds of unique natural permutations in English & Tamil)
     * with location + local SEO keywords + strict deduplication against recent reviews.
     *
     * @param  array<string, string>  $answers
     * @param  array<int, string>  $seoKeywords
     * @param  array<int, string>  $recentReviews
     * @return array<int, string>
     */
    protected function buildFallbackDrafts(
        string $gymName,
        array $answers,
        string $language,
        string $tone,
        ?string $gymLocation,
        array $seoKeywords,
        array $recentReviews
    ): array {
        $values = array_values($answers);
        $program = $values[0] ?? ($seoKeywords[0] ?? null);
        $highlight = $values[1] ?? null;
        $shoutout = $values[2] ?? null;
        $kw = count($seoKeywords) > 0 ? $seoKeywords[array_rand($seoKeywords)] : null;
        $locText = $gymLocation ? " in {$gymLocation}" : '';

        if ($language === 'ta') {
            $locTa = $gymLocation ? "{$gymLocation} பகுதியில் உள்ள " : '';
            $progTa = $program ? "{$program} பயிற்சிக்காக " : '';
            $highTa = $highlight ? "குறிப்பாக {$highlight} மிகச் சிறப்பாக உள்ளது. " : '';
            $shoutTa = $shoutout ? "{$shoutout} அவர்களின் வழிகாட்டுதல் மிக உதவியாக இருந்தது. " : '';
            $kwTa = $kw ? "{$kw} தேடுபவர்களுக்கு இது சிறந்த இடம். " : '';

            $openingsTa = [
                "{$locTa}{$gymName} ஜிம்மில் {$progTa}பயிற்சி செய்வது அருமையான அனுபவமாக உள்ளது.",
                "{$locTa}{$gymName}-இல் என் தினசரி உடற்பயிற்சி மிகவும் சீராக நடக்கிறது.",
                "{$progTa}{$locTa}{$gymName} ஜிம்மை தேர்வு செய்தது நல்ல முடிவு.",
                "சமீப காலமாக {$locTa}{$gymName} ஜிம்மில் பயிற்சி செய்து வருகிறேன்.",
                "{$locTa}{$gymName} ஜிம்மின் சூழலும் பராமரிப்பும் மிகவும் பிடித்திருக்கிறது.",
            ];
            $closingsTa = [
                'தொடர்ந்து உடற்பயிற்சி செய்ய நம்பிக்கையான இடம்.',
                'நண்பர்களுக்கும் குடும்பத்தினருக்கும் நிச்சயம் பரிந்துரைப்பேன்.',
                'ஒவ்வொரு நாளும் உற்சாகமாக பயிற்சி செய்ய உதவுகிறது.',
                'சுத்தமான அமைப்பும் நல்ல ஆதரவும் கிடைக்கிறது.',
            ];

            shuffle($openingsTa);
            shuffle($closingsTa);
            $pool = [];
            for ($i = 0; $i < 5; $i++) {
                $pool[] = trim($openingsTa[$i % count($openingsTa)] . ' ' . $highTa . $shoutTa . $kwTa . $closingsTa[$i % count($closingsTa)]);
            }

            $unique = $this->deduplicateDrafts($pool, $recentReviews);
            return array_slice(count($unique) >= 3 ? $unique : $pool, 0, 3);
        }

        $progPhrase = $program ? " for {$program}" : '';
        $kwPhrase = ($kw && mb_strtolower((string) $kw) !== mb_strtolower((string) $program))
            ? " Great spot for {$kw}{$locText}."
            : '';
        $shoutPhrase = $shoutout ? " Big thanks to {$shoutout} for the consistent support." : '';

        $openings = [
            "Training at {$gymName}{$locText}{$progPhrase} has been a genuinely great experience.",
            "I recently started working out at {$gymName}{$locText}{$progPhrase} and really enjoy the routine here.",
            "Finding a reliable gym{$locText} is not always easy, and {$gymName} has exceeded my expectations{$progPhrase}.",
            "My sessions at {$gymName}{$locText}{$progPhrase} have helped me stay much more consistent with fitness.",
            "Every visit to {$gymName}{$locText} feels motivating and well organised{$progPhrase}.",
            "Really glad I joined {$gymName}{$locText}{$progPhrase} — the overall experience has been solid from day one.",
            "If you are looking for a well-maintained gym{$locText}, {$gymName} is worth checking out{$progPhrase}.",
        ];

        $middles = $highlight ? [
            "What stands out most to me is {$highlight}.",
            "I especially appreciate {$highlight} during my workouts.",
            "The biggest plus for me has been {$highlight}.",
            "Really impressed by {$highlight} every time I walk in.",
        ] : [
            'The floor is clean, equipment is well kept, and the atmosphere stays welcoming.',
            'The workout environment is focused, clean, and easy to feel comfortable in.',
            'Everything from the equipment layout to the overall vibe makes training enjoyable.',
        ];

        $closings = match ($tone) {
            'concise' => [
                'Definitely recommend checking it out.',
                'Solid place to train every day.',
                'Happy to recommend to anyone nearby.',
            ],
            'warm' => [
                'It feels welcoming every single day and makes showing up effortless.',
                'Grateful to have such a supportive fitness space right in the neighbourhood.',
                'Happily recommend this place to friends and anyone starting their fitness journey.',
            ],
            default => [
                'Easy to recommend to anyone looking to stay consistent with their workouts.',
                'Makes sticking to a weekly fitness schedule much smoother.',
                'A dependable, well-run space for daily training.',
                'Looking forward to many more great workout sessions here.',
            ],
        };

        shuffle($openings);
        shuffle($middles);
        shuffle($closings);

        $candidates = [];
        for ($i = 0; $i < 6; $i++) {
            $parts = [
                $openings[$i % count($openings)],
                $middles[$i % count($middles)],
                trim($shoutPhrase),
                trim($kwPhrase),
                $tone === 'concise' ? '' : $closings[$i % count($closings)],
            ];
            $candidates[] = preg_replace('/\s+/', ' ', trim(implode(' ', array_filter($parts))));
        }

        $unique = $this->deduplicateDrafts($candidates, $recentReviews);
        return array_slice(count($unique) >= 3 ? $unique : $candidates, 0, 3);
    }
}
