# AI Knowledge Chatbot (PHP demo)

Minimal **doc-grounded chatbot** pattern used in FiinVietnam-style support bots:

- Knowledge base files (about / product / policy)
- Prompt template assembly
- Pluggable AI provider (OpenAI-compatible or Gemini via HTTP)
- Simple response cache

> Demo only — put API keys in `.env`, never commit them.

## Quick start
```bash
cp .env.example .env
# set AI_API_KEY + AI_BASE_URL + AI_MODEL
php -S localhost:8080 -t public
```

Open `http://localhost:8080`

## Stack
PHP 8+ · cURL · Prompt design · Knowledge base Q&A · File cache

## Author
[Nguyen Tan Dat](https://github.com/TanDat267) · [Online CV](https://tandat267.github.io/cv/)
