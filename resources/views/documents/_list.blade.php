{{-- Evidence of a control: thumbnails of the images, icon and link for the other documents --}}
@php
    $images = $documents->filter->isImage();
    $others = $documents->reject->isImage();
@endphp

@if ($images->isNotEmpty())
    <div class="d-flex flex-wrap gap-3 mb-2">
        @foreach ($images as $document)
            <figure class="figure mb-0" style="width: 160px;">
                @if ($document->integrity() === \App\Models\Document::INTEGRITY_MISSING)
                    <div class="img-thumbnail d-flex align-items-center justify-content-center text-muted" style="height: 120px;">
                        <i class="bi bi-file-earmark-image" style="font-size: 4rem;"></i>
                    </div>
                @else
                    <a href="/doc/show/{{ $document->id }}" class="doc-preview d-block text-center"
                        data-preview="/doc/preview/{{ $document->id }}" data-type="image"
                        data-title="{{ $document->filename }}">
                        <img src="/doc/preview/{{ $document->id }}" loading="lazy"
                            alt="{{ $document->filename }}" class="img-thumbnail doc-thumbnail"
                            style="height: 120px; max-width: 160px; object-fit: cover;">
                    </a>
                @endif
                <figcaption class="figure-caption">
                    <div class="text-truncate" title="{{ $document->filename }}">{{ $document->filename }}</div>
                    <small>{{ \Illuminate\Support\Number::fileSize($document->size, 0, 1) }} · {{ $document->created_at?->format('Y-m-d') }}</small>
                    @include('documents._integrity')
                </figcaption>
            </figure>
        @endforeach
    </div>
@endif

@foreach ($others as $document)
    <div>
        <i class="bi {{ $document->icon() }}"></i>
        @if ($document->integrity() === \App\Models\Document::INTEGRITY_MISSING)
            {{ $document->filename }}
        @elseif ($document->isPdf())
            <a href="/doc/show/{{ $document->id }}" class="doc-preview"
                data-preview="/doc/preview/{{ $document->id }}" data-type="pdf"
                data-title="{{ $document->filename }}">{{ $document->filename }}</a>
        @else
            <a href="/doc/show/{{ $document->id }}">{{ $document->filename }}</a>
        @endif
        <small class="text-muted">· {{ \Illuminate\Support\Number::fileSize($document->size, 0, 1) }} · {{ $document->created_at?->format('Y-m-d') }}</small>
        @include('documents._integrity')
    </div>
@endforeach

{{-- Preview window of the images and PDF documents --}}
<div class="modal fade" id="docPreviewModal" tabindex="-1" aria-labelledby="docPreviewTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-truncate" id="docPreviewTitle"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ trans('common.close') }}"></button>
            </div>
            <div class="modal-body text-center p-2" id="docPreviewBody"></div>
            <div class="modal-footer justify-content-between">
                <div>
                    <button type="button" class="btn btn-light border" id="docPreviewPrev">
                        <i class="bi bi-chevron-left"></i> {{ trans('common.previous') }}
                    </button>
                    <button type="button" class="btn btn-light border" id="docPreviewNext">
                        {{ trans('common.next') }} <i class="bi bi-chevron-right"></i>
                    </button>
                </div>
                <div>
                    <a class="btn btn-primary" id="docPreviewDownload" href="#">
                        <i class="bi bi-download"></i> {{ trans('common.download') }}
                    </a>
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> {{ trans('common.close') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script @nonce>
document.addEventListener('DOMContentLoaded', function () {
    // A thumbnail that cannot be shown becomes an icon
    document.querySelectorAll('img.doc-thumbnail').forEach(function (img) {
        img.addEventListener('error', function () {
            const icon = document.createElement('i');
            icon.className = 'bi bi-file-earmark-image text-muted';
            icon.style.fontSize = '4rem';
            img.replaceWith(icon);
        });
    });

    const links = Array.from(document.querySelectorAll('a.doc-preview'));
    if (links.length === 0) {
        return;
    }

    const element = document.getElementById('docPreviewModal');
    const modal = new bootstrap.Modal(element);
    const title = document.getElementById('docPreviewTitle');
    const body = document.getElementById('docPreviewBody');
    const download = document.getElementById('docPreviewDownload');
    const prev = document.getElementById('docPreviewPrev');
    const next = document.getElementById('docPreviewNext');
    let current = 0;

    prev.hidden = next.hidden = links.length < 2;

    function render(index) {
        current = (index + links.length) % links.length;
        const link = links[current];
        title.textContent = link.dataset.title;
        download.href = link.href;
        body.replaceChildren();
        if (link.dataset.type === 'pdf') {
            const frame = document.createElement('iframe');
            frame.src = link.dataset.preview;
            frame.title = link.dataset.title;
            frame.className = 'w-100 border-0';
            frame.style.height = '80vh';
            body.appendChild(frame);
        } else {
            const img = document.createElement('img');
            img.src = link.dataset.preview;
            img.alt = link.dataset.title;
            img.className = 'img-fluid';
            img.style.maxHeight = '80vh';
            body.appendChild(img);
        }
    }

    links.forEach(function (link, index) {
        link.addEventListener('click', function (event) {
            // Ctrl+click, middle click... keep the download
            if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
                return;
            }
            event.preventDefault();
            render(index);
            modal.show();
        });
    });

    prev.addEventListener('click', function () { render(current - 1); });
    next.addEventListener('click', function () { render(current + 1); });

    element.addEventListener('keydown', function (event) {
        if (links.length < 2) {
            return;
        }
        if (event.key === 'ArrowLeft') {
            render(current - 1);
        } else if (event.key === 'ArrowRight') {
            render(current + 1);
        }
    });

    // Unload the document when the window closes
    element.addEventListener('hidden.bs.modal', function () {
        body.replaceChildren();
    });
});
</script>
