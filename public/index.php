<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/KnowledgeBase.php';
require dirname(__DIR__) . '/src/ChatService.php';

function load_env(string $path): void
{
    if (!is_file($path)) {
        return;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        $_ENV[$k] = $v;
        putenv("$k=$v");
    }
}

load_env(dirname(__DIR__) . '/.env');

$service = new ChatService(
    new KnowledgeBase(dirname(__DIR__) . '/knowledge'),
    (string) ($_ENV['AI_API_KEY'] ?? ''),
    (string) ($_ENV['AI_BASE_URL'] ?? 'https://api.openai.com/v1'),
    (string) ($_ENV['AI_MODEL'] ?? 'gpt-4o-mini'),
    dirname(__DIR__) . '/storage/cache',
    (int) ($_ENV['CACHE_TTL_SECONDS'] ?? 300)
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $input = json_decode((string) file_get_contents('php://input'), true) ?: [];
    echo json_encode($service->ask((string) ($input['question'] ?? '')), JSON_UNESCAPED_UNICODE);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>AI Knowledge Chatbot Demo</title>
  <style>
    body{font-family:system-ui,sans-serif;max-width:720px;margin:40px auto;padding:0 16px;color:#181d27}
    .box{display:grid;gap:10px}
    textarea,button,pre{width:100%;box-sizing:border-box}
    textarea{min-height:90px;padding:10px;border:1px solid #c5ceda}
    button{padding:10px;border:0;background:#1f4f7a;color:#fff;font-weight:600;cursor:pointer}
    pre{background:#eef2f6;padding:12px;white-space:pre-wrap}
  </style>
</head>
<body>
  <h1>AI Knowledge Chatbot</h1>
  <p>Ask using the local knowledge base (about / product / policy).</p>
  <div class="box">
    <textarea id="q" placeholder="How do withdrawals work?"></textarea>
    <button id="ask">Ask</button>
    <pre id="a">Answer will appear here.</pre>
  </div>
  <script>
    document.getElementById('ask').onclick = async () => {
      const question = document.getElementById('q').value;
      const res = await fetch('/', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({question}) });
      const data = await res.json();
      document.getElementById('a').textContent = data.answer || JSON.stringify(data, null, 2);
    };
  </script>
</body>
</html>
