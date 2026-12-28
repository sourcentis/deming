@extends("layout")

@section("content")
<div class="card">
    <div class="card-header">@include('partials.help', ['page' => 'documents'])<i class="bi bi-file-earmark-text"></i> {{ trans('cruds.document.list') }}</div>
    <div class="card-body">

<table class="table">
    <thead>
    <tr>
        <th>#</th>
        <th>{{ trans('cruds.document.fields.control') }}</th>
        <th>{{ trans('cruds.document.fields.name') }}</th>
        <th>{{ trans('cruds.document.fields.size') }}</th>
        <th>{{ trans('cruds.document.fields.hash') }}</th>
        <th>{{ trans('cruds.document.fields.links') }}</th>
        <th>{{ trans('cruds.document.fields.status') }}</th>
    </tr>
    </thead>

    @foreach ($documents as $doc)
    <tr>
        <td>{{ $doc->id }}</td>
        <td class="text-center">
            <a href="/bob/show/{{ $doc->control_id }}">{{ $doc->control_id }}</a>
        </td>
        <td>
            <a href="/doc/show/{{ $doc->id }}">{{ substr($doc->filename, 0, 32) }}</a>
        </td>
        <td>{{ \Illuminate\Support\Number::fileSize($doc->size) }}</td>
        <td><small>{{ $doc->hash }}</small></td>
        <td class="text-center">
            @if ($doc->file_exists)
                @if ($doc->link_count > 1)
                    <span class="badge bg-primary">{{ $doc->link_count }}</span>
                @else
                    {{ $doc->link_count }}
                @endif
            @else
                -
            @endif
        </td>
        <td>
            <b>
            @if ($doc->file_exists)
                @if ($doc->hash_valid)
                    <span style="color: green;">OK</span>
                @else
                    <span style="color: red">{{ trans('common.hash_fails') }}</span>
                @endif
            @else
                <span style="color: red">{{ trans('common.missing') }}</span>
            @endif
            </b>
        </td>
    </tr>
    @endforeach
</table>
</div>
</div>

@endsection