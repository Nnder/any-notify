<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'period_from' => ['required', 'date'],
            'period_to' => ['required', 'date', 'after_or_equal:period_from'],
        ];
    }

    public function periodFrom(): Carbon
    {
        return Carbon::parse((string) $this->validated('period_from'));
    }

    public function periodTo(): Carbon
    {
        return Carbon::parse((string) $this->validated('period_to'));
    }
}
