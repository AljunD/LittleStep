<?php

namespace App\Services;

use App\Models\Domain;
use App\Models\EccdChecklistItem;
use App\Models\ProgressRecord;

/**
 * How far each progress record's three evaluations (rounds) are. The Progress pages, the dashboard and the child
 * profile share it, so they always agree on a child's current evaluation.
 */
class EvaluationProgressService
{
    /**
     * Each record's status per domain and round: Completed (every checklist item answered), In Progress or Pending
     * (nothing answered, even if the domain was saved).
     *
     * @param  array<int>  $recordIds
     * @return array<int, array<string, array<int, string>>> record id => domain key => round => status
     */
    public function domainStatuses(array $recordIds): array
    {
        $itemCounts = EccdChecklistItem::query()->groupBy('domain')->selectRaw('domain, COUNT(*) as total')->pluck('total', 'domain');

        $answered = "domains.status = 'completed' AND EXISTS (
            SELECT 1 FROM domain_results
            WHERE domain_results.domain_id = domains.id
                AND domain_results.present IN ('check', 'hyphen')
                AND domain_results.deleted_at IS NULL
        )";
        $counts = Domain::query()
            ->join('eccd_checklist_items', 'domains.checklist_item_id', '=', 'eccd_checklist_items.id')
            ->whereNull('eccd_checklist_items.deleted_at')
            ->whereIn('domains.progress_record_id', $recordIds)
            ->groupBy('domains.progress_record_id', 'eccd_checklist_items.domain', 'domains.evaluation_round')
            ->select('domains.progress_record_id', 'eccd_checklist_items.domain', 'domains.evaluation_round')
            ->selectRaw("COUNT(*) as saved, SUM(CASE WHEN {$answered} THEN 1 ELSE 0 END) as answered")
            ->toBase()
            ->get()
            ->keyBy(fn ($row) => "{$row->progress_record_id}.{$row->domain}.{$row->evaluation_round}");

        $statuses = [];
        foreach ($recordIds as $recordId) {
            foreach (array_keys(EccdExpertSystem::DOMAIN_LABELS) as $domain) {
                $total = (int) $itemCounts->get($domain, 0);
                foreach ([1, 2, 3] as $round) {
                    $row = $counts->get("{$recordId}.{$domain}.{$round}");
                    $statuses[$recordId][$domain][$round] = match (true) {
                        $row === null, (int) $row->answered === 0 => 'Pending',
                        (int) $row->saved === $total && (int) $row->answered === $total => 'Completed',
                        default => 'In Progress',
                    };
                }
            }
        }

        return $statuses;
    }

    /** Whether anything is answered yet in one evaluation (round) of a record. */
    public function hasStarted(int $recordId, int $round): bool
    {
        return array_diff(array_column($this->domainStatuses([$recordId])[$recordId], $round), ['Pending']) !== [];
    }

    /** The record's "Date administered". Null until something is marked or noted: registering a child already fills it in. */
    public function dateAdministered(ProgressRecord $record): ?string
    {
        return $record->domainObservation || $this->hasStarted($record->id, 1) ? $record->evaluation_date : null;
    }

    /**
     * Each record's current evaluation: the latest round with anything answered (round 1 when nothing is yet).
     * "completed" counts its finished domains. "finished" is the latest round with every domain completed, if there is
     * one; starting the next round doesn't change it.
     *
     * @param  array<int>  $recordIds
     * @return array<int, array{round: int, status: string, completed: int, finished: ?int}> by record id
     */
    public function currentRounds(array $recordIds): array
    {
        return array_map(function (array $domains) {
            $round = 1;
            foreach ($domains as $statuses) {
                foreach ($statuses as $number => $status) {
                    if ($status !== 'Pending') {
                        $round = max($round, $number);
                    }
                }
            }

            $counts = array_count_values(array_column($domains, $round));
            $completed = $counts['Completed'] ?? 0;

            return [
                'round' => $round,
                'status' => match (true) {
                    $completed === count($domains) => 'completed',
                    ($counts['Pending'] ?? 0) === count($domains) => 'pending',
                    default => 'in_progress',
                },
                'completed' => $completed,
                'finished' => collect([3, 2, 1])->first(fn (int $number) => array_unique(array_column($domains, $number)) === ['Completed']),
            ];
        }, $this->domainStatuses($recordIds));
    }
}
