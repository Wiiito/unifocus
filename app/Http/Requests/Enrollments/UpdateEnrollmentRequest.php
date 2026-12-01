<?php

namespace App\Http\Requests\Enrollments;

use App\Actions\Enrollments\UpdateEnrollment;
use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\Subject;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateEnrollmentRequest extends ClassGroupSettingsRequest
{
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->enrollment());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $classGroupRules = $this->classGroupRules();

        if (! $this->enrollment()->classGroup->is_personal) {
            $classGroupRules = Arr::only($classGroupRules, [
                ...UpdateEnrollment::SHARED_CLASS_GROUP_ATTRIBUTES,
                'schedule.*.weekday', 'schedule.*.start', 'schedule.*.end',
            ]);
        }

        return [
            ...$classGroupRules,
            'status' => ['required', Rule::enum(EnrollmentStatus::class)],
        ];
    }

    protected function subject(): ?Subject
    {
        return $this->enrollment()->classGroup->subject;
    }

    private function enrollment(): Enrollment
    {
        return $this->route('enrollment');
    }
}
