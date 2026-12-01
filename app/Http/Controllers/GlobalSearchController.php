<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GlobalSearchController extends Controller
{
    private $models = [
        \App\Models\Domain::class,
        \App\Models\Control::class,
        \App\Models\Measure::class,
    ];

    public function search(Request $request)
    {
        // Not for API
        abort_if(Auth::user()->isAPI(), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $term = $request->input('search');
        if ($term === null) {
            return redirect()->back();
        }

        $searchableData = [];

        foreach ($this->models as $model) {
            // Auditee only search on measures (audit instances)
            if (Auth::user()->isAuditee() && $model !== \App\Models\Measure::class) {
                continue;
            }

            $query = $model::query();
            $fields = $model::$searchable;

            // Only search the user's own assigned measures (audit instances), unless they see all data
            if ($model === \App\Models\Measure::class && !Auth::user()->seesAllData()) {
                $userId = Auth::id();
                $query = $query->where(function($q) use ($userId) {
                    $q->whereExists(function($subQ) use ($userId) {
                        $subQ->selectRaw(1)
                            ->from('measure_user')
                            ->whereColumn('measure_user.measure_id', 'measures.id')
                            ->where('measure_user.user_id', $userId);
                    })
                        ->orWhereExists(function($subQ) use ($userId) {
                            $subQ->selectRaw(1)
                                ->from('measure_user_group')
                                ->join('user_user_group', 'user_user_group.user_group_id', '=', 'measure_user_group.user_group_id')
                                ->whereColumn('measure_user_group.measure_id', 'measures.id')
                                ->where('user_user_group.user_id', $userId);
                        });
                });
            }

            $query = $query->where(function ($subQuery) use ($fields, $term) {
                foreach ($fields as $field) {
                    if ($field === reset($fields)) {
                        $subQuery = $subQuery->where($field, 'LIKE', '%' . $term . '%');
                    } else {
                        $subQuery = $subQuery->orWhere($field, 'LIKE', '%' . $term . '%');
                    }
                }
            });

            if ($model === \App\Models\Measure::class) {
                // Controls sorted by title, clause and plan date
                $query->orderBy('measures.name')
                    ->orderBy(
                        DB::table('controls')
                            ->join('control_measure', 'control_measure.control_id', '=', 'controls.id')
                            ->whereColumn('control_measure.measure_id', 'measures.id')
                            ->selectRaw('MIN(controls.clause)')
                    )
                    ->orderBy('measures.plan_date');
            } else {
                // newest first
                $query->orderBy('id', 'desc');
            }
            $results = $query->take(20)->get();

            foreach ($results as $result) {
                $parsedData = $result->only($fields);
                $parsedData['model'] = $model;
                $parsedData['fields'] = $fields;
                $formattedFields = [];

                foreach ($fields as $field) {
                    $formattedFields[$field] = Str::title(str_replace('_', ' ', $field));
                }

                $parsedData['fields_formated'] = $formattedFields;
                $parsedData['id'] = $result->id;
                $searchableData[] = $parsedData;
            }
        }

        return view('search', ['results' => $searchableData])
            ->with('search', $term);
    }
}
