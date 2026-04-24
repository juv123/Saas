<?php

namespace App\Livewire;

use App\Models\AIGeneratedContent;
use App\Models\AIRequest;
use App\Services\AIService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Validate;
use Livewire\Component;

class AIAssistant extends Component
{
    #[Validate('required|string|max:4000')]
    public string $prompt = '';

    #[Validate('nullable|string|max:500')]
    public string $topic = '';

    public string $content = '';

    public string $contentType = 'text_generation';

    public array $suggestions = [];

    public array $history = [];

    public bool $isLoading = false;

    public string $response = '';

    public array $generatedContent = [];

    public string $activeTab = 'generate';

    protected AIService $aiService;

    public function boot(AIService $aiService): void
    {
        $this->aiService = $aiService;
    }

    public function mount(): void
    {
        $this->loadHistory();
    }

    public function loadHistory(): void
    {
        $this->history = AIRequest::where('user_id', Auth::id())
            ->with(['generatedContent'])
            ->latest()
            ->take(10)
            ->get()
            ->toArray();
    }

    public function generateText(): void
    {
        $this->validate(['prompt' => 'required|string|max:4000']);

        if (! $this->aiService->isAvailable()) {
            $this->addError('prompt', 'AI service is not available. Please configure API key.');

            return;
        }

        $this->isLoading = true;

        try {
            $response = $this->aiService->generateText($this->prompt);

            if ($response['success']) {
                $this->response = (string) data_get($response, 'data.choices.0.message.content', '');

                AIRequest::create([
                    'user_id' => Auth::id(),
                    'type' => 'text_generation',
                    'prompt' => $this->prompt,
                    'response' => $response['data'],
                    'tokens_used' => (int) data_get($response, 'data.usage.total_tokens', 0),
                    'model_used' => config('services.openai.model', 'gpt-4o-mini'),
                    'status' => 'success',
                ]);

                $this->loadHistory();
                $this->dispatch('ai-generated', response: $this->response);
            } else {
                $message = match (true) {
                    ! empty($response['rate_limited']) => 'Please wait '.max(1, (int) ($response['retry_after'] ?? 60)).' second(s), then try again.',
                    ! empty($response['auth_error']) => 'Invalid API key. Check OPENAI_API_KEY in .env.',
                    ! empty($response['quota_exceeded']) => 'OpenAI quota exceeded. Check billing on your OpenAI account.',
                    default => (string) ($response['error'] ?? 'Failed to generate text'),
                };
                $this->addError('prompt', $message);
            }
        } catch (\Exception $e) {
            $this->addError('prompt', 'An unexpected error occurred: '.$e->getMessage());
        } finally {
            $this->isLoading = false;
        }
    }

    public function generatePostSuggestions(): void
    {
        $this->validate(['topic' => 'required|string|max:500']);

        if (! $this->aiService->isAvailable()) {
            $this->addError('topic', 'AI service is not available.');

            return;
        }

        $this->isLoading = true;

        try {
            $response = $this->aiService->generatePostSuggestions($this->topic, 'blog');

            if ($response['success']) {
                $this->suggestions = $response['suggestions'];

                // Store generated content
                foreach ($response['suggestions'] as $suggestion) {
                    AIGeneratedContent::create([
                        'user_id' => Auth::id(),
                        'content_type' => 'post_suggestion',
                        'title' => $suggestion['title'] ?? 'Untitled',
                        'content' => $suggestion['description'] ?? '',
                        'tags' => $suggestion['tags'] ?? [],
                        'metadata' => ['topic' => $this->topic],
                    ]);
                }

                $this->loadHistory();
                $this->dispatch('suggestions-generated', suggestions: $this->suggestions);
            } else {
                $message = match (true) {
                    ! empty($response['rate_limited']) => 'Please wait '.max(1, (int) ($response['retry_after'] ?? 60)).' second(s), then try again.',
                    default => (string) ($response['error'] ?? 'Failed to generate suggestions'),
                };
                $this->addError('topic', $message);
            }
        } catch (\Exception $e) {
            $this->addError('topic', 'Failed to generate suggestions: '.$e->getMessage());
        } finally {
            $this->isLoading = false;
        }
    }

    public function analyzeSentiment(): void
    {
        $this->validate(['content' => 'required|string|max:2000']);

        if (! $this->aiService->isAvailable()) {
            $this->addError('content', 'AI service is not available.');

            return;
        }

        $this->isLoading = true;

        try {
            $response = $this->aiService->analyzeSentiment($this->content);

            if ($response['success']) {
                $this->dispatch('sentiment-analyzed', analysis: $response['analysis']);
            } else {
                $this->addError('content', $response['error']);
            }
        } catch (\Exception $e) {
            $this->addError('content', 'Failed to analyze sentiment');
        } finally {
            $this->isLoading = false;
        }
    }

    public function summarizeContent(): void
    {
        $this->validate(['content' => 'required|string|max:10000']);

        if (! $this->aiService->isAvailable()) {
            $this->addError('content', 'AI service is not available.');

            return;
        }

        $this->isLoading = true;

        try {
            $response = $this->aiService->summarizeContent($this->content);

            if ($response['success']) {
                $summary = $response['data']['choices'][0]['message']['content'];
                $this->dispatch('content-summarized', summary: $summary);
            } else {
                $this->addError('content', $response['error']);
            }
        } catch (\Exception $e) {
            $this->addError('content', 'Failed to summarize content');
        } finally {
            $this->isLoading = false;
        }
    }

    public function generateSEOMetadata(): void
    {
        $this->validate([
            'title' => 'required|string|max:200',
            'content' => 'required|string|max:5000',
        ]);

        if (! $this->aiService->isAvailable()) {
            $this->addError('title', 'AI service is not available.');

            return;
        }

        $this->isLoading = true;

        try {
            $response = $this->aiService->generateSEOMetadata($this->title, $this->content);

            if ($response['success']) {
                $this->dispatch('seo-generated', metadata: $response['metadata']);
            } else {
                $this->addError('title', $response['error']);
            }
        } catch (\Exception $e) {
            $this->addError('title', 'Failed to generate SEO metadata');
        } finally {
            $this->isLoading = false;
        }
    }

    public function switchTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetErrorBag();
        $this->reset(['prompt', 'topic', 'content', 'response', 'suggestions']);
    }

    public function useSuggestion(array $suggestion): void
    {
        $this->dispatch('use-suggestion', suggestion: $suggestion);
    }

    public function deleteFromHistory(int $requestId): void
    {
        $request = AIRequest::where('user_id', Auth::id())->find($requestId);

        if ($request) {
            $request->delete();
            $this->loadHistory();
            $this->dispatch('history-updated');
        }
    }

    public function clearAll(): void
    {
        $this->reset(['prompt', 'topic', 'content', 'response', 'suggestions']);
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.ai-assistant');
    }
}
