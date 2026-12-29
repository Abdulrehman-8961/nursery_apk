@extends('layouts.app')

@section('page_heading', 'Weekly Child Photo')

@section('content')
    @php
        $generatedHistory = $generatedHistory ?? null;
    @endphp




    <div class="photo-pdf-page d-flex flex-column gap-4">
        @if (session('status'))
            <div class="alert alert-success mb-0">
                <div>{{ session('status') }}</div>
                @if ($generatedHistory)
                    <div class="mt-2">
                        <a class="btn btn-sm btn-outline-success"
                            href="{{ route('photo-pdfs.history.download', $generatedHistory) }}">
                            Download Latest PDF
                        </a>
                    </div>
                @endif
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger mb-0">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="section-card">
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
                <div>
                    <h2 class="h4 mb-1">Weekly Child Photo</h2>
                    <p class="text-muted mb-0">Add images with short names, then generate a PDF with 6 photos per page.</p>
                </div>
            </div>

            <div class="row g-4 align-items-start">
                <div class="col-lg-4">
                    <form method="POST" action="{{ route('photo-pdfs.drafts.store') }}" enctype="multipart/form-data"
                        class="photo-upload-card">
                        @csrf
                        <div class="mb-3">
                            <label for="photo_name" class="form-label">Photo Name</label>
                            <input type="text" class="form-control" id="photo_name" name="photo_name"
                                value="{{ old('photo_name') }}" maxlength="50" placeholder="Enter photo name" required>
                            {{-- <div class="form-text">Letters and spaces only. Maximum 20 alphabets.</div> --}}
                        </div>

                        <div class="mb-3">
                            <label for="photo_image" class="form-label">Image</label>
                            <input type="file" class="form-control" id="photo_image" name="photo_image" accept="image/*"
                                required>
                            <div class="form-text">Upload one image at a time. You can keep adding more before creating the
                                PDF.</div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Add Photo</button>
                    </form>
                </div>

                <div class="col-lg-8">
                    <div class="photo-draft-panel">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div>
                                <h3 class="h5 mb-1">Current Weekly Child Photos</h3>
                                <p class="text-muted mb-0">These photos are saved for your account until you generate a PDF.
                                </p>
                            </div>
                            <form method="POST" action="{{ route('photo-pdfs.generate') }}">
                                @csrf
                                <button type="submit" class="btn btn-danger" @disabled($drafts->total() === 0)>
                                    Create PDF
                                </button>
                            </form>
                        </div>

                        @if ($drafts->total() === 0)
                            <div class="photo-empty-state">
                                No photos added yet. Start by uploading an image and a short name.
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 96px;">Preview</th>
                                            <th>Name</th>
                                            <th>Added At</th>
                                            <th class="text-end">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($drafts as $draft)
                                            <tr>
                                                <td>
                                                    <img src="{{ \App\Support\Uploads::url($draft->image_path) }}"
                                                        alt="{{ $draft->name }}" class="photo-draft-thumb">
                                                </td>
                                                <td class="photo-draft-name">{{ $draft->name }}</td>
                                                <td>{{ optional($draft->created_at)->format('d/m/Y h:i A') }}</td>
                                                <td class="text-end">
                                                    <form method="POST"
                                                        action="{{ route('photo-pdfs.drafts.destroy', $draft) }}"
                                                        onsubmit="return confirm('Remove this photo?');" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-outline-secondary btn-sm">
                                                            Remove
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if ($drafts->hasPages())
                                <div class="mt-3 d-flex justify-content-end photo-pagination">
                                    {{ $drafts->links('pagination::bootstrap-5') }}
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="section-card">
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-3">
                <div>
                    <h2 class="h4 mb-1">Weekly Child Photo History</h2>
                    <p class="text-muted mb-0">Every generated PDF is saved here. New uploads start a fresh set after each
                        PDF.</p>
                </div>
                <div class="photo-history-note">{{ $histories->total() }} saved PDFs</div>
            </div>

            @if ($histories->total() === 0)
                <div class="photo-empty-state">
                    No PDFs generated yet.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>File</th>
                                <th>Photos</th>
                                <th>Created By</th>
                                <th>Created At</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($histories as $history)
                                <tr>
                                    <td>{{ $history->file_name }}</td>
                                    <td>{{ $history->item_count }}</td>
                                    <td>{{ $history->user?->name ?? 'Unknown' }}</td>
                                    <td>{{ optional($history->created_at)->format('d/m/Y h:i A') }}</td>
                                    <td class="text-end">
                                        <div class="photo-action-buttons justify-content-end">
                                            <a class="btn btn-outline-primary btn-sm text-primary border-0 photo-icon-button"
                                                href="{{ route('photo-pdfs.history.download', $history) }}"
                                                title="Download PDF" aria-label="Download PDF">
                                                <i class="fa-solid fa-download" aria-hidden="true"></i>
                                            </a>
                                            <form method="POST"
                                                action="{{ route('photo-pdfs.history.destroy', $history) }}"
                                                onsubmit="return confirm('Delete this PDF?');" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="btn btn-outline-danger btn-sm photo-icon-button"
                                                    title="Delete PDF" aria-label="Delete PDF">
                                                    <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($histories->hasPages())
                    <div class="mt-3 d-flex justify-content-end photo-pagination">
                        {{ $histories->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            @endif
        </div>
    </div>

    <style>
        .photo-pdf-page {
            font-family: var(--font-sans);
        }

        .photo-pdf-page h2,
        .photo-pdf-page h3,
        .photo-page-badge span {
            font-family: var(--font-display);
        }

        .photo-pdf-page .form-label,
        .photo-pdf-page .form-control,
        .photo-pdf-page .form-text,
        .photo-pdf-page .btn,
        .photo-pdf-page .table,
        .photo-pdf-page .alert,
        .photo-pdf-page .photo-empty-state,
        .photo-pdf-page .photo-draft-name,
        .photo-pdf-page .photo-history-note,
        .photo-pdf-page .photo-page-badge small {
            font-family: var(--font-sans);
        }

        .photo-upload-card,
        .photo-draft-panel {
            background: #fff;
            border: 1px solid #d8e0ec;
            border-radius: 18px;
            padding: 18px;
        }

        .photo-page-badge {
            min-width: 120px;
            padding: 14px 18px;
            border-radius: 18px;
            background: linear-gradient(135deg, #f97316, #ea580c);
            color: #fff;
            text-align: center;
            box-shadow: 0 18px 35px rgba(234, 88, 12, 0.2);
        }

        .photo-page-badge span {
            display: block;
            font-size: 28px;
            font-weight: 700;
            line-height: 1;
        }

        .photo-page-badge small,
        .photo-history-note {
            color: #475569;
            font-weight: 600;
        }

        .photo-history-note {
            padding: 10px 14px;
            border-radius: 999px;
            background: #f8fafc;
        }

        .photo-draft-thumb {
            width: 68px;
            height: 56px;
            border-radius: 12px;
            object-fit: cover;
            background: #e2e8f0;
            display: block;
        }

        .photo-draft-name {
            font-weight: 700;
            color: #0f172a;
            word-break: break-word;
        }

        .photo-action-buttons {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .photo-icon-button {
            width: 36px;
            height: 36px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
        }

        .photo-empty-state {
            padding: 26px 20px;
            border: 1px dashed #cbd5e1;
            border-radius: 18px;
            background: #f8fafc;
            color: #475569;
            text-align: center;
        }

        .photo-pagination .pagination {
            margin-bottom: 0;
            gap: 4px;
        }

        .photo-pagination nav>div:first-child,
        .photo-pagination nav p.small.text-muted,
        .photo-pagination nav span.text-sm.text-gray-700,
        .photo-pagination nav div.hidden.sm\:flex-1.sm\:flex.sm\:items-center.sm\:justify-between>div:first-child {
            display: none !important;
        }

        .photo-pagination nav>div:last-child,
        .photo-pagination nav div.hidden.sm\:flex-1.sm\:flex.sm\:items-center.sm\:justify-between>div:last-child {
            width: 100%;
        }

        .photo-pagination .page-link {
            border: 1px solid var(--bs-primary);
            color: var(--bs-primary);
            background: #ffffff;
            border-radius: 10px;
            padding: 6px 10px;
            min-width: 36px;
            text-align: center;
            font-weight: 600;
            box-shadow: none;
        }

        .photo-pagination .page-link:hover {
            background: color-mix(in srgb, var(--bs-primary) 10%, #ffffff);
            color: var(--bs-primary);
            border-color: var(--bs-primary);
        }

        .photo-pagination .page-item.active .page-link {
            background: var(--bs-primary);
            border-color: var(--bs-primary);
            color: #ffffff;
            box-shadow: 0 8px 16px color-mix(in srgb, var(--bs-primary) 25%, transparent);
        }

        .photo-pagination .page-item.disabled .page-link {
            color: #9ca3af;
            background: #f8fafc;
            border-color: color-mix(in srgb, var(--bs-primary) 15%, #ffffff);
        }

        .photo-pagination .page-link:focus {
            box-shadow: 0 0 0 0.2rem color-mix(in srgb, var(--bs-primary) 20%, transparent);
        }
    </style>
@endsection
