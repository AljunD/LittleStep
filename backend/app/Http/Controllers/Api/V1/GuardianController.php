<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\EccdChecklistItem;
use App\Models\ProgressRecord;
use App\Services\EccdExpertSystem;
use App\Support\FormRules;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class GuardianController extends Controller
{
    public const DOMAIN_LABELS = EccdExpertSystem::DOMAIN_LABELS;

    private const ROUNDS = [1, 2, 3];

    public function profile(Request $request)
    {
        $guardian = $request->user()->guardian;

        return response()->json([
            'id' => $guardian->id,
            'first_name' => $guardian->first_name,
            'middle_name' => $guardian->middle_name,
            'last_name' => $guardian->last_name,
            'email' => $request->user()->email,
            'sex' => $guardian->sex,
            'contact_number' => $guardian->contact_number,
            'relationship_to_child' => $guardian->relationship_to_child,
            'address' => FormRules::formatAddress($guardian->address),
        ], 200);
    }

    public function contacts(Request $request)
    {
        $children = $request->user()->guardian->children()
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'middle_name', 'last_name']);

        return response()->json($children->map(function (Child $child) {
            $teacher = $this->latestProgressRecord($child)?->teacher;

            return [
                'child' => [
                    'id' => $child->id,
                    'first_name' => $child->first_name,
                    'middle_name' => $child->middle_name,
                    'last_name' => $child->last_name,
                ],
                'teacher' => $teacher ? [
                    'first_name' => $teacher->first_name,
                    'middle_name' => $teacher->middle_name,
                    'last_name' => $teacher->last_name,
                    'contact_number' => $teacher->contact_number,
                ] : null,
            ];
        })->values(), 200);
    }

    public function children(Request $request)
    {
        $children = $request->user()->guardian->children()
            ->get(['id', 'first_name', 'middle_name', 'last_name', 'sex', 'date_of_birth', 'photo_path'])
            ->map(fn (Child $child) => [
                'id' => $child->id,
                'first_name' => $child->first_name,
                'middle_name' => $child->middle_name,
                'last_name' => $child->last_name,
                'sex' => $child->sex,
                'date_of_birth' => $child->date_of_birth,
                'photo_url' => $child->photo_path
                    ? 'api/v1/guardian/children/'.$child->id.'/photo'
                    : null,
            ]);

        return response()->json($children, 200);
    }

    public function dashboard(Request $request, int $id, EccdExpertSystem $expert)
    {
        $guardian = $request->user()->guardian;
        abort_unless($guardian, 404);

        $child = $guardian->children()->findOrFail($id);
        $progressRecord = $this->latestProgressRecord($child);
        $domainRows = $progressRecord ? $this->domainRows($progressRecord) : collect();
        $roundLastUpdated = $this->lastUpdatedByRound($domainRows);

        $rounds = [];
        foreach (self::ROUNDS as $round) {
            $computed = $progressRecord
                ? $expert->compute($progressRecord, $round)
                : null;

            $rounds[$round] = [
                'date' => $computed['evaluation_date'] ?? null,
                'completed_domains' => $computed
                    ? count(array_filter($computed['raw_scores'], fn ($score) => $score !== null))
                    : 0,
                'standard_score' => $computed['standard_score'] ?? null,
                'standard_score_label' => $computed['standard_score_label'] ?? null,
                'interpretation' => $computed['interpretation']['overall'] ?? null,
                'last_updated_at' => $roundLastUpdated[$round]?->toIso8601String(),
                'domains' => [],
            ];

            foreach (self::DOMAIN_LABELS as $domainKey => $label) {
                $rounds[$round]['domains'][$domainKey] = [
                    'label' => $label,
                    'raw_score' => $computed['raw_scores'][$domainKey] ?? null,
                    'scaled_score' => $computed['scaled_scores'][$domainKey] ?? null,
                ];
            }
        }

        $lastUpdated = $this->lastUpdatedByDomain($domainRows);

        $recentActivity = array_map(
            fn (string $domainKey) => [
                'domain' => $domainKey,
                'label' => self::DOMAIN_LABELS[$domainKey],
                'last_updated_at' => $lastUpdated[$domainKey]?->toIso8601String(),
            ],
            array_keys(self::DOMAIN_LABELS)
        );
        usort($recentActivity, fn (array $a, array $b) => ($lastUpdated[$b['domain']]?->getTimestamp() ?? 0)
            <=> ($lastUpdated[$a['domain']]?->getTimestamp() ?? 0));

        return response()->json([
            'child' => [
                'id' => $child->id,
                'first_name' => $child->first_name,
                'middle_name' => $child->middle_name,
                'last_name' => $child->last_name,
                'sex' => $child->sex,
                'date_of_birth' => $child->date_of_birth,
                'photo_url' => $child->photo_path
                    ? 'api/v1/guardian/children/'.$child->id.'/photo'
                    : null,
            ],
            'progress' => [
                'status' => $progressRecord?->status ?? 'not_started',
                'evaluation_number' => $progressRecord?->evaluation_number,
                'latest_round' => $this->latestRound($rounds),
                'rounds' => $rounds,
                'recent_activity' => $recentActivity,
            ],
        ]);
    }

    public function domain(Request $request, int $id, string $domain, EccdExpertSystem $expert)
    {
        abort_unless(array_key_exists($domain, self::DOMAIN_LABELS), 404);

        $guardian = $request->user()->guardian;
        abort_unless($guardian, 404);

        $child = $guardian->children()->findOrFail($id);
        $progressRecord = $this->latestProgressRecord($child);

        $domainRows = $progressRecord
            ? $this->domainRows($progressRecord)->filter(fn ($row) => $row->checklistItem?->domain === $domain)
            : collect();

        $results = [];
        foreach ($domainRows as $row) {
            $result = $row->results->first();
            $results[$row->checklist_item_id][$row->evaluation_round] = $result ? [
                'present' => $expert->normalizePresentValue($result->present),
                'comments' => $result->comments,
            ] : null;
        }

        $items = EccdChecklistItem::query()
            ->where('domain', $domain)
            ->orderBy('item_number')
            ->orderBy('id')
            ->get(['id', 'item_number', 'activity'])
            ->map(fn (EccdChecklistItem $item) => [
                'id' => $item->id,
                'item_number' => $item->item_number,
                'activity' => $item->activity,
                'results' => array_combine(
                    self::ROUNDS,
                    array_map(fn (int $round) => $results[$item->id][$round] ?? null, self::ROUNDS)
                ),
            ])
            ->values();

        $rounds = [];
        foreach (self::ROUNDS as $round) {
            $computed = $progressRecord ? $expert->compute($progressRecord, $round) : null;

            $scaledScore = $computed['scaled_scores'][$domain] ?? null;
            $rounds[$round] = [
                'date' => $computed['evaluation_date'] ?? null,
                'raw_score' => $computed['raw_scores'][$domain] ?? null,
                'scaled_score' => $scaledScore,
                'interpretation' => $scaledScore === null ? null : $expert->interpretScaledScore($scaledScore),
                'assessed_items' => $items->filter(fn (array $item) => $item['results'][$round] !== null)->count(),
            ];
        }

        return response()->json([
            'child' => [
                'id' => $child->id,
                'first_name' => $child->first_name,
                'middle_name' => $child->middle_name,
                'last_name' => $child->last_name,
            ],
            'domain' => [
                'key' => $domain,
                'label' => self::DOMAIN_LABELS[$domain],
            ],
            'progress' => [
                'status' => $progressRecord?->status ?? 'not_started',
                'latest_round' => $this->latestRound($rounds),
                'last_updated_at' => $this->lastUpdatedByDomain($domainRows)[$domain]?->toIso8601String(),
                'rounds' => $rounds,
            ],
            'items' => $items,
            'skills_to_practice' => $progressRecord ? ($expert->skillsToPractice($progressRecord)[$domain] ?? null) : null,
        ]);
    }

    public function insights(Request $request, int $id, EccdExpertSystem $expert)
    {
        $guardian = $request->user()->guardian;
        abort_unless($guardian, 404);

        $child = $guardian->children()->findOrFail($id);
        $progressRecord = $this->latestProgressRecord($child);

        $rounds = [];
        foreach ($progressRecord ? self::ROUNDS : [] as $round) {
            $explanation = $expert->explainRound($progressRecord, $round);
            if ($explanation['evaluation_date'] !== null) {
                $rounds[$round] = ['round' => $round] + $explanation;
            }
        }

        return response()->json([
            'child' => [
                'id' => $child->id,
                'first_name' => $child->first_name,
                'middle_name' => $child->middle_name,
                'last_name' => $child->last_name,
            ],
            'latest_round' => array_key_last($rounds),
            'rounds' => array_values($rounds),
            'skills_to_practice' => $progressRecord ? (object) $expert->skillsToPractice($progressRecord) : (object) [],
        ]);
    }

    private function latestProgressRecord(Child $child): ?ProgressRecord
    {
        return ProgressRecord::query()
            ->where('child_id', $child->id)
            ->latest('updated_at')
            ->first();
    }

    /** The latest evaluation with a test date, or null when the child hasn't been evaluated yet. */
    private function latestRound(array $rounds): ?int
    {
        return array_key_last(array_filter($rounds, fn (array $round) => $round['date'] !== null));
    }

    private function domainRows(ProgressRecord $progressRecord): Collection
    {
        return $progressRecord->domains()
            ->with(['checklistItem:id,domain', 'results'])
            ->get();
    }

    private function lastUpdatedByDomain(Collection $domainRows): array
    {
        return $this->lastUpdatedBy($domainRows, array_keys(self::DOMAIN_LABELS), fn ($row) => $row->checklistItem?->domain);
    }

    private function lastUpdatedByRound(Collection $domainRows): array
    {
        return $this->lastUpdatedBy($domainRows, self::ROUNDS, fn ($row) => $row->evaluation_round);
    }

    /** When results were last recorded under each key. Skills the teacher left unmarked have a row too, so those don't count. */
    private function lastUpdatedBy(Collection $domainRows, array $keys, callable $keyOf): array
    {
        $lastUpdated = array_fill_keys($keys, null);

        foreach ($domainRows as $row) {
            $key = $keyOf($row) ?? '';
            if ($row->results->isEmpty() || ! array_key_exists($key, $lastUpdated)) {
                continue;
            }

            foreach ([$row->updated_at, ...$row->results->pluck('updated_at')] as $time) {
                if ($time !== null && ($lastUpdated[$key] === null || $time->gt($lastUpdated[$key]))) {
                    $lastUpdated[$key] = $time;
                }
            }
        }

        return $lastUpdated;
    }

    public function showChild(Request $request, $id)
    {
        $child = Child::where('guardian_id', $request->user()->guardian->id)
            ->findOrFail($id);

        return response()->json([
            'id' => $child->id,
            'first_name' => $child->first_name,
            'middle_name' => $child->middle_name,
            'last_name' => $child->last_name,
            'sex' => $child->sex,
            'date_of_birth' => $child->date_of_birth,
            'address' => FormRules::formatAddress($child->address) ?: null,
            'handedness' => $child->handedness,
            'is_studying' => (bool) $child->is_studying,
            'school_name' => $child->school_name,
            'fathers_name' => $child->fathers_name,
            'fathers_age' => $child->fathers_age,
            'fathers_occupation' => $child->fathers_occupation,
            'fathers_education' => $child->fathers_education,
            'mothers_name' => $child->mothers_name,
            'mothers_age' => $child->mothers_age,
            'mothers_occupation' => $child->mothers_occupation,
            'mothers_education' => $child->mothers_education,
            'number_of_siblings' => $child->number_of_siblings,
            'birth_order' => $child->birth_order,
            'photo_url' => $child->photo_path
                ? 'api/v1/guardian/children/'.$child->id.'/photo'
                : null,
        ], 200);
    }

    public function photo(Request $request, int $id)
    {
        $guardian = $request->user()->guardian;
        abort_unless($guardian, 404);

        $child = $guardian->children()->findOrFail($id);
        abort_unless($child->photo_path, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($child->photo_path), 404);
        $mimeType = $disk->mimeType($child->photo_path);
        abort_unless(in_array($mimeType, ['image/jpeg', 'image/png', 'image/gif'], true), 404);

        return $disk->response($child->photo_path, null, [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }
}
