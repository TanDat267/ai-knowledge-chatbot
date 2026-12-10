<?php

declare(strict_types=1);

final class KnowledgeBase
{
    public function __construct(private string $dir)
    {
    }

    public function buildContext(): string
    {
        $parts = [];
        foreach (glob($this->dir . '/*.md') ?: [] as $file) {
            $parts[] = '## ' . basename($file) . "\n" . trim((string) file_get_contents($file));
        }
        return implode("\n\n", $parts);
    }
}
