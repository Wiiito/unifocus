<?php

namespace App\Http\Requests;

use App\Enums\NotificationCategory;
use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Checkbox desmarcado não é enviado: a ausência da categoria vale como desligada.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'categories' => ['nullable', 'array'],
            'categories.*' => ['boolean'],
        ];
    }

    /**
     * @return array<string, bool> categoria => ligada
     */
    public function preferences(): array
    {
        $checked = $this->validated('categories') ?? [];

        return collect(NotificationCategory::cases())
            ->mapWithKeys(fn (NotificationCategory $category): array => [
                $category->value => (bool) ($checked[$category->value] ?? false),
            ])
            ->all();
    }
}
