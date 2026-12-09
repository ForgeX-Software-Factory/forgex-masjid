<?php

namespace App\Models;

use App\Modules\Competitions\Domain\QuestionType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompetitionQuestion extends Model
{
    use HasUuids;

    protected $fillable = [
        'question_text',
        'question_type',
        'points',
        'display_order',
        'explanation',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'decimal:2',
            'display_order' => 'integer',
        ];
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class, 'question_id')->orderBy('display_order');
    }

    public function type(): QuestionType
    {
        return QuestionType::from($this->question_type);
    }

    public function correctOptionId(): ?string
    {
        return $this->options->firstWhere('is_correct', true)?->getKey();
    }
}
