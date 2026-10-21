<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\LessonPlanController as WebLessonPlanController;
use App\Http\Requests\Api\V1\LessonPlanRequest;
use App\Models\LessonPlan;
use App\Support\Api\ApiResponse;
use App\Support\Api\PublicFile;
use Illuminate\Http\Request;

/**
 * Curriculum folders (lesson plans). Writes run through the web LessonPlanController,
 * which limits staff to their assigned rooms.
 */
class LessonPlanController extends ApiController
{
    public function course(Request $request, LessonPlan $lessonPlan, ?\App\Models\LessonPlanCourse $course = null)
    {
        abort_unless((int) $lessonPlan->nursery_id === $this->nursery()->id, 404);
        $method = $request->isMethod('delete') ? 'destroyCourse' : ($course ? 'updateCourse' : 'storeCourse');
        $result = $this->forwarder()->call(WebLessonPlanController::class, $method, $request->except('_method'), [], array_filter([$lessonPlan, $course]), [], $request->method());
        if (!$result->ok()) return $result->errorResponse();
        return ApiResponse::success($this->payload($lessonPlan->fresh()), 'Subfolder saved.');
    }

    public function reorder(Request $request)
    {
        $this->forwarder()->call(WebLessonPlanController::class, 'reorder', $request->all());
        return ApiResponse::success(null, 'Folders reordered.');
    }

    public function reorderCourses(Request $request, LessonPlan $lessonPlan)
    {
        abort_unless((int) $lessonPlan->nursery_id === $this->nursery()->id, 404);
        $this->forwarder()->call(WebLessonPlanController::class, 'reorderCourses', $request->all(), [], [$lessonPlan]);
        return ApiResponse::success(null, 'Subfolders reordered.');
    }

    public function attachment(LessonPlan $lessonPlan, int $index)
    {
        abort_unless((int) $lessonPlan->nursery_id === $this->nursery()->id, 404);
        return $this->forwarder()->call(WebLessonPlanController::class, 'downloadAttachment', [], [], [$lessonPlan, 'index' => $index], [], 'GET')->response;
    }

    public function index(Request $request)
    {
        return ApiResponse::list($this->mobileData($this->mobile()->lessonPlans($request))['lesson_plans'] ?? []);
    }

    public function show(LessonPlan $lessonPlan)
    {
        abort_unless((int) $lessonPlan->nursery_id === $this->nursery()->id, 404);

        return ApiResponse::success($this->payload($lessonPlan));
    }

    /**
     * Multipart for curriculum_files[].
     */
    public function store(LessonPlanRequest $request)
    {
        $nurseryId = $this->nursery()->id;
        $lastId = (int) LessonPlan::where('nursery_id', $nurseryId)->max('id');

        $this->forwarder()->call(WebLessonPlanController::class, 'store', $request->except('_method'), $request->allFiles());

        $plan = LessonPlan::where('nursery_id', $nurseryId)->where('id', '>', $lastId)->latest('id')->firstOrFail();

        return ApiResponse::created($this->payload($plan), 'Curriculum folder created.');
    }

    /**
     * New curriculum_files[] are appended to the existing attachments (web behaviour).
     */
    public function update(LessonPlanRequest $request, LessonPlan $lessonPlan)
    {
        abort_unless((int) $lessonPlan->nursery_id === $this->nursery()->id, 404);

        $this->forwarder()->call(WebLessonPlanController::class, 'update', $request->except('_method'), $request->allFiles(), [$lessonPlan], [], 'PUT');

        return ApiResponse::success($this->payload($lessonPlan->fresh()), 'Curriculum folder updated.');
    }

    public function destroy(LessonPlan $lessonPlan)
    {
        abort_unless((int) $lessonPlan->nursery_id === $this->nursery()->id, 404);

        $this->forwarder()->call(WebLessonPlanController::class, 'destroy', [], [], [$lessonPlan], [], 'DELETE');

        return ApiResponse::success(null, 'Curriculum folder deleted.');
    }

    private function payload(LessonPlan $plan): array
    {
        $plan->load(['rooms:id,name', 'courses']);

        return [
            'id' => $plan->id,
            'name' => $plan->name,
            'description' => $plan->description,
            'learning_framework' => $plan->learning_framework,
            'learning_areas' => $plan->learning_areas ?? [],
            'uploaded_files' => collect($plan->uploaded_files ?? [])->map(fn ($file) => is_array($file)
                ? $file + ['url' => PublicFile::url($file['path'] ?? null)]
                : ['path' => $file, 'url' => PublicFile::url($file)])->values(),
            'rooms' => $plan->rooms->map(fn ($room) => ['id' => $room->id, 'name' => $room->name])->values(),
            'courses' => $plan->courses->map(fn ($course) => [
                'id' => $course->id,
                'title' => $course->title,
                'description' => $course->description,
                'sort_order' => $course->sort_order,
            ])->values(),
        ];
    }
}
