<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class AIGeneratedContent extends Model
{
    use HasFactory;

    protected $table = 'ai_generated_contents';

    protected $fillable = [
        'user_id',
        'ai_request_id',
        'content_type',
        'title',
        'content',
        'summary',
        'tags',
        'metadata',
        'published_at',
        'is_published',
    ];

    protected $casts = [
        'tags' => 'array',
        'metadata' => 'array',
        'published_at' => 'datetime',
        'is_published' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function aiRequest(): BelongsTo
    {
        return $this->belongsTo(AIRequest::class);
    }

    public function posts(): MorphToMany
    {
        return $this->morphToMany(Post::class, 'contentable');
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    public function scopeDraft($query)
    {
        return $query->where('is_published', false);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('content_type', $type);
    }

    public function publish()
    {
        $this->update([
            'is_published' => true,
            'published_at' => now(),
        ]);
    }

    public function unpublish()
    {
        $this->update([
            'is_published' => false,
            'published_at' => null,
        ]);
    }
}
