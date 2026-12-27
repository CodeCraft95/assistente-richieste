<?php

namespace App\Models;

use Database\Factories\ResponseDraftFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['summary', 'suggested_work_type', 'questions', 'body'])]
class ResponseDraft extends Model
{
    /** @use HasFactory<ResponseDraftFactory> */
    use HasFactory;

    public const MAX_BODY_LENGTH = 5000;

    public const TEXT_RULES = ['bail', 'required', 'string', 'regex:/[^\s\p{C}]/u'];

    public static function normalizeBody(string $body): string
    {
        return trim(str_replace(["\r\n", "\r"], "\n", $body));
    }

    /** @return BelongsTo<CustomerRequest, $this> */
    public function customerRequest(): BelongsTo
    {
        return $this->belongsTo(CustomerRequest::class);
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return array{questions: string, version: string, approved_at: string} */
    protected function casts(): array
    {
        return ['questions' => 'array', 'version' => 'integer', 'approved_at' => 'datetime'];
    }
}
