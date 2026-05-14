<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Reciter;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CoreDataService
{
    public function loadDashboardSnapshot(): array
    {
        $branches = Branch::query()->orderBy('created_at')->get();
        $students = Student::query()->with(['branch', 'parts'])->orderBy('created_at')->get();
        $reciters = Reciter::query()->with(['user', 'branch', 'students'])->orderBy('created_at')->get();
        $courses = DB::table('courses')->orderBy('sort_order')->orderBy('created_at')->get();
        $questions = DB::table('course_questions')->orderBy('sort_order')->get()->groupBy('course_id');
        $submissions = DB::table('course_submissions')->orderByDesc('submitted_at')->get();
        $submissionAnswers = DB::table('course_submission_answers')->get()->groupBy('submission_id');
        $attendance = DB::table('course_attendance')->orderByDesc('created_at')->get();
        $taskTemplates = DB::table('task_templates')->orderByDesc('created_at')->get();
        $notifications = DB::table('notifications')->orderByDesc('created_at')->get();
        $activityLogs = DB::table('activity_logs')->orderByDesc('created_at')->limit(200)->get();
        $satisfactionQuestions = DB::table('satisfaction_questions')->orderBy('sort_order')->get();
        $satisfactionResponses = DB::table('satisfaction_responses')->orderByDesc('submitted_at')->get();
        $finalExamQuestions = DB::table('final_exam_questions')->orderBy('sort_order')->get();
        $finalExamSubmissions = DB::table('final_exam_submissions')->orderByDesc('submitted_at')->get();
        $finalExamAnswers = DB::table('final_exam_submission_answers')->get()->groupBy('submission_id');
        $finalExamSettings = DB::table('final_exam_settings')->get()->keyBy('branch_code');
        $rolePermissions = DB::table('role_permissions')->get();

        $questionsByCourse = $questions->map(fn (Collection $items) => [
            'pre' => $this->normalizeCourseQuestions($items->where('assessment_type', 'pre')),
            'post' => $this->normalizeCourseQuestions($items->where('assessment_type', 'post')),
            'tasks' => $this->normalizeCourseQuestions($items->where('assessment_type', 'tasks')),
        ]);

        return [
            'roles' => [
                ['id' => 'admin', 'label' => 'مدير عام'],
                ['id' => 'male_manager', 'label' => 'مشرف'],
                ['id' => 'female_manager', 'label' => 'مشرفة'],
                ['id' => 'student', 'label' => 'طالب'],
                ['id' => 'reciter', 'label' => 'مقرئ'],
                ['id' => 'trainee', 'label' => 'متدرب (معلم)'],
            ],
            'branches' => $branches->map(fn (Branch $branch) => [
                'id' => $branch->code,
                'label' => $branch->name,
            ])->values()->all(),
            'students' => $students->map(fn (Student $student) => [
                'id' => $student->id,
                'name' => $student->full_name,
                'loginId' => $student->login_code,
                'branchId' => $student->branch?->code ?? 'male',
                'note' => $student->note,
                'isCertified' => $student->is_certified,
                'completedParts' => $student->parts->pluck('part_number')->sort()->values()->all(),
                'createdAt' => optional($student->created_at)->toISOString() ?? now()->toISOString(),
            ])->values()->all(),
            'reciters' => $reciters->map(fn (Reciter $reciter) => [
                'id' => $reciter->id,
                'name' => $reciter->full_name ?: ($reciter->user?->full_name ?? ''),
                'loginCode' => $reciter->user?->login_code ?? '',
                'branchId' => $reciter->branch?->code ?? 'male',
                'studentIds' => $reciter->students->pluck('id')->values()->all(),
            ])->values()->all(),
            'courses' => collect($courses)->map(function ($course) use ($questionsByCourse) {
                $courseQuestions = $questionsByCourse->get($course->id, ['pre' => [], 'post' => [], 'tasks' => []]);

                return [
                    'id' => $course->id,
                    'title' => $course->title,
                    'entityType' => $course->entity_type === 'task' ? 'task' : 'course',
                    'isActive' => (bool) $course->is_active,
                    'isPreEnabled' => (bool) $course->is_pre_enabled,
                    'isPostEnabled' => (bool) $course->is_post_enabled,
                    'isTasksEnabled' => (bool) $course->is_tasks_enabled,
                    'branchAvailability' => [
                        'male' => [
                            'pre' => (bool) $course->male_pre_enabled,
                            'post' => (bool) $course->male_post_enabled,
                            'tasks' => (bool) $course->male_tasks_enabled,
                        ],
                        'female' => [
                            'pre' => (bool) $course->female_pre_enabled,
                            'post' => (bool) $course->female_post_enabled,
                            'tasks' => (bool) $course->female_tasks_enabled,
                        ],
                    ],
                    'assessmentWindows' => $this->decodeJsonObject($course->assessment_windows, ['global' => [], 'male' => [], 'female' => []]),
                    'assessmentNotificationTemplates' => $this->decodeJsonObject($course->assessment_notification_templates, ['pre' => '', 'post' => '', 'tasks' => '']),
                    'taskMode' => $course->task_mode,
                    'taskTemplateId' => $course->task_template_id ?? '',
                    'taskTemplateName' => $course->task_template_name ?? '',
                    'taskTemplateContent' => $course->task_template_content ?? '',
                    'youtubeUrl' => $course->youtube_url ?? '',
                    'sortOrder' => (int) $course->sort_order,
                    'preQuestions' => $courseQuestions['pre'],
                    'postQuestions' => $courseQuestions['post'],
                    'taskQuestions' => $courseQuestions['tasks'],
                    'createdAt' => (string) $course->created_at,
                ];
            })->values()->all(),
            'taskTemplates' => collect($taskTemplates)->map(fn ($template) => [
                'id' => $template->id,
                'name' => $template->name,
                'content' => $template->content ?? '',
                'createdAt' => (string) $template->created_at,
            ])->values()->all(),
            'submissions' => collect($submissions)->map(function ($submission) use ($submissionAnswers) {
                return [
                    'id' => $submission->id,
                    'courseId' => $submission->course_id,
                    'assessmentType' => $submission->assessment_type,
                    'studentName' => $submission->student_name,
                    'loginId' => $submission->login_code,
                    'manualScore' => $submission->manual_score !== null ? (float) $submission->manual_score : null,
                    'answers' => collect($submissionAnswers->get($submission->id, []))->map(fn ($answer) => [
                        'questionId' => $answer->question_id,
                        'value' => $answer->answer_text ?? '',
                        'fileName' => $answer->file_name,
                        'fileType' => $answer->file_type,
                        'fileDataUrl' => $answer->file_data_url,
                    ])->values()->all(),
                    'submittedAt' => (string) $submission->submitted_at,
                ];
            })->values()->all(),
            'attendance' => collect($attendance)->map(fn ($item) => [
                'id' => $item->id,
                'courseId' => $item->course_id,
                'studentName' => $item->student_name,
                'loginId' => $item->login_code,
                'source' => $item->source === 'manual' ? 'manual' : 'post-test',
                'createdAt' => (string) $item->created_at,
            ])->values()->all(),
            'notifications' => collect($notifications)->map(fn ($item) => [
                'id' => $item->id,
                'title' => $item->title,
                'message' => $item->message,
                'targetBranchId' => $item->target_branch_code,
                'targetLoginIds' => $this->decodeJsonArray($item->target_login_ids),
                'createdAt' => (string) $item->created_at,
                'createdByRole' => $item->created_by_role,
                'createdByName' => $item->created_by_name,
            ])->values()->all(),
            'activityLogs' => collect($activityLogs)->map(fn ($item) => [
                'id' => $item->id,
                'action' => $item->action,
                'target' => $item->target_name,
                'status' => $item->status,
                'details' => $item->details,
                'actorName' => $item->actor_name,
                'actorRole' => $item->actor_role,
                'createdAt' => (string) $item->created_at,
            ])->values()->all(),
            'satisfactionQuestions' => collect($satisfactionQuestions)->map(fn ($item) => [
                'id' => $item->id,
                'courseId' => $item->course_id ?? '',
                'prompt' => $item->prompt,
                'type' => $item->type === 'text' ? 'text' : 'rating',
                'isRequired' => (bool) $item->is_required,
                'sortOrder' => (int) $item->sort_order,
                'createdAt' => (string) $item->created_at,
            ])->values()->all(),
            'satisfactionResponses' => collect($satisfactionResponses)->map(fn ($item) => [
                'id' => $item->id,
                'courseId' => $item->course_id,
                'questionId' => $item->question_id,
                'loginCode' => $item->login_code,
                'studentName' => $item->student_name,
                'ratingValue' => $item->rating_value !== null ? (int) $item->rating_value : null,
                'textValue' => $item->text_value ?? '',
                'submittedAt' => (string) $item->submitted_at,
            ])->values()->all(),
            'finalExamQuestions' => collect($finalExamQuestions)->map(fn ($item) => [
                'id' => $item->id,
                'branchCode' => $item->branch_code,
                'type' => $this->mapQuestionType($item->question_type, $item->options),
                'prompt' => $item->prompt,
                'options' => $this->decodeJsonArray($item->options),
                'allowFile' => (bool) $item->allow_file,
                'points' => (int) $item->points,
                'correctAnswer' => $item->correct_answer ?? '',
                'attachmentName' => $item->attachment_name ?? '',
                'attachmentType' => $item->attachment_type ?? '',
                'attachmentDataUrl' => $item->attachment_data_url ?? '',
                'sortOrder' => (int) $item->sort_order,
                'createdAt' => (string) $item->created_at,
            ])->values()->all(),
            'finalExamSubmissions' => collect($finalExamSubmissions)->map(function ($item) use ($finalExamAnswers) {
                return [
                    'id' => $item->id,
                    'branchCode' => $item->branch_code,
                    'studentName' => $item->student_name,
                    'loginCode' => $item->login_code,
                    'manualScore' => $item->manual_score !== null ? (float) $item->manual_score : null,
                    'answers' => collect($finalExamAnswers->get($item->id, []))->map(fn ($answer) => [
                        'questionId' => $answer->question_id,
                        'value' => $answer->answer_text ?? '',
                        'fileName' => $answer->file_name,
                        'fileType' => $answer->file_type,
                        'fileDataUrl' => $answer->file_data_url,
                    ])->values()->all(),
                    'submittedAt' => (string) $item->submitted_at,
                ];
            })->values()->all(),
            'finalExamSettings' => [
                'male' => $this->normalizeFinalExamSetting($finalExamSettings->get('male')),
                'female' => $this->normalizeFinalExamSetting($finalExamSettings->get('female')),
            ],
            'rolePermissions' => $rolePermissions
                ->groupBy('role')
                ->map(fn (Collection $items) => $items->mapWithKeys(fn ($item) => [$item->permission_key => (bool) $item->is_enabled])->all())
                ->all(),
        ];
    }

    public function listDashboardAccounts(): array
    {
        return User::query()
            ->whereIn('role', ['admin', 'male_manager', 'female_manager'])
            ->orderBy('created_at')
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->full_name,
                'loginCode' => $user->login_code ?? '',
                'role' => $user->role,
            ])
            ->all();
    }

    public function createDashboardAccount(string $name, string $loginCode, string $role): User
    {
        $name = trim($name);
        $loginCode = trim($loginCode);

        if ($name === '' || $loginCode === '') {
            throw ValidationException::withMessages(['login_code' => 'أدخل الاسم ورقم الدخول.']);
        }

        if (! in_array($role, ['admin', 'male_manager', 'female_manager'], true)) {
            throw ValidationException::withMessages(['role' => 'نوع الحساب الإشرافي غير صالح.']);
        }

        if (User::query()->where('login_code', $loginCode)->exists()) {
            throw ValidationException::withMessages(['login_code' => 'رقم الدخول مستخدم مسبقًا.']);
        }

        return User::query()->create([
            'full_name' => $name,
            'role' => $role,
            'login_code' => $loginCode,
            'password' => Hash::make($loginCode),
        ]);
    }

    public function deleteDashboardAccount(string $accountId): void
    {
        User::query()
            ->whereKey($accountId)
            ->whereIn('role', ['admin', 'male_manager', 'female_manager'])
            ->delete();
    }

    public function createStudent(string $name, string $loginCode, string $branchCode, string $note = ''): Student
    {
        $name = trim($name);
        $loginCode = trim($loginCode);
        $branch = $this->resolveBranchByCode($branchCode);

        if ($name === '' || $loginCode === '') {
            throw ValidationException::withMessages(['login_code' => 'أدخل اسم الطالب والفرع ورقم الدخول.']);
        }

        if (Student::query()->where('login_code', $loginCode)->exists()) {
            throw ValidationException::withMessages(['login_code' => 'رقم الدخول مستخدم مسبقًا.']);
        }

        return Student::query()->create([
            'full_name' => $name,
            'login_code' => $loginCode,
            'branch_id' => $branch->id,
            'note' => $note,
            'is_certified' => false,
        ]);
    }

    public function createCourse(string $title, bool $isActive, array $options = []): array
    {
        $title = trim($title);
        $entityType = ($options['entityType'] ?? 'course') === 'task' ? 'task' : 'course';
        $taskMode = $entityType === 'task' ? (($options['taskMode'] ?? 'questions') === 'document' ? 'document' : 'questions') : null;

        if ($title === '') {
            throw ValidationException::withMessages(['title' => 'اسم الدورة مطلوب.']);
        }

        $courseId = (string) str()->uuid();
        $createdAt = now();

        DB::transaction(function () use ($courseId, $createdAt, $title, $isActive, $entityType, $taskMode, $options): void {
            if ($isActive && $entityType !== 'task') {
                DB::table('courses')->update(['is_active' => false]);
            }

            DB::table('courses')->insert([
                'id' => $courseId,
                'title' => $title,
                'entity_type' => $entityType,
                'task_mode' => $taskMode,
                'task_template_id' => ($options['taskTemplateId'] ?? '') !== '' ? $options['taskTemplateId'] : null,
                'task_template_name' => $options['taskTemplateName'] ?? '',
                'task_template_content' => $options['taskTemplateContent'] ?? '',
                'youtube_url' => $options['youtubeUrl'] ?? '',
                'is_active' => $entityType === 'task' ? false : $isActive,
                'is_pre_enabled' => true,
                'is_post_enabled' => true,
                'is_tasks_enabled' => false,
                'male_pre_enabled' => true,
                'female_pre_enabled' => true,
                'male_post_enabled' => true,
                'female_post_enabled' => true,
                'male_tasks_enabled' => true,
                'female_tasks_enabled' => true,
                'assessment_windows' => json_encode(['global' => [], 'male' => [], 'female' => []], JSON_UNESCAPED_UNICODE),
                'assessment_notification_templates' => json_encode(['pre' => '', 'post' => '', 'tasks' => ''], JSON_UNESCAPED_UNICODE),
                'sort_order' => (int) DB::table('courses')->count(),
                'created_at' => $createdAt,
            ]);
        });

        $course = DB::table('courses')->where('id', $courseId)->first();

        return $this->mapCourseRow($course, ['pre' => [], 'post' => [], 'tasks' => []]);
    }

    public function updateCourse(string $courseId, array $updates): void
    {
        $course = DB::table('courses')->where('id', $courseId)->first();

        if (! $course) {
            throw ValidationException::withMessages(['courseId' => 'الدورة المحددة غير موجودة.']);
        }

        $payload = [];

        if (array_key_exists('title', $updates)) {
            $payload['title'] = trim((string) $updates['title']);
        }

        if (array_key_exists('entityType', $updates)) {
            $payload['entity_type'] = $updates['entityType'] === 'task' ? 'task' : 'course';
        }

        if (array_key_exists('isActive', $updates)) {
            $payload['is_active'] = (bool) $updates['isActive'];
        }

        if (array_key_exists('isPreEnabled', $updates)) {
            $payload['is_pre_enabled'] = (bool) $updates['isPreEnabled'];
        }

        if (array_key_exists('isPostEnabled', $updates)) {
            $payload['is_post_enabled'] = (bool) $updates['isPostEnabled'];
        }

        if (array_key_exists('isTasksEnabled', $updates)) {
            $payload['is_tasks_enabled'] = (bool) $updates['isTasksEnabled'];
        }

        if (isset($updates['branchAvailability']) && is_array($updates['branchAvailability'])) {
            $payload['male_pre_enabled'] = (bool) data_get($updates, 'branchAvailability.male.pre', true);
            $payload['female_pre_enabled'] = (bool) data_get($updates, 'branchAvailability.female.pre', true);
            $payload['male_post_enabled'] = (bool) data_get($updates, 'branchAvailability.male.post', true);
            $payload['female_post_enabled'] = (bool) data_get($updates, 'branchAvailability.female.post', true);
            $payload['male_tasks_enabled'] = (bool) data_get($updates, 'branchAvailability.male.tasks', true);
            $payload['female_tasks_enabled'] = (bool) data_get($updates, 'branchAvailability.female.tasks', true);
        }

        if (array_key_exists('assessmentWindows', $updates)) {
            $payload['assessment_windows'] = json_encode($updates['assessmentWindows'], JSON_UNESCAPED_UNICODE);
        }

        if (array_key_exists('assessmentNotificationTemplates', $updates)) {
            $payload['assessment_notification_templates'] = json_encode($updates['assessmentNotificationTemplates'], JSON_UNESCAPED_UNICODE);
        }

        if (array_key_exists('taskMode', $updates)) {
            $payload['task_mode'] = $updates['taskMode'];
        }

        if (array_key_exists('taskTemplateId', $updates)) {
            $payload['task_template_id'] = (($updates['taskTemplateId'] ?? '') !== '') ? $updates['taskTemplateId'] : null;
        }

        if (array_key_exists('taskTemplateName', $updates)) {
            $payload['task_template_name'] = (string) $updates['taskTemplateName'];
        }

        if (array_key_exists('taskTemplateContent', $updates)) {
            $payload['task_template_content'] = (string) $updates['taskTemplateContent'];
        }

        if (array_key_exists('youtubeUrl', $updates)) {
            $payload['youtube_url'] = (string) $updates['youtubeUrl'];
        }

        if ($payload !== []) {
            DB::table('courses')->where('id', $courseId)->update($payload);
        }
    }

    public function deleteCourse(string $courseId): void
    {
        DB::table('courses')->where('id', $courseId)->delete();
    }

    public function updateCoursesSortOrder(array $orderedIds): void
    {
        DB::transaction(function () use ($orderedIds): void {
            foreach (array_values($orderedIds) as $index => $id) {
                DB::table('courses')->where('id', $id)->update(['sort_order' => $index]);
            }
        });
    }

    public function activateCourse(string $courseId, ?array $settings = null): void
    {
        if (! DB::table('courses')->where('id', $courseId)->exists()) {
            throw ValidationException::withMessages(['courseId' => 'الدورة المحددة غير موجودة.']);
        }

        DB::transaction(function () use ($courseId, $settings): void {
            DB::table('courses')->where('id', '!=', $courseId)->update(['is_active' => false]);

            $payload = ['is_active' => true];

            if ($settings !== null) {
                $payload['is_pre_enabled'] = (bool) ($settings['pre'] ?? false);
                $payload['is_post_enabled'] = (bool) ($settings['post'] ?? false);
                $payload['is_tasks_enabled'] = (bool) ($settings['tasks'] ?? false);
            }

            DB::table('courses')->where('id', $courseId)->update($payload);
        });
    }

    public function deactivateAllCourses(): void
    {
        DB::table('courses')->update(['is_active' => false]);
    }

    public function addCourseQuestion(string $courseId, string $assessmentType, array $question): string
    {
        if (! in_array($assessmentType, ['pre', 'post', 'tasks'], true)) {
            throw ValidationException::withMessages(['assessmentType' => 'نوع التقييم غير صالح.']);
        }

        if (! DB::table('courses')->where('id', $courseId)->exists()) {
            throw ValidationException::withMessages(['courseId' => 'الدورة المحددة غير موجودة.']);
        }

        $questionId = (string) str()->uuid();
        $type = ($question['type'] ?? 'multiple') === 'truefalse' ? 'multiple' : ($question['type'] ?? 'multiple');
        $options = ($question['type'] ?? 'multiple') === 'truefalse' ? ['صح', 'خطأ'] : ($question['options'] ?? []);
        $sortOrder = (int) DB::table('course_questions')
            ->where('course_id', $courseId)
            ->where('assessment_type', $assessmentType)
            ->count();

        DB::table('course_questions')->insert([
            'id' => $questionId,
            'course_id' => $courseId,
            'assessment_type' => $assessmentType,
            'question_type' => $type,
            'prompt' => $question['prompt'],
            'options' => json_encode($options, JSON_UNESCAPED_UNICODE),
            'allow_file' => (bool) ($question['allowFile'] ?? false),
            'points' => (int) ($question['points'] ?? 1),
            'correct_answer' => $question['correctAnswer'] ?? '',
            'attachment_name' => $question['attachmentName'] ?? '',
            'attachment_type' => $question['attachmentType'] ?? '',
            'attachment_data_url' => $question['attachmentDataUrl'] ?? '',
            'sort_order' => $sortOrder,
            'created_at' => now(),
        ]);

        return $questionId;
    }

    public function deleteCourseQuestion(string $questionId): void
    {
        DB::table('course_questions')->where('id', $questionId)->delete();
    }

    public function bulkImportAssessments(string $courseId, string $assessmentType, array $submissions): array
    {
        if (! in_array($assessmentType, ['pre', 'post', 'tasks'], true)) {
            throw ValidationException::withMessages(['assessmentType' => 'نوع التقييم غير صالح.']);
        }

        if (! DB::table('courses')->where('id', $courseId)->exists()) {
            throw ValidationException::withMessages(['courseId' => 'الدورة المحددة غير موجودة.']);
        }

        if ($submissions === []) {
            return [];
        }

        $dedupedByLogin = [];
        foreach ($submissions as $submission) {
            $dedupedByLogin[$submission['loginId']] = $submission;
        }

        $normalizedSubmissions = array_values($dedupedByLogin);
        $loginIds = array_values(array_map(fn (array $submission) => $submission['loginId'], $normalizedSubmissions));
        $actionableSubmissions = array_values(array_filter($normalizedSubmissions, function (array $submission): bool {
            $hasManualScore = isset($submission['manualScore']) && is_numeric($submission['manualScore']) && (float) $submission['manualScore'] >= 0;
            $hasAnswers = collect($submission['answers'] ?? [])->contains(function (array $answer): bool {
                return ($answer['questionId'] ?? '') !== '__score_override__'
                    && (trim((string) ($answer['value'] ?? '')) !== '' || ! empty($answer['fileDataUrl']));
            });

            return $hasManualScore || $hasAnswers;
        }));

        return DB::transaction(function () use ($courseId, $assessmentType, $loginIds, $actionableSubmissions, $normalizedSubmissions): array {
            $existingIds = DB::table('course_submissions')
                ->where('course_id', $courseId)
                ->where('assessment_type', $assessmentType)
                ->whereIn('login_code', $loginIds)
                ->pluck('id')
                ->all();

            if ($existingIds !== []) {
                DB::table('course_submission_answers')->whereIn('submission_id', $existingIds)->delete();
                DB::table('course_submissions')
                    ->where('course_id', $courseId)
                    ->where('assessment_type', $assessmentType)
                    ->whereIn('login_code', $loginIds)
                    ->delete();
            }

            if ($actionableSubmissions === []) {
                return [];
            }

            $studentIdByLogin = Student::query()
                ->whereIn('login_code', array_map(fn (array $submission) => $submission['loginId'], $actionableSubmissions))
                ->pluck('id', 'login_code')
                ->all();

            $inserted = [];
            $answersToInsert = [];

            foreach ($actionableSubmissions as $submission) {
                $submissionId = (string) str()->uuid();
                $submittedAt = now();

                DB::table('course_submissions')->insert([
                    'id' => $submissionId,
                    'course_id' => $courseId,
                    'assessment_type' => $assessmentType,
                    'student_id' => $studentIdByLogin[$submission['loginId']] ?? null,
                    'student_name' => $submission['studentName'],
                    'login_code' => $submission['loginId'],
                    'manual_score' => isset($submission['manualScore']) && is_numeric($submission['manualScore']) ? (float) $submission['manualScore'] : null,
                    'submitted_at' => $submittedAt,
                ]);

                foreach (($submission['answers'] ?? []) as $answer) {
                    if (($answer['questionId'] ?? '') === '__score_override__') {
                        continue;
                    }

                    $answersToInsert[] = [
                        'id' => (string) str()->uuid(),
                        'submission_id' => $submissionId,
                        'question_id' => $answer['questionId'],
                        'answer_text' => $answer['value'] ?? null,
                        'file_name' => $answer['fileName'] ?? null,
                        'file_type' => $answer['fileType'] ?? null,
                        'file_data_url' => $answer['fileDataUrl'] ?? null,
                        'created_at' => now(),
                    ];
                }

                $inserted[] = [
                    'id' => $submissionId,
                    'submittedAt' => $submittedAt->toISOString(),
                    'loginId' => $submission['loginId'],
                ];
            }

            if ($answersToInsert !== []) {
                DB::table('course_submission_answers')->insert($answersToInsert);
            }

            return array_values(array_filter($inserted, function (array $row) use ($normalizedSubmissions): bool {
                return collect($normalizedSubmissions)->contains(fn (array $submission) => $submission['loginId'] === $row['loginId']);
            }));
        });
    }

    public function addSatisfactionQuestion(string $prompt, string $type, bool $isRequired): array
    {
        $prompt = trim($prompt);
        $type = $type === 'text' ? 'text' : 'rating';

        if ($prompt === '') {
            throw ValidationException::withMessages(['prompt' => 'نص السؤال مطلوب.']);
        }

        $targetCourses = DB::table('courses')
            ->where('is_post_enabled', true)
            ->orderBy('sort_order')
            ->get();

        if ($targetCourses->isEmpty()) {
            return [];
        }

        $createdAt = now();
        $rows = $targetCourses->map(function ($course) use ($prompt, $type, $isRequired, $createdAt) {
            return [
                'id' => (string) str()->uuid(),
                'course_id' => $course->id,
                'prompt' => $prompt,
                'type' => $type,
                'is_required' => $isRequired,
                'sort_order' => (int) DB::table('satisfaction_questions')->where('course_id', $course->id)->count(),
                'created_at' => $createdAt,
            ];
        })->all();

        DB::table('satisfaction_questions')->insert($rows);

        return array_map(fn (array $row) => [
            'id' => $row['id'],
            'courseId' => $row['course_id'],
            'createdAt' => $createdAt->toISOString(),
        ], $rows);
    }

    public function deleteSatisfactionQuestion(string $questionId): void
    {
        DB::table('satisfaction_questions')->where('id', $questionId)->delete();
    }

    public function submitSatisfactionResponses(array $responses): array
    {
        $rows = array_map(fn (array $response) => [
            'id' => (string) str()->uuid(),
            'course_id' => $response['courseId'],
            'question_id' => $response['questionId'],
            'login_code' => $response['loginCode'],
            'student_name' => $response['studentName'],
            'rating_value' => $response['ratingValue'],
            'text_value' => ($response['textValue'] ?? '') !== '' ? $response['textValue'] : null,
            'submitted_at' => now(),
        ], $responses);

        DB::table('satisfaction_responses')->upsert(
            $rows,
            ['course_id', 'question_id', 'login_code'],
            ['student_name', 'rating_value', 'text_value', 'submitted_at'],
        );

        return array_map(fn (array $row) => [
            'id' => (string) DB::table('satisfaction_responses')
                ->where('course_id', $row['course_id'])
                ->where('question_id', $row['question_id'])
                ->where('login_code', $row['login_code'])
                ->value('id'),
            'courseId' => $row['course_id'],
            'questionId' => $row['question_id'],
            'loginCode' => $row['login_code'],
        ], $rows);
    }

    public function addFinalExamQuestion(string $branchCode, array $question): array
    {
        $branchCode = $this->normalizeBranchCode($branchCode);
        $id = (string) str()->uuid();
        $createdAt = now();
        $type = ($question['type'] ?? 'multiple') === 'text' ? 'text' : 'multiple';
        $isTrueFalse = ($question['type'] ?? 'multiple') === 'truefalse';
        $sortOrder = (int) DB::table('final_exam_questions')->where('branch_code', $branchCode)->count();

        DB::table('final_exam_questions')->insert([
            'id' => $id,
            'branch_code' => $branchCode,
            'question_type' => $type,
            'prompt' => trim((string) $question['prompt']),
            'options' => json_encode($isTrueFalse ? ['صح', 'خطأ'] : ($question['options'] ?? []), JSON_UNESCAPED_UNICODE),
            'allow_file' => (bool) ($question['allowFile'] ?? false),
            'points' => (int) ($question['points'] ?? 1),
            'correct_answer' => $question['correctAnswer'] ?? '',
            'attachment_name' => '',
            'attachment_type' => '',
            'attachment_data_url' => '',
            'sort_order' => $sortOrder,
            'created_at' => $createdAt,
        ]);

        return ['id' => $id, 'createdAt' => $createdAt->toISOString()];
    }

    public function deleteFinalExamQuestion(string $questionId): void
    {
        DB::table('final_exam_questions')->where('id', $questionId)->delete();
    }

    public function updateFinalExamSetting(string $branchCode, bool $isEnabled, ?string $closesAt, ?string $notificationTemplate = null): void
    {
        $branchCode = $this->normalizeBranchCode($branchCode);

        DB::table('final_exam_settings')->updateOrInsert(
            ['branch_code' => $branchCode],
            [
                'is_enabled' => $isEnabled,
                'closes_at' => $closesAt,
                'notification_template' => $notificationTemplate ?? (string) DB::table('final_exam_settings')->where('branch_code', $branchCode)->value('notification_template'),
            ],
        );
    }

    public function updateFinalExamNotificationTemplate(string $branchCode, string $notificationTemplate): void
    {
        $branchCode = $this->normalizeBranchCode($branchCode);

        DB::table('final_exam_settings')->updateOrInsert(
            ['branch_code' => $branchCode],
            [
                'notification_template' => $notificationTemplate,
                'is_enabled' => (bool) DB::table('final_exam_settings')->where('branch_code', $branchCode)->value('is_enabled'),
                'closes_at' => DB::table('final_exam_settings')->where('branch_code', $branchCode)->value('closes_at'),
            ],
        );
    }

    public function submitFinalExam(array $submission): array
    {
        $branchCode = $this->normalizeBranchCode($submission['branchCode']);
        $loginCode = trim((string) $submission['loginCode']);

        if (DB::table('final_exam_submissions')->where('login_code', $loginCode)->exists()) {
            throw ValidationException::withMessages(['loginCode' => 'تم إرسال الاختبار النهائي مسبقًا.']);
        }

        $submissionId = (string) str()->uuid();
        $submittedAt = now();

        DB::transaction(function () use ($submissionId, $submittedAt, $branchCode, $submission, $loginCode): void {
            DB::table('final_exam_submissions')->insert([
                'id' => $submissionId,
                'branch_code' => $branchCode,
                'student_name' => $submission['studentName'],
                'login_code' => $loginCode,
                'submitted_at' => $submittedAt,
            ]);

            $answers = collect($submission['answers'] ?? [])
                ->filter(fn (array $answer) => ($answer['questionId'] ?? '') !== '__score_override__')
                ->map(fn (array $answer) => [
                    'id' => (string) str()->uuid(),
                    'submission_id' => $submissionId,
                    'question_id' => $answer['questionId'],
                    'answer_text' => $answer['value'] ?? null,
                    'file_name' => $answer['fileName'] ?? null,
                    'file_type' => $answer['fileType'] ?? null,
                    'file_data_url' => $answer['fileDataUrl'] ?? null,
                ])
                ->all();

            if ($answers !== []) {
                DB::table('final_exam_submission_answers')->insert($answers);
            }
        });

        return ['id' => $submissionId, 'submittedAt' => $submittedAt->toISOString()];
    }

    public function copyFinalExamQuestions(string $from, string $to, bool $move): void
    {
        $from = $this->normalizeBranchCode($from);
        $to = $this->normalizeBranchCode($to);

        $sourceQuestions = DB::table('final_exam_questions')
            ->where('branch_code', $from)
            ->orderBy('sort_order')
            ->get();

        if ($sourceQuestions->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($sourceQuestions, $from, $to, $move): void {
            DB::table('final_exam_questions')->where('branch_code', $to)->delete();

            DB::table('final_exam_questions')->insert($sourceQuestions->map(fn ($question) => [
                'id' => (string) str()->uuid(),
                'branch_code' => $to,
                'question_type' => $question->question_type,
                'prompt' => $question->prompt,
                'options' => $question->options,
                'allow_file' => $question->allow_file,
                'points' => $question->points,
                'correct_answer' => $question->correct_answer,
                'attachment_name' => $question->attachment_name,
                'attachment_type' => $question->attachment_type,
                'attachment_data_url' => $question->attachment_data_url,
                'sort_order' => $question->sort_order,
                'created_at' => now(),
            ])->all());

            if ($move) {
                DB::table('final_exam_questions')->where('branch_code', $from)->delete();
            }
        });
    }

    public function setFinalExamManualScore(string $submissionId, float|int|null $score): void
    {
        DB::table('final_exam_submissions')->where('id', $submissionId)->update(['manual_score' => $score]);
    }

    public function updateStudent(Student $student, array $updates): Student
    {
        $payload = [];

        if (array_key_exists('name', $updates)) {
            $payload['full_name'] = trim((string) $updates['name']);
        }

        if (array_key_exists('loginCode', $updates)) {
            $nextLoginCode = trim((string) $updates['loginCode']);
            $exists = Student::query()
                ->where('login_code', $nextLoginCode)
                ->whereKeyNot($student->getKey())
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages(['loginCode' => 'رقم الدخول مستخدم مسبقًا.']);
            }

            $payload['login_code'] = $nextLoginCode;
        }

        if (array_key_exists('note', $updates)) {
            $payload['note'] = (string) $updates['note'];
        }

        if (array_key_exists('isCertified', $updates)) {
            $payload['is_certified'] = (bool) $updates['isCertified'];
        }

        if (array_key_exists('branchId', $updates)) {
            $payload['branch_id'] = $this->resolveBranchByCode((string) $updates['branchId'])->id;
        }

        DB::transaction(function () use ($student, $payload, $updates): void {
            if ($payload !== []) {
                $student->fill($payload);
                $student->save();
            }

            if (array_key_exists('completedParts', $updates) && is_array($updates['completedParts'])) {
                $student->parts()->delete();

                $parts = collect($updates['completedParts'])
                    ->map(fn ($value) => (int) $value)
                    ->filter(fn (int $partNumber) => $partNumber >= 1 && $partNumber <= 30)
                    ->unique()
                    ->sort()
                    ->values();

                foreach ($parts as $partNumber) {
                    DB::table('student_parts')->insert([
                        'student_id' => $student->id,
                        'part_number' => $partNumber,
                        'marked_by_reciter_id' => null,
                        'marked_at' => now(),
                    ]);
                }
            }
        });

        return $student->fresh(['branch', 'parts']);
    }

    public function deleteStudent(Student $student): void
    {
        $student->delete();
    }

    public function saveReciter(?string $currentLoginCode, string $name, string $loginCode, string $branchCode, array $linkedStudentIds = []): Reciter
    {
        $name = trim($name);
        $loginCode = trim($loginCode);
        $currentLoginCode = trim((string) $currentLoginCode);
        $branch = $this->resolveBranchByCode($branchCode);

        if ($name === '' || $loginCode === '') {
            throw ValidationException::withMessages(['login_code' => 'أدخل اسم المقرئ والفرع ورقم الدخول.']);
        }

        return DB::transaction(function () use ($currentLoginCode, $name, $loginCode, $branch, $linkedStudentIds): Reciter {
            $currentUser = $currentLoginCode === ''
                ? null
                : User::query()->where('login_code', $currentLoginCode)->where('role', 'reciter')->first();

            $targetUser = User::query()->where('login_code', $loginCode)->where('role', 'reciter')->first();

            if ($targetUser && (! $currentUser || $targetUser->id !== $currentUser->id)) {
                throw ValidationException::withMessages(['login_code' => 'رقم دخول المقرئ مستخدم مسبقًا.']);
            }

            $user = $currentUser ?? $targetUser;

            if ($user) {
                $user->update([
                    'full_name' => $name,
                    'login_code' => $loginCode,
                    'role' => 'reciter',
                ]);
            } else {
                $user = User::query()->create([
                    'full_name' => $name,
                    'role' => 'reciter',
                    'login_code' => $loginCode,
                    'password' => Hash::make($loginCode),
                ]);
            }

            $reciter = Reciter::query()->firstOrNew(['user_id' => $user->id]);
            $reciter->fill([
                'full_name' => $name,
                'user_id' => $user->id,
                'branch_id' => $branch->id,
            ]);
            $reciter->save();

            $validatedStudentIds = Student::query()
                ->whereIn('id', $linkedStudentIds)
                ->pluck('id')
                ->all();

            $reciter->students()->sync($validatedStudentIds);

            return $reciter->fresh(['user', 'branch', 'students.branch', 'students.parts']);
        });
    }

    public function deleteReciterByLoginCode(string $loginCode): ?string
    {
        $loginCode = trim($loginCode);

        if ($loginCode === '') {
            return null;
        }

        return DB::transaction(function () use ($loginCode): ?string {
            $user = User::query()->where('login_code', $loginCode)->where('role', 'reciter')->first();

            if (! $user) {
                return null;
            }

            $reciter = Reciter::query()->where('user_id', $user->id)->first();
            $reciterId = $reciter?->id;

            if ($reciter) {
                $reciter->students()->detach();
                $reciter->delete();
            }

            $user->delete();

            return $reciterId;
        });
    }

    public function getReciterAccountByLoginCode(string $loginCode): ?array
    {
        $loginCode = trim($loginCode);

        if ($loginCode === '') {
            return null;
        }

        $user = User::query()->where('login_code', $loginCode)->where('role', 'reciter')->first();

        if (! $user) {
            return null;
        }

        $reciter = Reciter::query()
            ->with(['students.branch', 'students.parts'])
            ->where('user_id', $user->id)
            ->first();

        if (! $reciter) {
            return [
                'id' => $user->id,
                'name' => $user->full_name,
                'loginCode' => $user->login_code,
                'students' => [],
            ];
        }

        return [
            'id' => $reciter->id,
            'name' => $reciter->full_name ?: $user->full_name,
            'loginCode' => $user->login_code,
            'branchId' => $reciter->branch?->code,
            'students' => $reciter->students
                ->map(fn (Student $student) => [
                    'id' => $student->id,
                    'name' => $student->full_name,
                    'loginId' => $student->login_code,
                    'branchId' => $student->branch?->code ?? 'male',
                    'note' => $student->note,
                    'completedParts' => $student->parts->pluck('part_number')->sort()->values()->all(),
                ])
                ->sortBy([
                    fn (array $student) => -count($student['completedParts']),
                    fn (array $student) => $student['name'],
                ], options: SORT_REGULAR)
                ->values()
                ->all(),
        ];
    }

    public function getStudentAssignedReciterByLoginCode(string $loginCode): ?array
    {
        $loginCode = trim($loginCode);

        if ($loginCode === '') {
            return null;
        }

        $student = Student::query()
            ->with(['reciters.user'])
            ->where('login_code', $loginCode)
            ->first();

        if (! $student) {
            return null;
        }

        $reciter = $student->reciters->first();

        if (! $reciter) {
            return null;
        }

        return [
            'id' => $reciter->id,
            'name' => $reciter->full_name ?: ($reciter->user?->full_name ?? ''),
            'loginCode' => $reciter->user?->login_code ?? '',
        ];
    }

    public function transferStudentToReciter(string $studentId, string $targetReciterId): void
    {
        $studentId = trim($studentId);
        $targetReciterId = trim($targetReciterId);

        if ($studentId === '' || $targetReciterId === '') {
            throw ValidationException::withMessages(['studentId' => 'بيانات النقل غير مكتملة.']);
        }

        $student = Student::query()->find($studentId);
        $reciter = Reciter::query()->find($targetReciterId);

        if (! $student || ! $reciter) {
            throw ValidationException::withMessages(['studentId' => 'تعذر العثور على الطالب أو المقرئ المحدد.']);
        }

        DB::transaction(function () use ($student, $reciter): void {
            DB::table('reciter_students')->where('student_id', $student->id)->delete();

            DB::table('reciter_students')->insert([
                'reciter_id' => $reciter->id,
                'student_id' => $student->id,
                'created_at' => now(),
            ]);
        });
    }

    public function toggleStudentPart(string $studentId, string $reciterId, int $partNumber, bool $shouldMarkComplete): void
    {
        if ($partNumber < 1 || $partNumber > 30) {
            throw ValidationException::withMessages(['partNumber' => 'رقم الجزء غير صالح.']);
        }

        $student = Student::query()->find($studentId);
        $reciter = Reciter::query()->find($reciterId);

        if (! $student || ! $reciter) {
            throw ValidationException::withMessages(['studentId' => 'تعذر العثور على الطالب أو المقرئ المحدد.']);
        }

        if ($shouldMarkComplete) {
            DB::table('student_parts')->updateOrInsert(
                ['student_id' => $student->id, 'part_number' => $partNumber],
                ['marked_by_reciter_id' => $reciter->id, 'marked_at' => now()],
            );

            return;
        }

        DB::table('student_parts')
            ->where('student_id', $student->id)
            ->where('part_number', $partNumber)
            ->delete();
    }

    public function loadActivityLogs(): array
    {
        return DB::table('activity_logs')
            ->orderByDesc('created_at')
            ->limit(200)
            ->get()
            ->map(fn ($item) => [
                'id' => $item->id,
                'action' => $item->action,
                'target' => $item->target_name,
                'status' => $item->status,
                'details' => $item->details,
                'actorName' => $item->actor_name,
                'actorRole' => $item->actor_role,
                'createdAt' => (string) $item->created_at,
            ])
            ->all();
    }

    public function setManualAttendance(string $courseId, array $presentStudents): void
    {
        if (! DB::table('courses')->where('id', $courseId)->exists()) {
            throw ValidationException::withMessages(['courseId' => 'الدورة المحددة غير موجودة.']);
        }

        DB::transaction(function () use ($courseId, $presentStudents) {
            DB::table('course_attendance')
                ->where('course_id', $courseId)
                ->delete();

            if ($presentStudents === []) {
                return;
            }

            $rows = collect($presentStudents)
                ->map(fn (array $student) => [
                    'id' => (string) str()->uuid(),
                    'course_id' => $courseId,
                    'student_id' => $student['studentId'] ?: null,
                    'student_name' => $student['studentName'],
                    'login_code' => $student['loginId'],
                    'source' => 'manual',
                    'created_at' => now(),
                ])
                ->all();

            DB::table('course_attendance')->insert($rows);
        });
    }

    public function submitAssessment(string $courseId, string $assessmentType, array $submission): array
    {
        if (! in_array($assessmentType, ['pre', 'post', 'tasks'], true)) {
            throw ValidationException::withMessages(['assessmentType' => 'نوع التقييم غير صالح.']);
        }

        if (! DB::table('courses')->where('id', $courseId)->exists()) {
            throw ValidationException::withMessages(['courseId' => 'الدورة المحددة غير موجودة.']);
        }

        $loginId = trim($submission['loginId']);
        $studentName = trim($submission['studentName']);

        if ($loginId === '' || $studentName === '') {
            throw ValidationException::withMessages(['loginId' => 'بيانات الطالب غير مكتملة.']);
        }

        $alreadySubmitted = DB::table('course_submissions')
            ->where('course_id', $courseId)
            ->where('assessment_type', $assessmentType)
            ->where('login_code', $loginId)
            ->exists();

        if ($alreadySubmitted) {
            throw ValidationException::withMessages(['loginId' => 'تم إرسال هذا الاختبار مسبقًا، ولا يمكن إعادة الاختبار مرة أخرى.']);
        }

        $studentId = Student::query()
            ->where('login_code', $loginId)
            ->value('id');

        $submissionId = (string) str()->uuid();
        $submittedAt = now();

        DB::transaction(function () use ($submissionId, $submittedAt, $courseId, $assessmentType, $studentId, $studentName, $loginId, $submission) {
            DB::table('course_submissions')->insert([
                'id' => $submissionId,
                'course_id' => $courseId,
                'assessment_type' => $assessmentType,
                'student_id' => $studentId,
                'student_name' => $studentName,
                'login_code' => $loginId,
                'submitted_at' => $submittedAt,
            ]);

            $answers = collect($submission['answers'] ?? [])
                ->filter(fn (array $answer) => ($answer['questionId'] ?? '') !== '__score_override__')
                ->map(fn (array $answer) => [
                    'id' => (string) str()->uuid(),
                    'submission_id' => $submissionId,
                    'question_id' => $answer['questionId'],
                    'answer_text' => $answer['value'] ?? null,
                    'file_name' => $answer['fileName'] ?? null,
                    'file_type' => $answer['fileType'] ?? null,
                    'file_data_url' => $answer['fileDataUrl'] ?? null,
                    'created_at' => now(),
                ])
                ->all();

            if ($answers !== []) {
                DB::table('course_submission_answers')->insert($answers);
            }
        });

        return [
            'id' => $submissionId,
            'submittedAt' => $submittedAt->toISOString(),
        ];
    }

    public function addActivityLog(array $input): array
    {
        $id = (string) str()->uuid();

        DB::table('activity_logs')->insert([
            'id' => $id,
            'action' => $input['action'],
            'target_name' => $input['target'],
            'status' => $input['status'],
            'details' => $input['details'] ?? '',
            'actor_name' => $input['actorName'] ?? '',
            'actor_role' => $input['actorRole'] ?? '',
            'created_at' => now(),
        ]);

        return [
            'id' => $id,
            'action' => $input['action'],
            'target' => $input['target'],
            'status' => $input['status'],
            'details' => $input['details'] ?? '',
            'actorName' => $input['actorName'] ?? '',
            'actorRole' => $input['actorRole'] ?? '',
            'createdAt' => now()->toISOString(),
        ];
    }

    public function loadNotifications(): array
    {
        return DB::table('notifications')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($item) => [
                'id' => $item->id,
                'title' => $item->title,
                'message' => $item->message,
                'targetBranchId' => $item->target_branch_code,
                'targetLoginIds' => $this->decodeJsonArray($item->target_login_ids),
                'createdAt' => (string) $item->created_at,
                'createdByRole' => $item->created_by_role,
                'createdByName' => $item->created_by_name,
            ])
            ->all();
    }

    public function addNotification(array $input): array
    {
        $id = (string) str()->uuid();

        DB::table('notifications')->insert([
            'id' => $id,
            'title' => $input['title'],
            'message' => $input['message'],
            'target_branch_code' => $input['targetBranchId'] ?? null,
            'target_login_ids' => json_encode($input['targetLoginIds'] ?? [], JSON_UNESCAPED_UNICODE),
            'created_by_name' => $input['createdByName'] ?? null,
            'created_by_role' => $input['createdByRole'] ?? null,
            'created_at' => now(),
        ]);

        return [
            'id' => $id,
            'createdAt' => now()->toISOString(),
        ];
    }

    public function deleteNotification(string $notificationId): void
    {
        DB::table('notifications')->where('id', $notificationId)->delete();
    }

    public function loadRolePermissions(): array
    {
        $result = ['male_manager' => [], 'female_manager' => []];

        foreach (DB::table('role_permissions')->get() as $row) {
            if (! isset($result[$row->role])) {
                $result[$row->role] = [];
            }

            $result[$row->role][$row->permission_key] = (bool) $row->is_enabled;
        }

        return $result;
    }

    public function setRolePermission(string $role, string $key, bool $isEnabled): void
    {
        DB::table('role_permissions')->updateOrInsert(
            ['role' => $role, 'permission_key' => $key],
            ['is_enabled' => $isEnabled],
        );
    }

    private function resolveBranchByCode(string $branchCode): Branch
    {
        $branchCode = trim($branchCode);

        if ($branchCode === '') {
            throw ValidationException::withMessages(['branchId' => 'أدخل رمز الفرع.']);
        }

        $branch = Branch::query()->where('code', $branchCode)->first();

        if (! $branch) {
            throw ValidationException::withMessages(['branchId' => sprintf('الفرع %s غير موجود.', $branchCode)]);
        }

        return $branch;
    }

    private function normalizeBranchCode(string $branchCode): string
    {
        $branchCode = trim($branchCode);

        if (! in_array($branchCode, ['male', 'female'], true)) {
            throw ValidationException::withMessages(['branchCode' => 'رمز الفرع غير صالح.']);
        }

        return $branchCode;
    }

    private function mapCourseRow(object $course, array $courseQuestions): array
    {
        return [
            'id' => $course->id,
            'title' => $course->title,
            'entityType' => $course->entity_type === 'task' ? 'task' : 'course',
            'isActive' => (bool) $course->is_active,
            'isPreEnabled' => (bool) $course->is_pre_enabled,
            'isPostEnabled' => (bool) $course->is_post_enabled,
            'isTasksEnabled' => (bool) $course->is_tasks_enabled,
            'branchAvailability' => [
                'male' => [
                    'pre' => (bool) $course->male_pre_enabled,
                    'post' => (bool) $course->male_post_enabled,
                    'tasks' => (bool) $course->male_tasks_enabled,
                ],
                'female' => [
                    'pre' => (bool) $course->female_pre_enabled,
                    'post' => (bool) $course->female_post_enabled,
                    'tasks' => (bool) $course->female_tasks_enabled,
                ],
            ],
            'assessmentWindows' => $this->decodeJsonObject($course->assessment_windows, ['global' => [], 'male' => [], 'female' => []]),
            'assessmentNotificationTemplates' => $this->decodeJsonObject($course->assessment_notification_templates, ['pre' => '', 'post' => '', 'tasks' => '']),
            'taskMode' => $course->task_mode,
            'taskTemplateId' => $course->task_template_id ?? '',
            'taskTemplateName' => $course->task_template_name ?? '',
            'taskTemplateContent' => $course->task_template_content ?? '',
            'youtubeUrl' => $course->youtube_url ?? '',
            'sortOrder' => (int) $course->sort_order,
            'preQuestions' => $courseQuestions['pre'],
            'postQuestions' => $courseQuestions['post'],
            'taskQuestions' => $courseQuestions['tasks'],
            'createdAt' => (string) $course->created_at,
        ];
    }

    private function normalizeCourseQuestions(Collection $items): array
    {
        return $items->map(fn ($item) => [
            'id' => $item->id,
            'prompt' => $item->prompt,
            'type' => $this->mapQuestionType($item->question_type, $item->options),
            'options' => $this->decodeJsonArray($item->options),
            'allowFile' => (bool) $item->allow_file,
            'points' => (int) $item->points,
            'correctAnswer' => $item->correct_answer ?? '',
            'attachmentName' => $item->attachment_name ?? '',
            'attachmentType' => $item->attachment_type ?? '',
            'attachmentDataUrl' => $item->attachment_data_url ?? '',
        ])->values()->all();
    }

    private function decodeJsonArray(mixed $value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }

        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? array_values($decoded) : [];
    }

    private function decodeJsonObject(mixed $value, array $default): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value) || trim($value) === '') {
            return $default;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : $default;
    }

    private function normalizeFinalExamSetting(mixed $setting): array
    {
        if (! $setting) {
            return [
                'isEnabled' => false,
                'closesAt' => null,
                'notificationTemplate' => 'تم فتح الاختبار النهائي لفرع {branchLabel} لمدة {durationMinutes} دقيقة.',
            ];
        }

        return [
            'isEnabled' => (bool) $setting->is_enabled,
            'closesAt' => $setting->closes_at,
            'notificationTemplate' => $setting->notification_template !== ''
                ? $setting->notification_template
                : 'تم فتح الاختبار النهائي لفرع {branchLabel} لمدة {durationMinutes} دقيقة.',
        ];
    }

    private function mapQuestionType(?string $questionType, mixed $options): string
    {
        if ($questionType === 'text') {
            return 'text';
        }

        $normalizedOptions = array_map(
            static fn ($option) => mb_strtolower(trim((string) $option)),
            $this->decodeJsonArray($options),
        );

        if (count($normalizedOptions) === 2 && in_array('صح', $normalizedOptions, true) && in_array('خطأ', $normalizedOptions, true)) {
            return 'truefalse';
        }

        return 'multiple';
    }
}