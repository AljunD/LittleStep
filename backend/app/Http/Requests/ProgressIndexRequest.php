<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class ProgressIndexRequest extends IndexSearchRequest
{
    /** Status filter values (the dashboard's record cards link here). */
    public const STATUS_LABELS = [
        'completed' => 'Completed',
        'unfinished' => 'Unfinished',
    ];

    public function rules(): array
    {
        return parent::rules() + [
            'status' => ['nullable', Rule::in(array_keys(self::STATUS_LABELS))],
        ];
    }

    public function recordStatus(): ?string
    {
        return $this->validated('status');
    }
}
