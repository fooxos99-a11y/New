<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\CoreDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CoreDataController extends Controller
{
    public function __construct(private readonly CoreDataService $coreDataService)
    {
    }

    public function listDashboardAccounts(): JsonResponse
    {
        return response()->json($this->coreDataService->listDashboardAccounts());
    }

    public function snapshot(): JsonResponse
    {
        return response()->json($this->coreDataService->loadDashboardSnapshot());
    }

    public function activityLogs(): JsonResponse
    {
        return response()->json($this->coreDataService->loadActivityLogs());
    }

    public function setManualAttendance(Request $request): JsonResponse
    {
        $data = $request->validate([
            'courseId' => ['required', 'string'],
            'presentStudents' => ['required', 'array'],
            'presentStudents.*.loginId' => ['required', 'string'],
            'presentStudents.*.studentName' => ['required', 'string'],
            'presentStudents.*.studentId' => ['nullable', 'string'],
        ]);

        $this->coreDataService->setManualAttendance($data['courseId'], $data['presentStudents']);

        return response()->json(status: 204);
    }

    public function submitAssessment(Request $request): JsonResponse
    {
        $data = $request->validate([
            'courseId' => ['required', 'string'],
            'assessmentType' => ['required', 'string'],
            'studentName' => ['required', 'string'],
            'loginId' => ['required', 'string'],
            'answers' => ['required', 'array'],
            'answers.*.questionId' => ['required', 'string'],
            'answers.*.value' => ['nullable', 'string'],
            'answers.*.fileName' => ['nullable', 'string'],
            'answers.*.fileType' => ['nullable', 'string'],
            'answers.*.fileDataUrl' => ['nullable', 'string'],
        ]);

        return response()->json(
            $this->coreDataService->submitAssessment($data['courseId'], $data['assessmentType'], $data),
            201,
        );
    }

    public function bulkImportAssessments(Request $request): JsonResponse
    {
        $data = $request->validate([
            'courseId' => ['required', 'string'],
            'assessmentType' => ['required', 'string'],
            'submissions' => ['required', 'array'],
            'submissions.*.studentName' => ['required', 'string'],
            'submissions.*.loginId' => ['required', 'string'],
            'submissions.*.manualScore' => ['nullable', 'numeric'],
            'submissions.*.answers' => ['required', 'array'],
            'submissions.*.answers.*.questionId' => ['required', 'string'],
            'submissions.*.answers.*.value' => ['nullable', 'string'],
            'submissions.*.answers.*.fileName' => ['nullable', 'string'],
            'submissions.*.answers.*.fileType' => ['nullable', 'string'],
            'submissions.*.answers.*.fileDataUrl' => ['nullable', 'string'],
        ]);

        return response()->json(
            $this->coreDataService->bulkImportAssessments($data['courseId'], $data['assessmentType'], $data['submissions']),
        );
    }

    public function storeCourse(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string'],
            'isActive' => ['sometimes', 'boolean'],
            'entityType' => ['nullable', 'string'],
            'taskMode' => ['nullable', 'string'],
            'taskTemplateId' => ['nullable', 'string'],
            'taskTemplateName' => ['nullable', 'string'],
            'taskTemplateContent' => ['nullable', 'string'],
            'youtubeUrl' => ['nullable', 'string'],
        ]);

        return response()->json(
            $this->coreDataService->createCourse($data['title'], (bool) ($data['isActive'] ?? false), $data),
            201,
        );
    }

    public function updateCourse(Request $request, string $courseId): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'string'],
            'entityType' => ['sometimes', 'string'],
            'isActive' => ['sometimes', 'boolean'],
            'isPreEnabled' => ['sometimes', 'boolean'],
            'isPostEnabled' => ['sometimes', 'boolean'],
            'isTasksEnabled' => ['sometimes', 'boolean'],
            'branchAvailability' => ['sometimes', 'array'],
            'assessmentWindows' => ['sometimes', 'array'],
            'assessmentNotificationTemplates' => ['sometimes', 'array'],
            'taskMode' => ['sometimes', 'nullable', 'string'],
            'taskTemplateId' => ['sometimes', 'nullable', 'string'],
            'taskTemplateName' => ['sometimes', 'string'],
            'taskTemplateContent' => ['sometimes', 'string'],
            'youtubeUrl' => ['sometimes', 'string'],
        ]);

        $this->coreDataService->updateCourse($courseId, $data);

        return response()->json(status: 204);
    }

    public function deleteCourse(string $courseId): JsonResponse
    {
        $this->coreDataService->deleteCourse($courseId);

        return response()->json(status: 204);
    }

    public function updateCourseSortOrder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'orderedIds' => ['required', 'array'],
            'orderedIds.*' => ['string'],
        ]);

        $this->coreDataService->updateCoursesSortOrder($data['orderedIds']);

        return response()->json(status: 204);
    }

    public function activateCourse(Request $request, string $courseId): JsonResponse
    {
        $data = $request->validate([
            'pre' => ['sometimes', 'boolean'],
            'post' => ['sometimes', 'boolean'],
            'tasks' => ['sometimes', 'boolean'],
        ]);

        $this->coreDataService->activateCourse($courseId, $data === [] ? null : $data);

        return response()->json(status: 204);
    }

    public function deactivateAllCourses(): JsonResponse
    {
        $this->coreDataService->deactivateAllCourses();

        return response()->json(status: 204);
    }

    public function storeCourseQuestion(Request $request, string $courseId): JsonResponse
    {
        $data = $request->validate([
            'assessmentType' => ['required', 'string'],
            'prompt' => ['required', 'string'],
            'type' => ['required', 'string'],
            'options' => ['sometimes', 'array'],
            'options.*' => ['string'],
            'allowFile' => ['required', 'boolean'],
            'points' => ['required', 'integer'],
            'correctAnswer' => ['nullable', 'string'],
            'attachmentName' => ['nullable', 'string'],
            'attachmentType' => ['nullable', 'string'],
            'attachmentDataUrl' => ['nullable', 'string'],
        ]);

        return response()->json([
            'id' => $this->coreDataService->addCourseQuestion($courseId, $data['assessmentType'], $data),
        ], 201);
    }

    public function deleteCourseQuestion(string $questionId): JsonResponse
    {
        $this->coreDataService->deleteCourseQuestion($questionId);

        return response()->json(status: 204);
    }

    public function storeSatisfactionQuestion(Request $request): JsonResponse
    {
        $data = $request->validate([
            'prompt' => ['required', 'string'],
            'type' => ['required', 'string'],
            'isRequired' => ['required', 'boolean'],
        ]);

        return response()->json(
            $this->coreDataService->addSatisfactionQuestion($data['prompt'], $data['type'], $data['isRequired']),
            201,
        );
    }

    public function deleteSatisfactionQuestion(string $questionId): JsonResponse
    {
        $this->coreDataService->deleteSatisfactionQuestion($questionId);

        return response()->json(status: 204);
    }

    public function storeSatisfactionResponses(Request $request): JsonResponse
    {
        $data = $request->validate([
            'responses' => ['required', 'array'],
            'responses.*.courseId' => ['required', 'string'],
            'responses.*.questionId' => ['required', 'string'],
            'responses.*.loginCode' => ['required', 'string'],
            'responses.*.studentName' => ['required', 'string'],
            'responses.*.ratingValue' => ['nullable', 'integer'],
            'responses.*.textValue' => ['nullable', 'string'],
        ]);

        return response()->json($this->coreDataService->submitSatisfactionResponses($data['responses']));
    }

    public function storeFinalExamQuestion(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branchCode' => ['required', 'string'],
            'prompt' => ['required', 'string'],
            'type' => ['required', 'string'],
            'options' => ['sometimes', 'array'],
            'options.*' => ['string'],
            'allowFile' => ['required', 'boolean'],
            'points' => ['required', 'integer'],
            'correctAnswer' => ['required', 'string'],
        ]);

        return response()->json($this->coreDataService->addFinalExamQuestion($data['branchCode'], $data), 201);
    }

    public function deleteFinalExamQuestion(string $questionId): JsonResponse
    {
        $this->coreDataService->deleteFinalExamQuestion($questionId);

        return response()->json(status: 204);
    }

    public function updateFinalExamSetting(Request $request, string $branchCode): JsonResponse
    {
        $data = $request->validate([
            'isEnabled' => ['required', 'boolean'],
            'closesAt' => ['nullable', 'string'],
            'notificationTemplate' => ['sometimes', 'nullable', 'string'],
        ]);

        $this->coreDataService->updateFinalExamSetting($branchCode, $data['isEnabled'], $data['closesAt'] ?? null, $data['notificationTemplate'] ?? null);

        return response()->json(status: 204);
    }

    public function updateFinalExamNotificationTemplate(Request $request, string $branchCode): JsonResponse
    {
        $data = $request->validate([
            'notificationTemplate' => ['required', 'string'],
        ]);

        $this->coreDataService->updateFinalExamNotificationTemplate($branchCode, $data['notificationTemplate']);

        return response()->json(status: 204);
    }

    public function submitFinalExam(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branchCode' => ['required', 'string'],
            'studentName' => ['required', 'string'],
            'loginCode' => ['required', 'string'],
            'answers' => ['required', 'array'],
            'answers.*.questionId' => ['required', 'string'],
            'answers.*.value' => ['nullable', 'string'],
            'answers.*.fileName' => ['nullable', 'string'],
            'answers.*.fileType' => ['nullable', 'string'],
            'answers.*.fileDataUrl' => ['nullable', 'string'],
        ]);

        return response()->json($this->coreDataService->submitFinalExam($data), 201);
    }

    public function copyFinalExamQuestions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from' => ['required', 'string'],
            'to' => ['required', 'string'],
            'move' => ['required', 'boolean'],
        ]);

        $this->coreDataService->copyFinalExamQuestions($data['from'], $data['to'], $data['move']);

        return response()->json(status: 204);
    }

    public function setFinalExamManualScore(Request $request, string $submissionId): JsonResponse
    {
        $data = $request->validate([
            'score' => ['nullable', 'numeric'],
        ]);

        $this->coreDataService->setFinalExamManualScore($submissionId, $data['score'] ?? null);

        return response()->json(status: 204);
    }

    public function storeDashboardAccount(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string'],
            'loginCode' => ['required', 'string'],
            'role' => ['required', 'string'],
        ]);

        $user = $this->coreDataService->createDashboardAccount($data['name'], $data['loginCode'], $data['role']);

        return response()->json([
            'id' => $user->id,
            'name' => $user->full_name,
            'loginCode' => $user->login_code,
            'role' => $user->role,
        ], 201);
    }

    public function deleteDashboardAccount(string $accountId): JsonResponse
    {
        $this->coreDataService->deleteDashboardAccount($accountId);

        return response()->json(status: 204);
    }

    public function transferStudent(Request $request): JsonResponse
    {
        $data = $request->validate([
            'studentId' => ['required', 'string'],
            'targetReciterId' => ['required', 'string'],
        ]);

        $this->coreDataService->transferStudentToReciter($data['studentId'], $data['targetReciterId']);

        return response()->json(status: 204);
    }

    public function storeActivityLog(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'string'],
            'target' => ['required', 'string'],
            'status' => ['required', 'string'],
            'details' => ['nullable', 'string'],
            'actorName' => ['nullable', 'string'],
            'actorRole' => ['nullable', 'string'],
        ]);

        return response()->json($this->coreDataService->addActivityLog($data), 201);
    }

    public function notifications(): JsonResponse
    {
        return response()->json($this->coreDataService->loadNotifications());
    }

    public function storeNotification(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string'],
            'message' => ['required', 'string'],
            'targetBranchId' => ['nullable', 'string'],
            'targetLoginIds' => ['sometimes', 'array'],
            'targetLoginIds.*' => ['string'],
            'createdByName' => ['nullable', 'string'],
            'createdByRole' => ['nullable', 'string'],
        ]);

        return response()->json($this->coreDataService->addNotification($data), 201);
    }

    public function deleteNotification(string $notificationId): JsonResponse
    {
        $this->coreDataService->deleteNotification($notificationId);

        return response()->json(status: 204);
    }

    public function rolePermissions(): JsonResponse
    {
        return response()->json($this->coreDataService->loadRolePermissions());
    }

    public function setRolePermission(Request $request): JsonResponse
    {
        $data = $request->validate([
            'role' => ['required', 'string'],
            'key' => ['required', 'string'],
            'isEnabled' => ['required', 'boolean'],
        ]);

        $this->coreDataService->setRolePermission($data['role'], $data['key'], $data['isEnabled']);

        return response()->json(status: 204);
    }

    public function storeStudent(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string'],
            'loginId' => ['required', 'string'],
            'branchId' => ['required', 'string'],
            'note' => ['nullable', 'string'],
        ]);

        $student = $this->coreDataService->createStudent(
            $data['name'],
            $data['loginId'],
            $data['branchId'],
            $data['note'] ?? '',
        );

        return response()->json([
            'id' => $student->id,
            'name' => $student->full_name,
            'loginId' => $student->login_code,
            'branchId' => $student->branch?->code,
            'note' => $student->note,
            'isCertified' => $student->is_certified,
        ], 201);
    }

    public function updateStudent(Request $request, Student $student): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string'],
            'loginCode' => ['sometimes', 'string'],
            'branchId' => ['sometimes', 'string'],
            'note' => ['sometimes', 'string'],
            'isCertified' => ['sometimes', 'boolean'],
            'completedParts' => ['sometimes', 'array'],
            'completedParts.*' => ['integer', 'min:1', 'max:30'],
        ]);

        $student = $this->coreDataService->updateStudent($student, $data);

        return response()->json([
            'id' => $student->id,
            'name' => $student->full_name,
            'loginId' => $student->login_code,
            'branchId' => $student->branch?->code,
            'note' => $student->note,
            'isCertified' => $student->is_certified,
            'completedParts' => $student->parts->pluck('part_number')->sort()->values()->all(),
        ]);
    }

    public function deleteStudent(Student $student): JsonResponse
    {
        $this->coreDataService->deleteStudent($student);

        return response()->json(status: 204);
    }

    public function toggleStudentPart(Request $request, Student $student, int $partNumber): JsonResponse
    {
        $data = $request->validate([
            'reciterId' => ['required', 'string'],
            'shouldMarkComplete' => ['required', 'boolean'],
        ]);

        $this->coreDataService->toggleStudentPart($student->id, $data['reciterId'], $partNumber, $data['shouldMarkComplete']);

        return response()->json(status: 204);
    }

    public function storeReciter(Request $request): JsonResponse
    {
        $data = $request->validate([
            'currentLoginCode' => ['nullable', 'string'],
            'name' => ['required', 'string'],
            'loginCode' => ['required', 'string'],
            'branchId' => ['required', 'string'],
            'linkedStudentIds' => ['sometimes', 'array'],
            'linkedStudentIds.*' => ['string'],
        ]);

        $reciter = $this->coreDataService->saveReciter(
            $data['currentLoginCode'] ?? null,
            $data['name'],
            $data['loginCode'],
            $data['branchId'],
            $data['linkedStudentIds'] ?? [],
        );

        return response()->json([
            'id' => $reciter->id,
            'name' => $reciter->full_name,
            'loginCode' => $reciter->user?->login_code,
            'branchId' => $reciter->branch?->code,
            'studentIds' => $reciter->students->pluck('id')->all(),
        ]);
    }

    public function showReciterByLoginCode(string $loginCode): Response
    {
        $payload = $this->coreDataService->getReciterAccountByLoginCode($loginCode);

        return $this->jsonOrNull($payload);
    }

    public function deleteReciterByLoginCode(string $loginCode): JsonResponse
    {
        $reciterId = $this->coreDataService->deleteReciterByLoginCode($loginCode);

        return response()->json(['id' => $reciterId]);
    }

    public function getAssignedReciter(string $loginCode): Response
    {
        $payload = $this->coreDataService->getStudentAssignedReciterByLoginCode($loginCode);

        return $this->jsonOrNull($payload);
    }

    private function jsonOrNull(array|null $payload): Response
    {
        if ($payload === null) {
            return response('null', 200, ['Content-Type' => 'application/json']);
        }

        return response()->json($payload);
    }
}