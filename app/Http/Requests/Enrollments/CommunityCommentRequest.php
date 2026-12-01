<?php

namespace App\Http\Requests\Enrollments;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Comentário no mural da matéria ou na conversa de uma atividade. Basta poder
 * ver a matrícula: comentar não altera a turma.
 */
class CommunityCommentRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('view', $this->route('enrollment'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'body' => __('comentário'),
        ];
    }
}
