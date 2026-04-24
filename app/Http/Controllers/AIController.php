<?php

namespace App\Http\Controllers;

use App\Models\AIGeneratedContent;
use App\Models\AIRequest;
use App\Services\AIService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AIController extends Controller
{
    protected AIService $aiService;

    public function __construct(AIService $aiService)
    {
        $this->aiService = $aiService;
    }

    /**
     * Generate text completion
     */
    public function generateText(Request $request): JsonResponse
    {
        $request->validate([
            'prompt' => 'required|string|max:4000',
            'options' => 'nullable|array',
            'options.max_tokens' => 'nullable|integer|min:1|max:4000',
            'options.temperature' => 'nullable|numeric|min:0|max:2',
        ]);

        if (! $this->aiService->isAvailable()) {
            return response()->json([
                'success' => false,
                'error' => 'AI service is not available. Please configure API key.',
            ], 503);
        }

        $startTime = microtime(true);

        try {
            $aiRequest = AIRequest::create([
                'user_id' => Auth::id(),
                'type' => 'text_generation',
                'prompt' => $request->prompt,
                'model_used' => config('services.openai.model', 'gpt-3.5-turbo'),
                'metadata' => $request->options ?? [],
            ]);

            $response = $this->aiService->generateText($request->prompt, $request->options ?? []);

            $processingTime = microtime(true) - $startTime;

            if ($response['success']) {
                $aiRequest->update([
                    'response' => $response['data'],
                    'tokens_used' => $response['data']['usage']['total_tokens'] ?? 0,
                    'processing_time' => $processingTime,
                    'status' => 'success',
                ]);

                return response()->json([
                    'success' => true,
                    'data' => [
                        'text' => $response['data']['choices'][0]['message']['content'],
                        'tokens_used' => $response['data']['usage']['total_tokens'] ?? 0,
                        'processing_time' => $processingTime,
                    ],
                ]);
            } else {
                $aiRequest->update([
                    'status' => 'failed',
                    'error_message' => $response['error'],
                    'processing_time' => $processingTime,
                ]);

                return response()->json([
                    'success' => false,
                    'error' => $response['error'],
                ], 500);
            }
        } catch (\Exception $e) {
            Log::error('AI Text Generation Error', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'prompt' => $request->prompt,
            ]);

            return response()->json([
                'success' => false,
                'error' => 'An unexpected error occurred',
            ], 500);
        }

        if (! $response['success']) {
            // Handle specific error types
            if (isset($response['rate_limited'])) {
                return response()->json([
                    'success' => false,
                    'error' => $response['error'],
                    'retry_after' => max(1, (int) ($response['retry_after'] ?? 60)),
                    'rate_limited' => true,
                ], 429);
            }

            if (isset($response['auth_error'])) {
                return response()->json([
                    'success' => false,
                    'error' => $response['error'],
                    'auth_error' => true,
                ], 401);
            }

            if (isset($response['quota_exceeded'])) {
                return response()->json([
                    'success' => false,
                    'error' => $response['error'],
                    'quota_exceeded' => true,
                ], 402);
            }

            return response()->json([
                'success' => false,
                'error' => $response['error'],
            ], 500);
        }
    }

    /**
     * Generate post suggestions
     */
    public function generatePostSuggestions(Request $request): JsonResponse
    {
        $request->validate([
            'topic' => 'required|string|max:500',
            'type' => 'nullable|string|in:blog,social,article',
        ]);

        if (! $this->aiService->isAvailable()) {
            return response()->json([
                'success' => false,
                'error' => 'AI service is not available.',
            ], 503);
        }

        try {
            $response = $this->aiService->generatePostSuggestions(
                $request->topic,
                $request->type ?? 'blog'
            );

            if ($response['success']) {
                // Store generated content
                foreach ($response['suggestions'] as $suggestion) {
                    AIGeneratedContent::create([
                        'user_id' => Auth::id(),
                        'content_type' => 'post_suggestion',
                        'title' => $suggestion['title'] ?? 'Untitled',
                        'content' => $suggestion['description'] ?? '',
                        'tags' => $suggestion['tags'] ?? [],
                        'metadata' => [
                            'topic' => $request->topic,
                            'type' => $request->type ?? 'blog',
                        ],
                    ]);
                }

                return response()->json([
                    'success' => true,
                    'data' => $response['suggestions'],
                ]);
            }

            return response()->json([
                'success' => false,
                'error' => $response['error'],
            ], 500);
        } catch (\Exception $e) {
            Log::error('AI Post Suggestions Error', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'topic' => $request->topic,
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to generate suggestions',
            ], 500);
        }
    }

    /**
     * Analyze sentiment
     */
    public function analyzeSentiment(Request $request): JsonResponse
    {
        $request->validate([
            'text' => 'required|string|max:2000',
        ]);

        if (! $this->aiService->isAvailable()) {
            return response()->json([
                'success' => false,
                'error' => 'AI service is not available.',
            ], 503);
        }

        try {
            $response = $this->aiService->analyzeSentiment($request->text);

            return response()->json($response);
        } catch (\Exception $e) {
            Log::error('AI Sentiment Analysis Error', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to analyze sentiment',
            ], 500);
        }
    }

    /**
     * Summarize content
     */
    public function summarizeContent(Request $request): JsonResponse
    {
        $request->validate([
            'content' => 'required|string|max:10000',
            'max_length' => 'nullable|integer|min:50|max:500',
        ]);

        if (! $this->aiService->isAvailable()) {
            return response()->json([
                'success' => false,
                'error' => 'AI service is not available.',
            ], 503);
        }

        try {
            $response = $this->aiService->summarizeContent(
                $request->content,
                $request->max_length ?? 150
            );

            if ($response['success']) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'summary' => $response['data']['choices'][0]['message']['content'],
                    ],
                ]);
            }

            return response()->json([
                'success' => false,
                'error' => $response['error'],
            ], 500);
        } catch (\Exception $e) {
            Log::error('AI Content Summarization Error', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to summarize content',
            ], 500);
        }
    }

    /**
     * Generate SEO metadata
     */
    public function generateSEOMetadata(Request $request): JsonResponse
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'content' => 'required|string|max:5000',
        ]);

        if (! $this->aiService->isAvailable()) {
            return response()->json([
                'success' => false,
                'error' => 'AI service is not available.',
            ], 503);
        }

        try {
            $response = $this->aiService->generateSEOMetadata(
                $request->title,
                $request->content
            );

            return response()->json($response);
        } catch (\Exception $e) {
            Log::error('AI SEO Metadata Generation Error', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to generate SEO metadata',
            ], 500);
        }
    }

    /**
     * Get AI usage statistics
     */
    public function getUsageStats(): JsonResponse
    {
        $user = Auth::user();

        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'error' => 'Unauthorized',
            ], 403);
        }

        try {
            $stats = [
                'total_requests' => AIRequest::count(),
                'successful_requests' => AIRequest::successful()->count(),
                'failed_requests' => AIRequest::failed()->count(),
                'total_tokens_used' => AIRequest::sum('tokens_used'),
                'requests_by_type' => AIRequest::selectRaw('type, COUNT(*) as count')
                    ->groupBy('type')
                    ->get()
                    ->pluck('count', 'type')
                    ->toArray(),
                'recent_requests' => AIRequest::with('user')
                    ->latest()
                    ->take(10)
                    ->get(),
                'generated_content' => AIGeneratedContent::count(),
                'published_content' => AIGeneratedContent::published()->count(),
            ];

            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);
        } catch (\Exception $e) {
            Log::error('AI Usage Stats Error', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to retrieve usage statistics',
            ], 500);
        }
    }

    /**
     * Get user's AI history
     */
    public function getHistory(Request $request): JsonResponse
    {
        $request->validate([
            'type' => 'nullable|string',
            'limit' => 'nullable|integer|min:1|max:100',
        ]);

        try {
            $query = AIRequest::where('user_id', Auth::id())
                ->with(['generatedContent'])
                ->latest();

            if ($request->type) {
                $query->byType($request->type);
            }

            $requests = $query->paginate($request->limit ?? 20);

            return response()->json([
                'success' => true,
                'data' => $requests,
            ]);
        } catch (\Exception $e) {
            Log::error('AI History Error', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to retrieve history',
            ], 500);
        }
    }
}
