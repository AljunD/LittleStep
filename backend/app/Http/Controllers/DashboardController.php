<?php

namespace App\Http\Controllers;

use App\Models\ProgressRecord;
use App\Services\DashboardInsightsService;
use App\Services\EvaluationProgressService;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardInsightsService $insightsService, EvaluationProgressService $evaluationProgress)
    {
        $teacher = $request->user()?->teacher;
        if (! $teacher) {
            throw new HttpException(403, 'A teacher profile is required to view this dashboard.');
        }

        // Same scope as the Guardians page, so the count matches the list.
        $guardiansCount = $teacher->ownedGuardians()->count();

        // One record per child, without archived records and children. progress_records.status stays "in progress" until
        // all 3 evaluations are done, so the dashboard goes by each child's current evaluation instead.
        $progressRecords = $teacher->progressRecords()->whereHas('child')->with('child')->get();
        $currentRounds = $evaluationProgress->currentRounds($progressRecords->pluck('id')->all());
        $records = $progressRecords->map(function (ProgressRecord $record) use ($currentRounds, $teacher) {
            $current = $currentRounds[$record->id];

            return (object) [
                'id' => $record->id,
                'child_id' => $record->child_id,
                'child' => $record->child,
                'teacher' => $teacher,
                'evaluation_number' => $current['round'],
                // Registering a child already dates the 1st evaluation, so a pending one has no real date yet.
                'evaluation_date' => $current['status'] === 'pending' ? null : $record->getAttribute("evaluation_date_round_{$current['round']}")
                    ?? ($current['round'] === 1 ? $record->evaluation_date : null),
                'status' => $current['status'],
                'completed_domains' => $current['completed'],
                'finished_round' => $current['finished'],
                'created_at' => $record->created_at,
                'updated_at' => $record->updated_at,
            ];
        });

        $childrenCount = $records->count();
        // A finished evaluation still counts after the next one is started, so a child can be in both.
        $completedRecordsCount = $records->whereNotNull('finished_round')->count();
        $unfinishedRecordsCount = $records->where('status', '!=', 'completed')->count();

        $urgentAlertRecord = $records->where('status', 'pending')->sortBy('created_at')->first();
        $incompleteTasksQueue = $records->where('status', 'in_progress')->sortByDesc('updated_at')->take(2);
        $registryRecords = $records->sortBy([['evaluation_date', 'desc'], ['id', 'desc']])->take(10);

        $insights = $insightsService->for($teacher);

        return view('dashboard', compact(
            'guardiansCount',
            'childrenCount',
            'completedRecordsCount',
            'unfinishedRecordsCount',
            'urgentAlertRecord',
            'incompleteTasksQueue',
            'registryRecords',
            'insights'
        ));
    }
}
