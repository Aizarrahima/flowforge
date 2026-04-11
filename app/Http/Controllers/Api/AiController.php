<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Workflow\DagValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AiController extends Controller
{
    private DagValidator $validator;

    public function __construct()
    {
        $this->validator = new DagValidator();
    }

    public function generateWorkflow(Request $request): JsonResponse
    {
        $request->validate([
            'description' => 'required|string|min:10|max:1000',
        ]);

        $prompt = $this->buildPrompt($request->description);

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . config('services.openai.key'),
                'Content-Type'  => 'application/json',
            ])->timeout(30)->post('https://api.openai.com/v1/chat/completions', [
                'model'       => 'gpt-3.5-turbo',
                'max_tokens'  => 1024,
                'temperature' => 0.3, // Low temperature = lebih konsisten
                'messages'    => [
                    [
                        'role'    => 'system',
                        'content' => 'You are a workflow automation expert. Always respond with valid JSON only, no explanation, no markdown.',
                    ],
                    [
                        'role'    => 'user',
                        'content' => $prompt,
                    ],
                ],
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'message' => 'AI service unavailable: ' . $response->body(),
                ], 503);
            }

            $content = $response->json('choices.0.message.content');

            // Parse JSON dari response LLM
            $definition = $this->parseDefinition($content);

            if (!$definition) {
                return response()->json([
                    'message' => 'AI returned malformed response. Please try again.',
                    'raw'     => $content,
                ], 422);
            }

            // Validasi DAG yang dihasilkan AI
            $errors = $this->validator->validate($definition['steps']);
            if (!empty($errors)) {
                return response()->json([
                    'message' => 'AI generated an invalid workflow. Please try again.',
                    'errors'  => $errors,
                ], 422);
            }

            return response()->json([
                'definition'  => $definition,
                'description' => $request->description,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to generate workflow: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function buildPrompt(string $description): string
    {
        return <<<PROMPT
Convert this workflow description into a valid JSON DAG definition.

Description: "{$description}"

Rules:
1. Return ONLY valid JSON, no explanation, no markdown, no backticks
2. Each step must have: id (string, kebab-case, no spaces), type (http|script|delay), depends_on (array of step ids), config (object)
3. No circular dependencies allowed
4. Step IDs must be unique
5. For http type: config must have "method" (GET|POST|PUT|DELETE) and "url" (string)
6. For script type: config must have "command" (string)
7. For delay type: config must have "seconds" (integer)
8. Maximum 6 steps

Return exactly this JSON structure:
{
  "steps": [
    {
      "id": "step-id",
      "type": "http|script|delay",
      "depends_on": [],
      "config": {}
    }
  ]
}
PROMPT;
    }

    private function parseDefinition(string $content): ?array
    {
        // Hapus markdown backticks kalau ada
        $content = preg_replace('/```json|```/i', '', $content);
        $content = trim($content);

        // Coba parse langsung
        $decoded = json_decode($content, true);
        if ($decoded && isset($decoded['steps'])) {
            return $decoded;
        }

        // Coba extract JSON dari dalam text
        preg_match('/\{[\s\S]*\}/m', $content, $matches);
        if (!empty($matches[0])) {
            $decoded = json_decode($matches[0], true);
            if ($decoded && isset($decoded['steps'])) {
                return $decoded;
            }
        }

        return null;
    }
}
