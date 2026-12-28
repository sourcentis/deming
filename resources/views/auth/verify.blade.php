@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">{{ trans('auth.verify_title') }}</div>

                <div class="card-body">
                    @if (session('resent'))
                        <div class="alert alert-success" role="alert">
                            {{ trans('auth.verify_sent') }}
                        </div>
                    @endif

                    {{ trans('auth.verify_check') }}
                    {{ trans('auth.verify_not_received') }}, <a href="{{ route('verification.resend') }}">{{ trans('auth.verify_request') }}</a>.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
