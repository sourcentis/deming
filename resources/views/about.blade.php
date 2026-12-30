@extends("layout")

@section("content")
<div class="p-3">
    <div class="card">
    <div class="card-header">@include('partials.help', ['page' => 'about'])<i class="bi bi-question-circle"></i> {{ trans('about.title') }}</div>
    <div class="card-body">
        <div class="container-fluid px-0">
            <div class="row">
                <div class="col-md-8 col-lg-4 text-center">
                    <img src="/images/deming.png" alt="Deming" width="400" class="img-fluid"/>
                </div>
                <div class="col-md-12 col-lg-7">
                    <p>{{ trans('about.description') }}</p>

                    <h2>{{ trans('about.features_title') }}</h2>
                    <ul>
                        <li>{{ trans('about.feature_performance') }}</li>
                        <li>{{ trans('about.feature_planning') }}</li>
                        <li>{{ trans('about.feature_reports') }}</li>
                    </ul>

                    <h2>{{ trans('about.open_source_title') }}</h2>

                    <p>{{!! trans('about.open_source_desc') !!}}</p>
                </div>
            </div>
        </div>
    </div>
    </div>
</div>
@endsection