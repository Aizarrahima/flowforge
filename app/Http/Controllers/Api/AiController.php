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
                'x-api-key'         => config('services.anthropic.key'),
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ])->timeout(30)->post('https://api.anthropic.com/v1/messages', [
                'model'      => 'claude-sonnet-4-20250514',
                'max_tokens' => 1024,
                'messages'   => [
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

            $content = $response->json('content.0.text');

            $definition = $this->parseDefinition($content);

            if (!$definition) {
                return response()->json([
                    'message' => 'AI returned malformed response. Please try again.',
                    'raw'     => $content,
                ], 422);
            }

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
You are a workflow automation expert. Convert the following description into a valid workflow DAG definition.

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
        $content = preg_replace('/```json|```/i', '', $content);
        $content = trim($content);

        $decoded = json_decode($content, true);
        if ($decoded && isset($decoded['steps'])) {
            return $decoded;
        }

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
