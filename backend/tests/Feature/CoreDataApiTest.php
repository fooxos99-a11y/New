<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CoreDataApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create([
            'role' => 'student',
            'login_code' => '9000',
        ]));
    }

    public function test_dashboard_account_flow_works(): void
    {
        $createResponse = $this->postJson('/api/dashboard/accounts', [
            'name' => 'Manager User',
            'loginCode' => '5001',
            'role' => 'male_manager',
        ]);

        $createResponse->assertCreated()->assertJsonPath('loginCode', '5001');

        $listResponse = $this->getJson('/api/dashboard/accounts');
        $accountId = $listResponse->json('0.id');

        $listResponse->assertOk()->assertJsonCount(1);

        $this->deleteJson('/api/dashboard/accounts/'.$accountId)
            ->assertNoContent();

        $this->getJson('/api/dashboard/accounts')->assertOk()->assertJsonCount(0);
    }

    public function test_student_flow_works(): void
    {
        $createResponse = $this->postJson('/api/students', [
            'name' => 'طالب جديد',
            'loginId' => '7001',
            'branchId' => 'male',
            'note' => 'ملاحظة',
        ]);

        $studentId = $createResponse->json('id');

        $createResponse
            ->assertCreated()
            ->assertJsonPath('branchId', 'male')
            ->assertJsonPath('isCertified', false);

        $this->putJson('/api/students/'.$studentId, [
            'name' => 'طالب محدث',
            'isCertified' => true,
            'completedParts' => [1, 5, 5, 3],
        ])
            ->assertOk()
            ->assertJsonPath('name', 'طالب محدث')
            ->assertJsonPath('isCertified', true)
            ->assertJsonPath('completedParts.0', 1)
            ->assertJsonPath('completedParts.1', 3)
            ->assertJsonPath('completedParts.2', 5);

        $this->deleteJson('/api/students/'.$studentId)->assertNoContent();

        $this->assertDatabaseMissing('students', ['id' => $studentId]);
    }

    public function test_reciter_flow_and_assigned_reciter_lookup_work(): void
    {
        $student = Student::query()->create([
            'full_name' => 'طالب مرتبط',
            'login_code' => '8100',
            'branch_id' => DB::table('branches')->where('code', 'female')->value('id'),
            'note' => '',
        ]);

        $this->postJson('/api/reciters', [
            'name' => 'مقرئ جديد',
            'loginCode' => '9001',
            'branchId' => 'female',
            'linkedStudentIds' => [$student->id],
        ])
            ->assertOk()
            ->assertJsonPath('loginCode', '9001');

        $this->getJson('/api/reciters/by-login/9001')
            ->assertOk()
            ->assertJsonPath('loginCode', '9001')
            ->assertJsonPath('students.0.loginId', '8100');

        $this->getJson('/api/students/by-login/8100/assigned-reciter')
            ->assertOk()
            ->assertJsonPath('loginCode', '9001');

        $this->deleteJson('/api/reciters/by-login/9001')
            ->assertOk();

        $this->getJson('/api/reciters/by-login/9001')
            ->assertOk()
            ->assertContent('null');
    }

    public function test_dashboard_snapshot_and_transfer_student_work(): void
    {
        $maleBranchId = DB::table('branches')->where('code', 'male')->value('id');

        $student = Student::query()->create([
            'full_name' => 'طالب تحويل',
            'login_code' => '8300',
            'branch_id' => $maleBranchId,
            'note' => 'ملاحظة تحويل',
        ]);

        $firstReciterResponse = $this->postJson('/api/reciters', [
            'name' => 'مقرئ أول',
            'loginCode' => '9101',
            'branchId' => 'male',
            'linkedStudentIds' => [$student->id],
        ])->assertOk();

        $secondReciterResponse = $this->postJson('/api/reciters', [
            'name' => 'مقرئ ثان',
            'loginCode' => '9102',
            'branchId' => 'male',
            'linkedStudentIds' => [],
        ])->assertOk();

        $snapshot = $this->getJson('/api/dashboard/snapshot');

        $snapshot
            ->assertOk()
            ->assertJsonPath('students.0.loginId', '8300')
            ->assertJsonPath('reciters.0.loginCode', '9101')
            ->assertJsonStructure([
                'roles',
                'branches',
                'students',
                'reciters',
                'courses',
                'taskTemplates',
                'submissions',
                'attendance',
                'notifications',
                'activityLogs',
                'satisfactionQuestions',
                'satisfactionResponses',
                'finalExamQuestions',
                'finalExamSubmissions',
                'finalExamSettings',
                'rolePermissions',
            ]);

        $this->postJson('/api/dashboard/transfer-student', [
            'studentId' => $student->id,
            'targetReciterId' => $secondReciterResponse->json('id'),
        ])->assertNoContent();

        $this->getJson('/api/students/by-login/8300/assigned-reciter')
            ->assertOk()
            ->assertJsonPath('loginCode', '9102');

        $this->assertDatabaseMissing('reciter_students', [
            'reciter_id' => $firstReciterResponse->json('id'),
            'student_id' => $student->id,
        ]);

        $this->assertDatabaseHas('reciter_students', [
            'reciter_id' => $secondReciterResponse->json('id'),
            'student_id' => $student->id,
        ]);
    }

    public function test_toggle_student_part_activity_logs_notifications_and_role_permissions_work(): void
    {
        $maleBranchId = DB::table('branches')->where('code', 'male')->value('id');

        $student = Student::query()->create([
            'full_name' => 'طالب أجزاء',
            'login_code' => '8400',
            'branch_id' => $maleBranchId,
            'note' => '',
        ]);

        $reciterResponse = $this->postJson('/api/reciters', [
            'name' => 'مقرئ أجزاء',
            'loginCode' => '9201',
            'branchId' => 'male',
            'linkedStudentIds' => [$student->id],
        ])->assertOk();

        $reciterId = $reciterResponse->json('id');

        $this->putJson('/api/students/'.$student->id.'/parts/7', [
            'reciterId' => $reciterId,
            'shouldMarkComplete' => true,
        ])->assertNoContent();

        $this->assertDatabaseHas('student_parts', [
            'student_id' => $student->id,
            'part_number' => 7,
            'marked_by_reciter_id' => $reciterId,
        ]);

        $this->putJson('/api/students/'.$student->id.'/parts/7', [
            'reciterId' => $reciterId,
            'shouldMarkComplete' => false,
        ])->assertNoContent();

        $this->assertDatabaseMissing('student_parts', [
            'student_id' => $student->id,
            'part_number' => 7,
        ]);

        $logResponse = $this->postJson('/api/dashboard/activity-logs', [
            'action' => 'نقل طالب',
            'target' => 'طالب أجزاء',
            'status' => 'نجحت',
            'details' => 'تم تحديث المقروء.',
            'actorName' => 'مشرف النظام',
            'actorRole' => 'admin',
        ]);

        $logResponse->assertCreated()->assertJsonPath('action', 'نقل طالب');

        $this->getJson('/api/dashboard/activity-logs')
            ->assertOk()
            ->assertJsonPath('0.target', 'طالب أجزاء');

        $notificationResponse = $this->postJson('/api/dashboard/notifications', [
            'title' => 'تنبيه',
            'message' => 'تم فتح الاختبار.',
            'targetBranchId' => 'male',
            'targetLoginIds' => ['8400'],
            'createdByName' => 'مشرف النظام',
            'createdByRole' => 'admin',
        ]);

        $notificationId = $notificationResponse->json('id');

        $notificationResponse->assertCreated();

        $this->getJson('/api/dashboard/notifications')
            ->assertOk()
            ->assertJsonPath('0.targetLoginIds.0', '8400');

        $this->deleteJson('/api/dashboard/notifications/'.$notificationId)
            ->assertNoContent();

        $this->assertDatabaseMissing('notifications', ['id' => $notificationId]);

        $this->putJson('/api/dashboard/role-permissions', [
            'role' => 'male_manager',
            'key' => 'transfer_reciter_student',
            'isEnabled' => true,
        ])->assertNoContent();

        $this->getJson('/api/dashboard/role-permissions')
            ->assertOk()
            ->assertJsonPath('male_manager.transfer_reciter_student', true);
    }

    public function test_manual_attendance_replaces_previous_course_records_and_appears_in_snapshot(): void
    {
        $maleBranchId = DB::table('branches')->where('code', 'male')->value('id');

        $student = Student::query()->create([
            'full_name' => 'طالب حضور',
            'login_code' => '8500',
            'branch_id' => $maleBranchId,
            'note' => '',
        ]);

        $courseId = (string) str()->uuid();

        DB::table('courses')->insert([
            'id' => $courseId,
            'title' => 'دورة حفظ',
            'entity_type' => 'course',
            'task_mode' => null,
            'task_template_id' => null,
            'task_template_name' => '',
            'task_template_content' => '',
            'youtube_url' => '',
            'is_active' => true,
            'is_pre_enabled' => true,
            'is_post_enabled' => true,
            'is_tasks_enabled' => true,
            'male_pre_enabled' => true,
            'female_pre_enabled' => true,
            'male_post_enabled' => true,
            'female_post_enabled' => true,
            'male_tasks_enabled' => true,
            'female_tasks_enabled' => true,
            'assessment_windows' => json_encode(['global' => [], 'male' => [], 'female' => []]),
            'assessment_notification_templates' => json_encode(['pre' => '', 'post' => '', 'tasks' => '']),
            'sort_order' => 0,
            'created_at' => now(),
        ]);

        DB::table('course_attendance')->insert([
            'id' => (string) str()->uuid(),
            'course_id' => $courseId,
            'student_id' => null,
            'student_name' => 'قديم',
            'login_code' => '0000',
            'source' => 'manual',
            'created_at' => now(),
        ]);

        $this->postJson('/api/dashboard/manual-attendance', [
            'courseId' => $courseId,
            'presentStudents' => [[
                'loginId' => '8500',
                'studentName' => 'طالب حضور',
                'studentId' => $student->id,
            ]],
        ])->assertNoContent();

        $this->assertDatabaseMissing('course_attendance', [
            'course_id' => $courseId,
            'login_code' => '0000',
        ]);

        $this->assertDatabaseHas('course_attendance', [
            'course_id' => $courseId,
            'login_code' => '8500',
            'student_name' => 'طالب حضور',
            'source' => 'manual',
        ]);

        $this->getJson('/api/dashboard/snapshot')
            ->assertOk()
            ->assertJsonPath('attendance.0.courseId', $courseId)
            ->assertJsonPath('attendance.0.loginId', '8500')
            ->assertJsonPath('attendance.0.source', 'manual');
    }

    public function test_assessment_submission_saves_answers_and_prevents_duplicate_attempts(): void
    {
        $maleBranchId = DB::table('branches')->where('code', 'male')->value('id');

        $student = Student::query()->create([
            'full_name' => 'طالب اختبار',
            'login_code' => '8600',
            'branch_id' => $maleBranchId,
            'note' => '',
        ]);

        $courseId = (string) str()->uuid();
        $questionId = (string) str()->uuid();

        DB::table('courses')->insert([
            'id' => $courseId,
            'title' => 'دورة تقييم',
            'entity_type' => 'course',
            'task_mode' => null,
            'task_template_id' => null,
            'task_template_name' => '',
            'task_template_content' => '',
            'youtube_url' => '',
            'is_active' => true,
            'is_pre_enabled' => true,
            'is_post_enabled' => true,
            'is_tasks_enabled' => true,
            'male_pre_enabled' => true,
            'female_pre_enabled' => true,
            'male_post_enabled' => true,
            'female_post_enabled' => true,
            'male_tasks_enabled' => true,
            'female_tasks_enabled' => true,
            'assessment_windows' => json_encode(['global' => [], 'male' => [], 'female' => []]),
            'assessment_notification_templates' => json_encode(['pre' => '', 'post' => '', 'tasks' => '']),
            'sort_order' => 0,
            'created_at' => now(),
        ]);

        DB::table('course_questions')->insert([
            'id' => $questionId,
            'course_id' => $courseId,
            'assessment_type' => 'pre',
            'question_type' => 'text',
            'prompt' => 'اكتب الإجابة',
            'options' => json_encode([]),
            'allow_file' => false,
            'points' => 1,
            'correct_answer' => '',
            'attachment_name' => '',
            'attachment_type' => '',
            'attachment_data_url' => '',
            'sort_order' => 0,
            'created_at' => now(),
        ]);

        $response = $this->postJson('/api/dashboard/assessment-submissions', [
            'courseId' => $courseId,
            'assessmentType' => 'pre',
            'studentName' => 'طالب اختبار',
            'loginId' => '8600',
            'answers' => [[
                'questionId' => $questionId,
                'value' => 'إجابة تجريبية',
            ]],
        ]);

        $submissionId = $response->json('id');

        $response
            ->assertCreated()
            ->assertJsonStructure(['id', 'submittedAt']);

        $this->assertDatabaseHas('course_submissions', [
            'id' => $submissionId,
            'course_id' => $courseId,
            'assessment_type' => 'pre',
            'student_id' => $student->id,
            'login_code' => '8600',
        ]);

        $this->assertDatabaseHas('course_submission_answers', [
            'submission_id' => $submissionId,
            'question_id' => $questionId,
            'answer_text' => 'إجابة تجريبية',
        ]);

        $this->postJson('/api/dashboard/assessment-submissions', [
            'courseId' => $courseId,
            'assessmentType' => 'pre',
            'studentName' => 'طالب اختبار',
            'loginId' => '8600',
            'answers' => [[
                'questionId' => $questionId,
                'value' => 'إجابة أخرى',
            ]],
        ])
            ->assertStatus(422)
            ->assertJsonPath('errors.loginId.0', 'تم إرسال هذا الاختبار مسبقًا، ولا يمكن إعادة الاختبار مرة أخرى.');

        $this->getJson('/api/dashboard/snapshot')
            ->assertOk()
            ->assertJsonPath('submissions.0.id', $submissionId)
            ->assertJsonPath('submissions.0.answers.0.questionId', $questionId);
    }

    public function test_course_and_question_management_flows_work(): void
    {
        $firstCourseResponse = $this->postJson('/api/dashboard/courses', [
            'title' => 'الدورة الأولى',
            'isActive' => true,
        ])->assertCreated();

        $firstCourseId = $firstCourseResponse->json('id');

        $taskCourseResponse = $this->postJson('/api/dashboard/courses', [
            'title' => 'مهمة منزلية',
            'entityType' => 'task',
            'taskMode' => 'document',
            'taskTemplateName' => 'قالب',
            'taskTemplateContent' => 'محتوى',
        ])->assertCreated();

        $taskCourseId = $taskCourseResponse->json('id');

        $this->putJson('/api/dashboard/courses/'.$firstCourseId, [
            'title' => 'الدورة المحدثة',
            'isPostEnabled' => false,
            'branchAvailability' => [
                'male' => ['pre' => true, 'post' => false, 'tasks' => true],
                'female' => ['pre' => true, 'post' => true, 'tasks' => false],
            ],
            'assessmentWindows' => [
                'global' => ['pre' => '2026-05-01T00:00:00.000Z'],
                'male' => [],
                'female' => [],
            ],
            'assessmentNotificationTemplates' => [
                'pre' => 'قبل',
                'post' => 'بعد',
                'tasks' => 'واجب',
            ],
            'youtubeUrl' => 'https://example.com/watch',
        ])->assertNoContent();

        $questionResponse = $this->postJson('/api/dashboard/courses/'.$firstCourseId.'/questions', [
            'assessmentType' => 'pre',
            'prompt' => 'سؤال صح وخطأ',
            'type' => 'truefalse',
            'options' => [],
            'allowFile' => false,
            'points' => 2,
            'correctAnswer' => 'صح',
        ])->assertCreated();

        $questionId = $questionResponse->json('id');

        $this->putJson('/api/dashboard/courses/sort-order', [
            'orderedIds' => [$taskCourseId, $firstCourseId],
        ])->assertNoContent();

        $this->postJson('/api/dashboard/courses/'.$firstCourseId.'/activate', [
            'pre' => true,
            'post' => false,
            'tasks' => true,
        ])->assertNoContent();

        $snapshot = $this->getJson('/api/dashboard/snapshot')->assertOk();

        $snapshot
            ->assertJsonPath('courses.0.id', $taskCourseId)
            ->assertJsonPath('courses.1.id', $firstCourseId)
            ->assertJsonPath('courses.1.title', 'الدورة المحدثة')
            ->assertJsonPath('courses.1.isActive', true)
            ->assertJsonPath('courses.1.isPostEnabled', false)
            ->assertJsonPath('courses.1.branchAvailability.male.post', false)
            ->assertJsonPath('courses.1.assessmentNotificationTemplates.tasks', 'واجب')
            ->assertJsonPath('courses.1.preQuestions.0.id', $questionId)
            ->assertJsonPath('courses.1.preQuestions.0.type', 'truefalse');

        $this->postJson('/api/dashboard/courses/deactivate-all')->assertNoContent();

        $this->deleteJson('/api/dashboard/questions/'.$questionId)->assertNoContent();
        $this->deleteJson('/api/dashboard/courses/'.$taskCourseId)->assertNoContent();

        $this->assertDatabaseMissing('course_questions', ['id' => $questionId]);
        $this->assertDatabaseMissing('courses', ['id' => $taskCourseId]);
    }

    public function test_bulk_assessment_import_replaces_existing_rows_and_preserves_manual_scores(): void
    {
        $maleBranchId = DB::table('branches')->where('code', 'male')->value('id');

        Student::query()->create([
            'full_name' => 'طالب أول',
            'login_code' => '8700',
            'branch_id' => $maleBranchId,
            'note' => '',
        ]);

        Student::query()->create([
            'full_name' => 'طالب ثان',
            'login_code' => '8701',
            'branch_id' => $maleBranchId,
            'note' => '',
        ]);

        $courseId = (string) str()->uuid();
        $questionId = (string) str()->uuid();

        DB::table('courses')->insert([
            'id' => $courseId,
            'title' => 'استيراد نتائج',
            'entity_type' => 'course',
            'task_mode' => null,
            'task_template_id' => null,
            'task_template_name' => '',
            'task_template_content' => '',
            'youtube_url' => '',
            'is_active' => false,
            'is_pre_enabled' => true,
            'is_post_enabled' => true,
            'is_tasks_enabled' => false,
            'male_pre_enabled' => true,
            'female_pre_enabled' => true,
            'male_post_enabled' => true,
            'female_post_enabled' => true,
            'male_tasks_enabled' => true,
            'female_tasks_enabled' => true,
            'assessment_windows' => json_encode(['global' => [], 'male' => [], 'female' => []]),
            'assessment_notification_templates' => json_encode(['pre' => '', 'post' => '', 'tasks' => '']),
            'sort_order' => 0,
            'created_at' => now(),
        ]);

        DB::table('course_questions')->insert([
            'id' => $questionId,
            'course_id' => $courseId,
            'assessment_type' => 'post',
            'question_type' => 'text',
            'prompt' => 'اكتب',
            'options' => json_encode([]),
            'allow_file' => false,
            'points' => 1,
            'correct_answer' => '',
            'attachment_name' => '',
            'attachment_type' => '',
            'attachment_data_url' => '',
            'sort_order' => 0,
            'created_at' => now(),
        ]);

        $existingSubmissionId = (string) str()->uuid();
        DB::table('course_submissions')->insert([
            'id' => $existingSubmissionId,
            'course_id' => $courseId,
            'assessment_type' => 'post',
            'student_id' => null,
            'student_name' => 'طالب أول',
            'login_code' => '8700',
            'manual_score' => 1,
            'submitted_at' => now(),
        ]);
        DB::table('course_submission_answers')->insert([
            'id' => (string) str()->uuid(),
            'submission_id' => $existingSubmissionId,
            'question_id' => $questionId,
            'answer_text' => 'قديم',
            'created_at' => now(),
        ]);

        $response = $this->postJson('/api/dashboard/assessment-import', [
            'courseId' => $courseId,
            'assessmentType' => 'post',
            'submissions' => [
                [
                    'studentName' => 'طالب أول',
                    'loginId' => '8700',
                    'manualScore' => 8,
                    'answers' => [
                        ['questionId' => $questionId, 'value' => 'جديد'],
                        ['questionId' => '__score_override__', 'value' => '8'],
                    ],
                ],
                [
                    'studentName' => 'طالب ثان',
                    'loginId' => '8701',
                    'manualScore' => null,
                    'answers' => [
                        ['questionId' => $questionId, 'value' => 'مستورد'],
                    ],
                ],
            ],
        ])->assertOk();

        $response->assertJsonCount(2);

        $this->assertDatabaseMissing('course_submission_answers', [
            'submission_id' => $existingSubmissionId,
            'answer_text' => 'قديم',
        ]);

        $this->assertDatabaseHas('course_submissions', [
            'course_id' => $courseId,
            'assessment_type' => 'post',
            'login_code' => '8700',
            'manual_score' => 8,
        ]);

        $this->assertDatabaseHas('course_submissions', [
            'course_id' => $courseId,
            'assessment_type' => 'post',
            'login_code' => '8701',
        ]);

        $this->assertDatabaseHas('course_submission_answers', [
            'question_id' => $questionId,
            'answer_text' => 'جديد',
        ]);

        $this->getJson('/api/dashboard/snapshot')
            ->assertOk()
            ->assertJsonPath('submissions.0.courseId', $courseId);
    }

    public function test_satisfaction_question_and_response_flows_work(): void
    {
        $courseId = (string) str()->uuid();

        DB::table('courses')->insert([
            'id' => $courseId,
            'title' => 'بعد الدورة',
            'entity_type' => 'course',
            'task_mode' => null,
            'task_template_id' => null,
            'task_template_name' => '',
            'task_template_content' => '',
            'youtube_url' => '',
            'is_active' => false,
            'is_pre_enabled' => true,
            'is_post_enabled' => true,
            'is_tasks_enabled' => false,
            'male_pre_enabled' => true,
            'female_pre_enabled' => true,
            'male_post_enabled' => true,
            'female_post_enabled' => true,
            'male_tasks_enabled' => true,
            'female_tasks_enabled' => true,
            'assessment_windows' => json_encode(['global' => [], 'male' => [], 'female' => []]),
            'assessment_notification_templates' => json_encode(['pre' => '', 'post' => '', 'tasks' => '']),
            'sort_order' => 0,
            'created_at' => now(),
        ]);

        $questionResponse = $this->postJson('/api/dashboard/satisfaction-questions', [
            'prompt' => 'كيف كانت الدورة؟',
            'type' => 'rating',
            'isRequired' => true,
        ])->assertCreated();

        $questionId = $questionResponse->json('0.id');

        $this->postJson('/api/dashboard/satisfaction-responses', [
            'responses' => [[
                'courseId' => $courseId,
                'questionId' => $questionId,
                'loginCode' => '8800',
                'studentName' => 'طالب رضا',
                'ratingValue' => 5,
                'textValue' => 'ممتاز',
            ]],
        ])->assertOk()->assertJsonPath('0.questionId', $questionId);

        $this->getJson('/api/dashboard/snapshot')
            ->assertOk()
            ->assertJsonPath('satisfactionQuestions.0.id', $questionId)
            ->assertJsonPath('satisfactionResponses.0.questionId', $questionId)
            ->assertJsonPath('satisfactionResponses.0.ratingValue', 5);

        $this->deleteJson('/api/dashboard/satisfaction-questions/'.$questionId)->assertNoContent();

        $this->assertDatabaseMissing('satisfaction_questions', ['id' => $questionId]);
    }

    public function test_final_exam_management_and_submission_flows_work(): void
    {
        $questionResponse = $this->postJson('/api/dashboard/final-exam/questions', [
            'branchCode' => 'male',
            'prompt' => 'سؤال نهائي',
            'type' => 'truefalse',
            'options' => [],
            'allowFile' => false,
            'points' => 3,
            'correctAnswer' => 'صح',
        ])->assertCreated();

        $questionId = $questionResponse->json('id');

        $this->putJson('/api/dashboard/final-exam/settings/male', [
            'isEnabled' => true,
            'closesAt' => '2026-05-20T00:00:00.000Z',
        ])->assertNoContent();

        $this->putJson('/api/dashboard/final-exam/settings/male/notification-template', [
            'notificationTemplate' => 'تم فتح الاختبار النهائي',
        ])->assertNoContent();

        $submissionResponse = $this->postJson('/api/dashboard/final-exam/submissions', [
            'branchCode' => 'male',
            'studentName' => 'طالب نهائي',
            'loginCode' => '9900',
            'answers' => [[
                'questionId' => $questionId,
                'value' => 'صح',
            ]],
        ])->assertCreated();

        $submissionId = $submissionResponse->json('id');

        $this->putJson('/api/dashboard/final-exam/submissions/'.$submissionId.'/manual-score', [
            'score' => 9,
        ])->assertNoContent();

        $this->postJson('/api/dashboard/final-exam/questions/copy', [
            'from' => 'male',
            'to' => 'female',
            'move' => false,
        ])->assertNoContent();

        $snapshot = $this->getJson('/api/dashboard/snapshot')->assertOk();

        $snapshot
            ->assertJsonPath('finalExamQuestions.0.id', $questionId)
            ->assertJsonPath('finalExamSubmissions.0.id', $submissionId)
            ->assertJsonPath('finalExamSubmissions.0.manualScore', 9)
            ->assertJsonPath('finalExamSettings.male.isEnabled', true)
            ->assertJsonPath('finalExamSettings.male.notificationTemplate', 'تم فتح الاختبار النهائي');

        $this->assertDatabaseHas('final_exam_questions', ['branch_code' => 'female']);

        $this->deleteJson('/api/dashboard/final-exam/questions/'.$questionId)->assertNoContent();

        $this->assertDatabaseMissing('final_exam_questions', ['id' => $questionId]);
    }
}