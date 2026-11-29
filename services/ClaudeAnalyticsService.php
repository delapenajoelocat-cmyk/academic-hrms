<?php
declare(strict_types=1);

final class ClaudeAnalyticsService
{
    private string $apiKey;
    private string $model;
    private string $endpoint;

    public function __construct()
    {
        $this->apiKey = trim((string)(getenv('ANTHROPIC_API_KEY') ?: ''));
        $this->model = trim((string)(getenv('ANTHROPIC_MODEL') ?: 'claude-haiku-4-5-20251001'));
        $this->endpoint = 'https://api.anthropic.com/v1/messages';
    }

    public function analyze(array $feedback, array $workload): array
    {
        $cleanFeedback = [];
        foreach ($feedback as $item) {
            $text = $this->sanitize((string)($item['comments'] ?? ''));
            if ($text === '') continue;
            $cleanFeedback[] = [
                'evaluator_type' => (string)($item['evaluator_type'] ?? 'Unknown'),
                'rating' => (float)($item['rating'] ?? 0),
                'comments' => $text,
            ];
        }

        $hours = (float)($workload['teaching_hours'] ?? 0) + (float)($workload['administrative_hours'] ?? 0) + (float)($workload['other_hours'] ?? 0);
        $payload = [
            'feedback' => $cleanFeedback,
            'workload_hours' => round($hours, 2),
            'instruction' => 'Summarize strengths and development opportunities. Classify sentiment as Positive, Mixed, or Negative. Assess workload concern as Low, Moderate, or High. Do not make hiring, promotion, disciplinary, or termination decisions. Return JSON with summary, sentiment, workload_concern.',
        ];

        if ($this->apiKey === '' || !function_exists('curl_init')) {
            return $this->localAnalysis($cleanFeedback, $hours);
        }

        $body = json_encode([
            'model' => $this->model,
            'max_tokens' => 500,
            'temperature' => 0.1,
            'system' => 'You are an HR analytics assistant for an academic institution. Use only the supplied anonymized evaluation text and numeric workload data. Never identify individuals, infer protected characteristics, or make employment decisions.',
            'messages' => [[
                'role' => 'user',
                'content' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $ch = curl_init($this->endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-api-key: '.$this->apiKey,
                'anthropic-version: 2023-06-01',
            ],
        ]);
        $raw = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $http < 200 || $http >= 300) {
            error_log('Claude analytics request failed: HTTP '.$http.' '.$error);
            return $this->localAnalysis($cleanFeedback, $hours);
        }

        $decoded = json_decode($raw, true);
        $text = (string)($decoded['content'][0]['text'] ?? '');
        $parsed = json_decode($text, true);
        if (!is_array($parsed)) {
            return [
                'summary' => trim($text) !== '' ? substr(trim($text), 0, 4000) : 'Claude returned no usable summary.',
                'sentiment' => 'Mixed',
                'workload_concern' => $this->workloadConcern($hours),
                'provider' => 'Claude AI',
            ];
        }

        return [
            'summary' => substr(trim((string)($parsed['summary'] ?? '')), 0, 4000),
            'sentiment' => $this->normalizeSentiment((string)($parsed['sentiment'] ?? 'Mixed')),
            'workload_concern' => $this->normalizeConcern((string)($parsed['workload_concern'] ?? $this->workloadConcern($hours))),
            'provider' => 'Claude AI',
        ];
    }

    private function sanitize(string $text): string
    {
        $text = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[email removed]', $text) ?? '';
        $text = preg_replace('/(?:\+?63|0)\d{9,10}/', '[phone removed]', $text) ?? '';
        return substr(trim(preg_replace('/\s+/', ' ', $text) ?? ''), 0, 1500);
    }

    private function localAnalysis(array $feedback, float $hours): array
    {
        $ratings = array_column($feedback, 'rating');
        $avg = $ratings ? array_sum($ratings) / count($ratings) : 0;
        $sentiment = $avg >= 4 ? 'Positive' : ($avg >= 3 ? 'Mixed' : 'Negative');
        $summary = $feedback
            ? 'Evaluation feedback indicates '.strtolower($sentiment).' overall sentiment based on an average rating of '.number_format($avg, 1).'/5. Review the evaluator comments for recurring strengths and development needs.'
            : 'No qualitative evaluation feedback is available for analysis yet.';
        return [
            'summary' => $summary,
            'sentiment' => $sentiment,
            'workload_concern' => $this->workloadConcern($hours),
            'provider' => 'Local HR analytics fallback',
        ];
    }

    private function workloadConcern(float $hours): string
    {
        return $hours >= 45 ? 'High' : ($hours >= 35 ? 'Moderate' : 'Low');
    }

    private function normalizeSentiment(string $value): string
    {
        return in_array($value, ['Positive','Mixed','Negative'], true) ? $value : 'Mixed';
    }

    private function normalizeConcern(string $value): string
    {
        return in_array($value, ['Low','Moderate','High'], true) ? $value : 'Low';
    }
}
