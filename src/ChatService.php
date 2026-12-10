<?php

declare(strict_types=1);

final class ChatService
{
    public function __construct(
        private KnowledgeBase $kb,
        private string $apiKey,
        private string $baseUrl,
        private string $model,
        private string $cacheDir,
        private int $cacheTtl
    ) {
    }

    public function ask(string $question): array
    {
        $question = trim($question);
        if ($question === '') {
            return ['ok' => false, 'answer' => 'Empty question.'];
        }

        $cacheKey = $this->cacheDir . '/' . sha1(mb_strtolower($question)) . '.json';
        if (is_file($cacheKey) && (time() - filemtime($cacheKey)) < $this->cacheTtl) {
            $cached = json_decode((string) file_get_contents($cacheKey), true);
            if (is_array($cached)) {
                $cached['cached'] = true;
                return $cached;
            }
        }

        $system = "You are a support assistant. Answer ONLY using the knowledge base. If unknown, say you don't know.\n\n"
            . $this->kb->buildContext();

        $payload = [
            'model' => $this->model,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $question],
            ],
            'temperature' => 0.2,
        ];

        $ch = curl_init(rtrim($this->baseUrl, '/') . '/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => 45,
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'answer' => 'cURL error: ' . $err];
        }

        $json = json_decode($raw, true);
        $answer = $json['choices'][0]['message']['content'] ?? null;
        if ($code >= 400 || !is_string($answer)) {
            return ['ok' => false, 'answer' => 'AI provider error HTTP ' . $code, 'raw' => $json];
        }

        $result = ['ok' => true, 'answer' => trim($answer), 'cached' => false];
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0775, true);
        }
        file_put_contents($cacheKey, json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return $result;
    }
}
