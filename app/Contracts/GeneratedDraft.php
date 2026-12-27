<?php

namespace App\Contracts;

use App\Models\CustomerRequest;
use App\Models\ResponseDraft;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final readonly class GeneratedDraft
{
    /**
     * @param  list<string>  $questions
     */
    public function __construct(
        public string $summary,
        public string $suggestedWorkType,
        public array $questions,
        public string $body,
    ) {}

    /**
     * @return array{summary: string, suggested_work_type: string, questions: list<string>, body: string}
     */
    public function validatedAttributes(): array
    {
        $attributes = Validator::make([
            'summary' => $this->summary,
            'suggested_work_type' => $this->suggestedWorkType,
            'questions' => $this->questions,
            'body' => $this->body,
        ], [
            'summary' => [...ResponseDraft::TEXT_RULES, 'max:500'],
            'suggested_work_type' => ['required', 'string', Rule::in(array_keys(CustomerRequest::WORK_TYPES))],
            'questions' => ['required', 'array', 'list', 'max:6'],
            'questions.*' => [...ResponseDraft::TEXT_RULES, 'max:300'],
            'body' => [...ResponseDraft::TEXT_RULES, 'max:'.ResponseDraft::MAX_BODY_LENGTH],
        ])->validate();

        $attributes['body'] = ResponseDraft::normalizeBody($attributes['body']);

        return $attributes;
    }
}
