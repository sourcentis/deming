@extends("layout")

@section("content")
<div class="p-3">
    <div class="card">
    <div class="card-header">@include('partials.help', ['page' => 'reports'])<i class="bi bi-graph-up"></i> {{ trans('cruds.exports.index') }}</div>
    <div class="card-body">

			@if (count($errors))
			<div class="form-group">
				<div class="alert alert-danger">
					<ul>
					@foreach ($errors->all() as $error)
						<li>{{ $error }}</li>
					@endforeach
					</ul>
				</div>
            </div>
			@endif

			<div class="row">
		        <div class="col-md-10 col-lg-5">
					<b>{{ trans('cruds.imports.title') }}</b>
                    /
                    <a href="/export/alices" target="_blank">{{ trans('cruds.imports.current') }}</a>
				</div>
			</div>

			<form action="/alice/import" method="post" enctype="multipart/form-data">
			@csrf
    			<div class="row">
    		        <div class="col-md-8 col-lg-4">
                        <div class="input-group">
                            <span class="input-group-text">{{ trans('common.select_model') }}</span>
                            <select class="form-select select2" name="model" id="model">
                                <option id="emptyOption"></option>
                                @foreach($models as $model)
                                    <option>{{ basename($model,'.xlsx') }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
    		        <div class="col-md-2 col-lg-1 text-md-end">
    				    <button type="submit" name="action" value="download" class="btn btn-info">
                                {{ trans("common.download") }}
                        </button>
    		        </div>
                </div>
    			<div class="row">
    		        <div class="col-md-10 col-lg-5">
                        {{ trans('cruds.imports.or') }}
                        <div class="input-group">
                            <span class="input-group-text">{{ trans('common.select_import_file') }}</span>
                            <input class="form-control" name="file" type="file" id="file">
                        </div>
    				</div>
    		    </div>
    			<div class="row">
    		        <div class="col-md-8 col-lg-4">
                        <input class="form-check-input" type="checkbox" name="clean" id="clean">
                        {{ trans('cruds.imports.remove_all') }}
                    </div>
                </div>
    			<div class="row">
    		        <div class="col-md-8 col-lg-4">
                        <input class="form-check-input" type="checkbox" name="test">
                        {{ trans('cruds.imports.fake') }}
                    </div>
    		        <div class="col-md-2 col-lg-1 text-md-end">
    				    <button type="submit" class="btn btn-success"
                            data-confirm-if="#clean" data-confirm="{{ trans('common.confirm_remove_all') }}">
                                {{ trans("common.import") }}
                        </button>
    		        </div>
                </div>

            </form>


			<div class="row">
		        <div class="col-md-10 col-lg-5">
		        	{{ trans('cruds.imports.format') }}
		        </div>
		    </div>
			<div class="row">
		        <div class="col-md-12 col-lg-6">

		    	<table 	class="table table-sm">
		    		<thead>
		        		<tr>
		        			<td>{{ trans('common.column') }}</td><td>{{ trans('common.name') }}</td><td>{{ trans('common.type') }}</td><td>{{ trans('common.description') }}</td>
		        		</tr>
		    		</thead>
		    		<tbody>
		        		<tr>
		        			<td>A</td><td>{{ trans('cruds.imports.framework') }}</td><td>string(32)</td>
		        			<td>
                                {{ trans('cruds.imports.framework_helper') }}
		        			</td>
		        		</tr>
		        		<tr>
		        			<td>B</td><td>{{ trans('cruds.imports.domain') }}</td><td>string(32)</td>
		        			<td>
		        				{{ trans('cruds.imports.domain_helper') }}
		        			</td>
		        		</tr>
		        		<tr>
		        			<td>C</td><td>{{ trans('cruds.imports.domain_description') }}</td><td>string(255)</td>
		        			<td>
                                {{ trans('cruds.imports.domain_description_helper') }}
		        			</td>
		        		</tr>
		        		<tr>
		        			<td>D</td><td>{{ trans('cruds.imports.clause') }}</td><td>string(32)</td>
		        			<td>
		        					{!! trans('cruds.imports.clause_helper') !!}
		        			</td>
		        		</tr>
		        		<tr>
		        			<td>E</td><td>{{ trans('cruds.imports.name') }}</td><td>string(255)</td><td>{{ trans('cruds.imports.name_helper') }}</td>
		        		</tr>
		        		<tr>
		        			<td>F</td><td>{{ trans('cruds.imports.description') }}</td><td>text</td><td>{{ trans('cruds.imports.description_helper') }}</td>
		        		</tr>
		        		<tr>
		        			<td>G</td><td>{{ trans('cruds.imports.attributes') }}</td><td>text</td><td>{{ trans('cruds.imports.attributes_helper') }}</td>
		        		</tr>
		        		<tr>
		        			<td>H</td><td>{{ trans('cruds.imports.input') }}</td><td>text</td><td>{{ trans('cruds.imports.input_helper') }}</td>
		        		</tr>
		        		<tr>
		        			<td>I</td><td>{{ trans('cruds.imports.model') }}</td><td>text</td><td>{{ trans('cruds.imports.model_helper') }}</td>
		        		</tr>
		        		<tr>
		        			<td>J</td><td>{{ trans('cruds.imports.indicator') }}</td><td>text</td><td>{{ trans('cruds.imports.indicator_helper') }}</td>
		        		</tr>
		        		<tr>
		        			<td>K</td><td>{{ trans('cruds.imports.action') }}</td><td>text</td><td>{{ trans('cruds.imports.action_helper') }}</td>
		        		</tr>
		        	</tbody>
		    	</table>

		        </div>
		    </div>

			<div class="row">
		        <div class="col-md-12 col-lg-6 text-danger">
		        	{{ trans('cruds.imports.warning') }}
		        </div>
		    </div>

		</div>
</div>
@endsection
