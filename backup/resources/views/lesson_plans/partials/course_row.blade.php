@php
    $courseId = (int) $course->id;
@endphp

<tr data-course-id="{{ $courseId }}" draggable="true">
    <td class="text-muted" style="width: 30px; cursor: grab;" title="Drag to reorder">::</td>
    <td>
        <a href="#" class="text-decoration-none">{{ $course->title }}</a>
    </td>
    <td class="text-end" style="width: 90px;">
        <div class="d-flex justify-content-end align-items-center gap-1 flex-nowrap">
            <button
                type="button"
                class="btn btn-link btn-sm p-0"
                aria-label="Edit"
                title="Edit"
                data-course-edit
                data-course-id="{{ $courseId }}"
                data-course-title="{{ e($course->title) }}"
                data-course-description="{{ e($course->description ?? '') }}"
            >
                <i class="fa-regular fa-pen-to-square"></i>
            </button>
            <button
                type="button"
                class="btn btn-link btn-sm p-0 text-danger"
                aria-label="Delete"
                title="Delete"
                data-course-delete
                data-course-id="{{ $courseId }}"
            >
                <i class="fa-regular fa-trash-can"></i>
            </button>
        </div>
    </td>
</tr>
