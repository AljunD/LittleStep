<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Domain;
use App\Models\DomainScore;
use App\Models\EccdChecklistItem;
use App\Models\Guardian;
use App\Models\ProgressRecord;
use App\Models\Teacher;
use App\Models\User;
use App\Services\DashboardInsightsService;
use App\Services\EccdExpertSystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class DashboardInsightsTest extends TestCase
{
    use RefreshDatabase;

    private array $items = [];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-19 09:00:00');

        foreach (array_keys(EccdExpertSystem::DOMAIN_LABELS) as $domain) {
            $this->items[$domain] = EccdChecklistItem::create(['domain' => $domain, 'activity' => 'Item', 'item_number' => 1]);
        }
    }

    private function makeTeacher(string $firstName): array
    {
        /** @var User $user */
        $user = User::factory()->create(['role' => 'teacher']);
        $teacher = Teacher::create([
            'user_id' => $user->id, 'first_name' => $firstName, 'middle_name' => null, 'last_name' => 'Teacher',
            'sex' => 'Female', 'contact_number' => '09170000000', 'address' => 'Teacher address',
        ]);

        return [$user, $teacher];
    }

    /** A record whose rounds are given as [round => [evaluation date, interpretation code, scaled score for every domain]]. */
    private function scoredChild(Teacher $teacher, string $firstName, array $rounds): ProgressRecord
    {
        $guardian = Guardian::create([
            'user_id' => User::factory()->create(['role' => 'guardian'])->id, 'first_name' => 'Casey', 'middle_name' => null,
            'last_name' => 'Guardian', 'sex' => 'Female', 'contact_number' => '09170000001', 'address' => 'Guardian address',
            'relationship_to_child' => 'Mother',
        ]);
        $child = Child::create([
            'guardian_id' => $guardian->id, 'first_name' => $firstName, 'middle_name' => null, 'last_name' => 'Child',
            'sex' => 'Female', 'date_of_birth' => '2022-01-15', 'address' => 'Child address', 'handedness' => 'right', 'is_studying' => false,
        ]);
        $record = ProgressRecord::create(['child_id' => $child->id, 'teacher_id' => $teacher->id, 'evaluation_date' => $rounds[1][0], 'evaluation_number' => count($rounds), 'status' => 'completed']);

        foreach ($rounds as $round => [$date, $code, $scaled]) {
            $record->update(["evaluation_date_round_{$round}" => $date]);
            foreach ($this->items as $key => $item) {
                $score = is_array($scaled) ? ($scaled[$key] ?? null) : $scaled;
                if ($score === null) {
                    continue;
                }
                $domain = Domain::create(['progress_record_id' => $record->id, 'checklist_item_id' => $item->id, 'evaluation_round' => $round]);
                DomainScore::create([
                    'progress_record_id' => $record->id, 'domain_id' => $domain->id, 'raw_score' => 1,
                    'scaled_score' => $score, 'standard_score' => 100, 'interpretation_code' => $code,
                ]);
            }
        }

        return $record;
    }

    /** An unfinished record, given how many of the 7 domains are answered in each round: [round => domains]. */
    private function childBeingEvaluated(Teacher $teacher, string $firstName, array $answeredDomains): ProgressRecord
    {
        $this->travel(1)->minutes();
        $record = $this->scoredChild($teacher, $firstName, [1 => ['2026-09-01', null, []]]);
        $record->update(['status' => 'in_progress']);

        foreach ($answeredDomains as $round => $count) {
            foreach (array_slice($this->items, 0, $count) as $item) {
                Domain::create([
                    'progress_record_id' => $record->id, 'checklist_item_id' => $item->id, 'evaluation_round' => $round, 'status' => 'completed',
                ])->results()->create(['present' => 'check']);
            }
        }

        return $record;
    }

    private function needsAttention(User $user): string
    {
        $html = $this->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();

        return Str::between($html, 'Needs Attention', 'Class Insights');
    }

    public function test_needs_attention_shows_the_current_evaluation_and_leaves_out_completed_ones(): void
    {
        [$user, $teacher] = $this->makeTeacher('Taylor');
        $this->childBeingEvaluated($teacher, 'Ana', [1 => 3]);
        $this->childBeingEvaluated($teacher, 'Ben', [1 => 7, 2 => 2]);
        // Newest, but their current evaluation is done: they must not take the two places either.
        $this->childBeingEvaluated($teacher, 'Cara', [1 => 7]);
        $this->childBeingEvaluated($teacher, 'Dana', [1 => 7, 2 => 7]);

        $card = $this->needsAttention($user);

        $this->assertStringContainsString('Ana Child', preg_replace('/\s+/', ' ', $card));
        $this->assertStringContainsString('Evaluation no. 1 · 3 of 7 domains completed', $card);
        $this->assertStringContainsString('Evaluation no. 2 · 2 of 7 domains completed', $card);
        $this->assertStringNotContainsString('Cara', $card);
        $this->assertStringNotContainsString('Dana', $card);
    }

    public function test_the_record_cards_count_finished_evaluations_and_match_the_lists_they_open(): void
    {
        [$user, $teacher] = $this->makeTeacher('Taylor');
        [, $otherTeacher] = $this->makeTeacher('Other');
        $this->childBeingEvaluated($teacher, 'Ana', [1 => 7]);
        $this->childBeingEvaluated($teacher, 'Ben', [1 => 7, 2 => 7, 3 => 7])->update(['status' => 'completed']);
        // Cara's finished 1st evaluation still counts although her 2nd one is started, so she is on both cards.
        $this->childBeingEvaluated($teacher, 'Cara', [1 => 7, 2 => 3])->update(['evaluation_date_round_2' => '2026-10-05']);
        $this->childBeingEvaluated($teacher, 'Dana', [])->update(['status' => 'pending']);
        $this->childBeingEvaluated($teacher, 'Hana', [1 => 6]);
        $this->childBeingEvaluated($teacher, 'Eli', [1 => 7, 2 => 2])->delete();
        $this->childBeingEvaluated($teacher, 'Finn', [1 => 7, 2 => 2])->child->delete();
        $this->childBeingEvaluated($otherTeacher, 'Gia', [1 => 7, 2 => 2]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertViewHas('completedRecordsCount', 3)
            ->assertViewHas('unfinishedRecordsCount', 3);

        // Each list shows the evaluation that put the child on it.
        $listed = fn (string $status) => $this->get(route('progress.index', ['status' => $status]))->assertOk()->viewData('children')
            ->map(fn ($child) => [$child->first_name, $child->current_evaluation_round, $child->current_round_status, $child->completed_domains_count, $child->current_round_date])
            ->all();
        $this->assertSame([
            ['Ana', 1, 'completed', 7, '2026-09-01'],
            ['Ben', 3, 'completed', 7, null],
            ['Cara', 1, 'completed', 7, '2026-09-01'],
        ], $listed('completed'));
        $this->assertSame([
            ['Cara', 2, 'in_progress', 3, '2026-10-05'],
            ['Dana', 1, 'pending', 0, null],
            ['Hana', 1, 'in_progress', 6, '2026-09-01'],
        ], $listed('unfinished'));
    }

    public function test_recent_evaluations_show_each_childs_current_evaluation(): void
    {
        [$user, $teacher] = $this->makeTeacher('Taylor');
        // Saving the Edit Record form moves the saved number on to 2 although the 2nd evaluation hasn't started.
        $this->childBeingEvaluated($teacher, 'Ana', [1 => 7])->update(['evaluation_number' => 2]);
        $this->childBeingEvaluated($teacher, 'Ben', [1 => 7, 2 => 3])->update(['evaluation_date_round_2' => '2026-10-05']);
        $this->childBeingEvaluated($teacher, 'Cara', []);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSeeInOrder(['Recent Evaluations', 'Ben Child', 'Oct 05, 2026', '3/7 domains completed', 'Ana Child', 'Sep 01, 2026', '7/7 domains completed', 'Cara Child', '—', '0/7 domains completed']);

        $this->assertSame(
            [['Ben', 2, 'in_progress'], ['Ana', 1, 'completed'], ['Cara', 1, 'pending']],
            $response->viewData('registryRecords')->map(fn ($record) => [$record->child->first_name, $record->evaluation_number, $record->status])->values()->all()
        );
    }

    public function test_insights_keep_a_finished_evaluation_until_the_next_one_is_finished_too(): void
    {
        [, $teacher] = $this->makeTeacher('Taylor');
        $record = $this->scoredChild($teacher, 'Ana', [1 => ['2026-03-01', 'monitor_3m', 3], 2 => ['2026-09-01', null, ['gross_motor' => 12]]]);

        $insights = app(DashboardInsightsService::class)->for($teacher);

        $this->assertSame(1, $insights['overall']['monitor_3m']['count']);
        $this->assertSame(['2026-06-01', 1], [$insights['follow_ups'][0]->due_on->toDateString(), $insights['follow_ups'][0]->round]);
        $this->assertSame([3.0], array_values(array_unique(array_column($insights['domains'], 'average'))));

        // Once the 2nd evaluation has an overall result too, it takes over.
        $record->domainScores()->whereRelation('domain', 'evaluation_round', 2)->update(['interpretation_code' => 'average']);
        $insights = app(DashboardInsightsService::class)->for($teacher);

        $this->assertSame([0, 1], [$insights['overall']['monitor_3m']['count'], $insights['overall']['average']['count']]);
        $this->assertSame(0, $insights['follow_ups_total']);
    }

    public function test_needs_attention_is_empty_when_every_current_evaluation_is_completed(): void
    {
        [$user, $teacher] = $this->makeTeacher('Taylor');
        $this->childBeingEvaluated($teacher, 'Ana', [1 => 7]);

        $this->assertStringContainsString('All caught up.', $this->needsAttention($user));

        // Starting the 2nd evaluation brings the child back.
        $this->childBeingEvaluated($teacher, 'Ben', [1 => 7, 2 => 1]);

        $this->assertStringContainsString('Evaluation no. 2 · 1 of 7 domains completed', $this->needsAttention($user));
    }

    public function test_the_dashboard_shows_class_insights_instead_of_recent_activity(): void
    {
        [$user] = $this->makeTeacher('Taylor');

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Recent Activity')
            ->assertSee('Class Insights')
            ->assertSee('No scored evaluations yet.');
    }

    public function test_domains_are_ordered_by_need_then_lowest_average_with_unscored_domains_last(): void
    {
        [$user, $teacher] = $this->makeTeacher('Taylor');
        $this->scoredChild($teacher, 'Ana', [1 => ['2026-09-01', 'average', ['gross_motor' => 3, 'fine_motor' => 12, 'self_help' => 9]]]);
        $this->scoredChild($teacher, 'Ben', [1 => ['2026-09-02', 'average', ['gross_motor' => 4, 'fine_motor' => 13, 'self_help' => 8]]]);

        $domains = app(DashboardInsightsService::class)->for($teacher)['domains'];

        $this->assertSame(
            ['gross_motor', 'self_help', 'fine_motor', 'receptive_language', 'expressive_language', 'cognitive', 'social_emotional'],
            array_column($domains, 'key')
        );
        $this->assertSame([3.5, 8.5, 12.5, null], [$domains[0]['average'], $domains[1]['average'], $domains[2]['average'], $domains[3]['average']]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }

    public function test_insights_use_each_childs_latest_round_and_only_the_teachers_active_records(): void
    {
        [$user, $teacher] = $this->makeTeacher('Taylor');
        [, $otherTeacher] = $this->makeTeacher('Other');

        // Average in round 1, then significant delay in round 2: only round 2 counts. Re-check is due 3 months after it.
        $ana = $this->scoredChild($teacher, 'Ana', [1 => ['2026-03-01', 'average', 10], 2 => ['2026-06-01', 'monitor_3m', 3]]);
        // Slight delay evaluated recently: re-check due in 6 months, not overdue.
        $ben = $this->scoredChild($teacher, 'Ben', [1 => ['2026-09-01', 'monitor_6m', 5]]);
        $this->scoredChild($teacher, 'Cara', [1 => ['2026-09-15', 'slightly_advanced', 15]]);
        $this->scoredChild($otherTeacher, 'Dana', [1 => ['2026-01-01', 'monitor_3m', 2]]);
        $this->scoredChild($teacher, 'Eli', [1 => ['2026-01-01', 'monitor_3m', 2]])->delete();

        $insights = app(DashboardInsightsService::class)->for($teacher);

        $this->assertSame(3, $insights['scored_children']);
        $this->assertSame(
            ['monitor_3m' => 1, 'monitor_6m' => 1, 'average' => 0, 'slightly_advanced' => 1, 'highly_advanced' => 0],
            array_map(fn (array $band) => $band['count'], $insights['overall'])
        );

        $domain = $insights['domains'][0];
        $this->assertSame(3, $domain['scored']);
        $this->assertSame(2, $domain['needs_support']);
        $this->assertSame(round((3 + 5 + 15) / 3, 1), $domain['average']);

        $this->assertSame(2, $insights['follow_ups_total']);
        [$first, $second] = $insights['follow_ups']->all();
        $this->assertSame([$ana->id, '2026-09-01', true], [$first->record_id, $first->due_on->toDateString(), $first->overdue]);
        $this->assertSame([$ben->id, '2027-03-01', false], [$second->record_id, $second->due_on->toDateString(), $second->overdue]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Based on the latest scored evaluation of 3 children.')
            ->assertSee('2 of 3 need support')
            ->assertSee('Overdue · Sep 01, 2026')
            ->assertSee('Due Mar 01, 2027')
            ->assertSee(route('progress.show', $ana->id))
            ->assertDontSee('Dana Child')
            ->assertDontSee('Eli Child');
    }
}
