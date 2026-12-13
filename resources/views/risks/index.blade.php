@extends("layout")

@section("content")
<div class="card">
    <div class="card-header">@include('partials.help', ['page' => 'risks.index'])<i class="bi bi-exclamation-triangle"></i> {{ trans("cruds.risk.list") }}</div>
    <div class="card-body">

    <div class="container-fluid px-0 mb-2">
        <div class="row">

            {{-- Filtre par niveau de risque --}}
            <div class="col-lg-2 col-md-3">
                <select class="form-select select2" id="filter-threshold">
                    <option value="none">-- {{ trans("cruds.risk.fields.choose_level") }} --</option>
                    @foreach ($scoringConfig->risk_thresholds as $idx => $t)
                        <option value="{{ $idx }}"
                                @if(Session::get('risk_threshold') !== null && (int)Session::get('risk_threshold') === $idx) selected @endif>
                            {{ $t['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Filtre par statut --}}
            <div class="col-lg-2 col-md-3">
                <select class="form-select select2" id="filter-status">
                    <option value="none">-- {{ trans("cruds.risk.fields.choose_status") }} --</option>
                    @foreach (\App\Models\Risk::availableStatuses() as $value => $label)
                        <option value="{{ $value }}" @if(Session::get('risk_status') === $value) selected @endif>
                            {{ trans($label) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-lg-2 col-md-3">
                <select class="form-select select2" id="filter-owner">
                    <option value="none">-- {{ trans("cruds.risk.fields.choose_owner") }} --</option>
                    @foreach ($owners as $owner)
                        <option value="{{ $owner->id }}" @if(Session::get('risk_owner') == $owner->id) selected @endif>
                            {{ $owner->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Filtre par catégorie --}}
            <div class="col-lg-2 col-md-3">
                <select class="form-select select2" id="filter-category">
                    <option value="none">-- {{ trans("cruds.risk.fields.choose_category") }} --</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(Session::get('risk_category') === $category)>
                            {{ $category }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-lg-2 col-md-3 mt-2">
                <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="overdue" value="0" id="overdue0" {{ Session::get('risk_overdue','0')==='0' ? 'checked' : '' }}><label class="form-check-label" for="overdue0">{{ trans('cruds.risk.fields.overdue_all') }}</label></div>
                <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="overdue" value="1" id="overdue1" {{ Session::get('risk_overdue')==='1' ? 'checked' : '' }}><label class="form-check-label" for="overdue1">{{ trans('cruds.risk.fields.overdue_only') }}</label></div>
            </div>

            <div class="col-auto ms-auto">
                @if (Auth::User()->role === 1 || Auth::User()->role === 2)
                    <button class="btn btn-primary" data-href="/risk/create">
                        <span class="bi bi-plus-lg"></span>
                        {{ trans('common.new') }}
                    </button>
                @endif
            </div>
        </div>
    </div>

    <table data-order='[[{{ ($scoringConfig->usesMonarc() || $scoringConfig->usesLikelihood()) ? 6 : 5 }},"desc"]]' data-page-length="50"
        id="risks-table"
        data-title="Deming - {{ trans('cruds.risk.list') }} - {{ now()->format('d/m/Y') }}"
        class="table table-striped table-hover table-bordered datatable">
        <thead>
            <tr>
                <th data-priority="1">{{ trans("cruds.risk.fields.name") }}</th>
                <th class="dt-hidden">{{ trans("cruds.risk.fields.category") }}</th>
                <th class="dt-center">{{ trans("cruds.risk.fields.owner") }}</th>

                @if ($scoringConfig->usesMonarc())
                    <th class="dt-center">{{ trans("cruds.risk.fields.impact") }}</th>
                    <th class="dt-center">{{ trans("cruds.risk.fields.threat") }}</th>
                    <th class="dt-center">{{ trans("cruds.risk.fields.vulnerability") }}</th>
                @elseif ($scoringConfig->usesLikelihood())
                    <th class="dt-center">{{ trans("cruds.risk.fields.likelihood") }}</th>
                    <th class="dt-center">{{ trans("cruds.risk.fields.vulnerability") }}</th>
                    <th class="dt-center">{{ trans("cruds.risk.fields.impact") }}</th>
                @else
                    <th class="dt-center">{{ trans("cruds.risk.fields.probability") }}</th>
                    <th class="dt-center">{{ trans("cruds.risk.fields.impact") }}</th>
                @endif

                <th class="dt-center" data-priority="2">{{ trans("cruds.risk.fields.score") }}</th>

                <th class="dt-center">{{ trans("cruds.risk.fields.status") }}</th>
                @if ($scoringConfig->usesMonarc())
                    <th class="dt-center">{{ trans("cruds.risk.fields.residual_risk") }}</th>
                @endif
                <th class="dt-center">{{ trans("cruds.risk.fields.next_review") }}</th>
                <th class="dt-hidden status-comment">{{ trans("cruds.risk.fields.status_comment") }}</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($risks as $risk)
        <tr data-href="/risk/show/{{ $risk->id }}">
            {{-- Name --}}
            <td>{{ $risk->name }}</td>
            {{-- Category --}}
            <td>{{ $risk->category ?? '—' }}</td>
            {{-- Owner --}}
            <td class="dt-center">{{ $risk->owner?->name ?? '—' }}</td>

            @if ($scoringConfig->usesMonarc())
                <td class="dt-center">{{ $risk->impact }}</td>
                <td class="dt-center">{{ $risk->probability }}</td>
                <td class="dt-center">{{ $risk->vulnerability }}</td>
            @elseif ($scoringConfig->usesLikelihood())
                <td class="dt-center">{{ $risk->risk_likelihood }}</td>
                <td class="dt-center">{{ $risk->vulnerability }}</td>
                <td class="dt-center">{{ $risk->impact }}</td>
            @else
                <td class="dt-center">{{ $risk->probability }}</td>
                <td class="dt-center">{{ $risk->impact }}</td>
            @endif

            {{-- Score délégué au modèle Risk --}}
            @php
                $score     = $risk->computedScore($scoringConfig);
                $threshold = $scoringConfig->thresholdFor($score);
            @endphp
            <td class="dt-center" data-order="{{ (int) $score }}">
                <span class="badge"
                      style="background:{{ $threshold['color'] }};
                            color:{{ contrast_color($threshold['color']) }};
                            padding:2px 8px;
                            font-size:1rem">
                    {{ $score }}
                </span>
            </td>

            {{-- Status --}}
            <td class="dt-center">
                <span class="badge text-bg-{{ \App\Models\Risk::STATUS_COLORS[$risk->status] ?? 'secondary' }}" style="font-size:1rem;">
                    {{ \App\Models\Risk::statusLabel($risk->status) }}
                </span>
            </td>
            @if ($scoringConfig->usesMonarc())
            {{-- Résiduel --}}
            <td class="dt-center" data-order="{{ (int) ($risk->residual_risk ?? -1) }}">
                @if ($risk->residual_risk !== null)
                    @php
                        $residualThreshold = $scoringConfig->thresholdFor($risk->residual_risk);
                    @endphp
                    <span class="badge"
                          style="background:{{ $residualThreshold['color'] }};
                                color:{{ contrast_color($residualThreshold['color']) }};
                                padding:2px 8px;
                                font-size:1rem;">
                        {{ $risk->residual_risk }}
                    </span>
                @else
                    —
                @endif
            </td>
            @endif
            {{-- Review date --}}
            <td class="dt-center" style="white-space:nowrap">
                @if ($risk->next_review_at)
                    @if ($risk->is_overdue)
                        <font color="red"><b>{{ $risk->next_review_at->format('Y-m-d') }}</b></font>
                    @else
                        <font color="green">{{ $risk->next_review_at->format('Y-m-d') }}</font>
                    @endif
                @else
                    —
                @endif
            </td>
            <td class="status-comment"><pre>{{ $risk->status_comment }}</pre></td>
        </tr>
        @endforeach
        </tbody>
    </table>

</div>
</div>

{{-- Alignement de la table : par classe, car DataTables retire du DOM les colonnes masquées ou déplacées --}}
<style>
/* Colonnes centrées, que DataTables soit initialisé ou non */
#risks-table td.dt-center,
#risks-table th.dt-center {
    text-align: center !important;
}

/* Le commentaire reste aligné à gauche quelle que soit sa position */
#risks-table td.status-comment,
#risks-table th.status-comment {
    text-align: left !important;
}
</style>

<script @nonce>
document.addEventListener("DOMContentLoaded", () => {
    const getParam = (k) => new URLSearchParams(location.search).get(k) ?? '';

    function snapshotFilters() {
        return {
            threshold : document.getElementById('filter-threshold')?.value ?? getParam('threshold'),
            status  : document.getElementById('filter-status')?.value ?? getParam('status'),
            owner   : document.getElementById('filter-owner')?.value  ?? getParam('owner'),
            category: document.getElementById('filter-category')?.value ?? getParam('category'),
            overdue : document.getElementById('overdue1')?.checked ? '1' : '0',
        };
    }

    function navigateWithAll(patch = {}) {
        const next = new URL('/risk/index', location.origin);
        const all  = { ...snapshotFilters(), ...patch };
        for (const [k, v] of Object.entries(all)) {
            if (v == null || String(v) === '' || v === 'none') next.searchParams.delete(k);
            else next.searchParams.set(k, String(v));
        }
        if (next.toString() !== location.href) location.assign(next.toString());
    }

    const bindChange = (id, key) => {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('change', () => {
            navigateWithAll({ [key]: el.value });
        });
    };

    bindChange('filter-threshold', 'threshold');
    bindChange('filter-status', 'status');
    bindChange('filter-owner',  'owner');
    bindChange('filter-category', 'category');

    ['overdue0', 'overdue1'].forEach((id, i) => {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('change', () => {
            navigateWithAll({ overdue: String(i) });
        });
    });
});
</script>
@endsection