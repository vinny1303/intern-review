<?php

namespace App\Models;

use Database\Factories\MilestoneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Eine Etappe aus dem Kurzbogen (08, S. 6 f.), z. B. „S1 HTML-Tutorial durchgearbeitet“.
 *
 * Stammdaten je Zielgruppe, wie die Kriterien. Wann ein Praktikant sie erreicht hat, steht an seiner Bewertung
 * (Evaluation::milestones, Tabelle evaluation_milestone).
 */
#[Fillable(['internship_type_id', 'code', 'name', 'sort_order'])]
class Milestone extends Model
{
    /** @use HasFactory<MilestoneFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * Die Zielgruppe, für die diese Etappe gilt.
     *
     * @return BelongsTo<InternshipType, $this>
     */
    public function internshipType(): BelongsTo
    {
        return $this->belongsTo(InternshipType::class);
    }
}
