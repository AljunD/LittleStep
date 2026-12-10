<?php

use App\Models\ProgressRecord;
use App\Services\EccdExpertSystem;
use Illuminate\Database\Migrations\Migration;

/*
 * A sum of scaled scores below 29 or above 98 (outside the standard-score table) used to be saved with no
 * interpretation, which left those children out of the dashboard's Class Insights and Monitoring Schedule.
 * Re-save only those rounds; every other saved score stays as it is.
 */
return new class extends Migration
{
    public function up(): void
    {
        $expert = app(EccdExpertSystem::class);

        ProgressRecord::withTrashed()
            ->with(['child' => fn ($query) => $query->withTrashed()])
            ->each(function (ProgressRecord $record) use ($expert) {
                if (! $record->child?->date_of_birth) {
                    return;
                }

                foreach ([1, 2, 3] as $round) {
                    $computed = $expert->compute($record, $round);
                    if ($computed['standard_score'] === null && $computed['standard_score_label'] !== null) {
                        $expert->saveScores($record, $round, $computed);
                    }
                }
            });
    }

    public function down(): void
    {
        // Nothing to undo: the affected rounds were only re-scored.
    }
};
