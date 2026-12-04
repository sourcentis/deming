{{-- Warning shown when the file of a document is missing or altered --}}
@if ($document->integrity() !== \App\Models\Document::INTEGRITY_OK)
    <span class="badge text-bg-danger" data-bs-toggle="tooltip"
        title="{{ trans('cruds.document.integrity.' . $document->integrity() . '_hint') }}">
        <i class="bi bi-exclamation-triangle"></i> {{ trans('cruds.document.integrity.' . $document->integrity()) }}
    </span>
@endif
