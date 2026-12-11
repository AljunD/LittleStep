<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Domain;
use App\Models\DomainResult;
use App\Models\DomainScore;
use App\Models\EccdChecklistItem;
use App\Models\Guardian;
use App\Models\ProgressRecord;
use App\Models\Teacher;
use App\Models\User;
use App\Services\EccdExpertSystem;
use Closure;
use Database\Seeders\ECCDChecklistSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExpertSystemInsightsTest extends TestCase
{
    use RefreshDatabase;

    private User $teacherUser;

    private Teacher $teacher;

    private User $guardianUser;

    private Child $child;

    private ProgressRecord $record;

    private array $items = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacherUser = User::factory()->create(['role' => 'teacher']);
        $this->teacher = Teacher::create([
            'user_id' => $this->teacherUser->id,
            'first_name' => 'Taylor',
            'middle_name' => null,
            'last_name' => 'Teacher',
            'sex' => 'Female',
            'contact_number' => '09170000000',
            'address' => 'Teacher address',
        ]);
        $this->guardianUser = User::factory()->create(['role' => 'guardian', 'email_verified_at' => now()]);
        $guardian = Guardian::create([
            'user_id' => $this->guardianUser->id,
            'first_name' => 'Casey',
            'middle_name' => null,
            'last_name' => 'Guardian',
            'sex' => 'Female',
            'contact_number' => '09170000001',
            'address' => 'Guardian address',
            'relationship_to_child' => 'Mother',
        ]);
        $this->child = Child::create([
            'guardian_id' => $guardian->id,
            'first_name' => 'Jordan',
            'middle_name' => null,
            'last_name' => 'Child',
            'sex' => 'Female',
            'date_of_birth' => '2022-01-10',
            'address' => 'Child address',
            'handedness' => 'right',
            'is_studying' => false,
        ]);
        $this->record = ProgressRecord::create([
            'child_id' => $this->child->id,
            'teacher_id' => $this->teacher->id,
            'evaluation_date' => '2026-10-01',
            'evaluation_date_round_1' => '2026-10-01',
            'evaluation_number' => 1,
            'status' => 'in_progress',
        ]);

        foreach (array_keys(EccdExpertSystem::DOMAIN_LABELS) as $domainKey) {
            foreach ([1, 2] as $number) {
                $this->items[$domainKey][] = EccdChecklistItem::create([
                    'domain' => $domainKey,
                    'activity' => "{$domainKey} activity {$number}",
                    'item_number' => $number,
                ]);
            }
        }
    }

    private function answer(EccdChecklistItem $item, string $present, int $round = 1): void
    {
        $domain = Domain::create([
            'progress_record_id' => $this->record->id,
            'checklist_item_id' => $item->id,
            'evaluation_round' => $round,
            'status' => 'completed',
        ]);
        DomainResult::create(['domain_id' => $domain->id, 'present' => $present]);
    }

    public function test_the_explanation_matches_the_computed_scores_step_by_step(): void
    {
        [$first, $second] = $this->items['gross_motor'];
        $this->answer($first, 'check');
        $this->answer($second, 'hyphen');
        $this->answer($this->items['fine_motor'][0], 'check');

        $expert = app(EccdExpertSystem::class);
        $computed = $expert->compute($this->record->fresh(), 1);
        $explanation = $expert->explainRound($this->record->fresh(), 1);

        foreach (array_keys(EccdExpertSystem::DOMAIN_LABELS) as $domainKey) {
            $this->assertSame($computed['raw_scores'][$domainKey], $explanation['domains'][$domainKey]['raw_score']);
            $this->assertSame($computed['scaled_scores'][$domainKey], $explanation['domains'][$domainKey]['scaled_score']);
        }

        $this->assertSame(1, $explanation['domains']['gross_motor']['raw_score']);
        $this->assertSame(['2/2', '1/2'], [
            $explanation['domains']['gross_motor']['items_answered'].'/'.$explanation['domains']['gross_motor']['items_total'],
            $explanation['domains']['fine_motor']['items_answered'].'/'.$explanation['domains']['fine_motor']['items_total'],
        ]);
        $this->assertNull($explanation['domains']['fine_motor']['raw_score']);
        $this->assertSame('4.1–5.0', $explanation['age']['band']);
        $this->assertSame(1, $explanation['scored_domains']);
        $this->assertCount(6, $explanation['steps']);
        $this->assertStringContainsString('every month counted as 30 days', $explanation['steps'][0]);
        $this->assertStringContainsString('Not all items are answered yet', implode(' ', $explanation['warnings']));
        $this->assertNull($explanation['standard_score']);
    }

    public function test_the_explanation_warns_when_the_age_is_outside_childs_record_2(): void
    {
        $this->child->update(['date_of_birth' => '2025-01-01']);
        $this->answer($this->items['gross_motor'][0], 'check');

        $explanation = app(EccdExpertSystem::class)->explainRound($this->record->fresh(), 1);

        $this->assertNull($explanation['age']['band']);
        $this->assertStringContainsString("outside Child's Record 2", implode(' ', $explanation['warnings']));
    }

    public function test_domain_interpretations_use_the_technical_manual_table_6_wording(): void
    {
        $expert = app(EccdExpertSystem::class);

        $this->assertSame('Suggest significant delay', $expert->interpretScaledScore(2));
        $this->assertSame('Suggest slight delay', $expert->interpretScaledScore(5));
        $this->assertSame('Average development', $expert->interpretScaledScore(10));
        $this->assertSame('Suggest slightly advanced development', $expert->interpretScaledScore(15));
        $this->assertSame('Suggest highly advanced development', $expert->interpretScaledScore(18));
        $this->assertSame('Suggest slight delay', $expert->interpret(null, ['gross_motor' => 4])['per_domain']['gross_motor']);
    }

    public function test_skills_to_practise_come_from_the_latest_round_each_domain_was_assessed(): void
    {
        [$first, $second] = $this->items['gross_motor'];
        $this->answer($first, 'hyphen', 1);
        $this->answer($second, 'check', 1);
        $this->answer($first, 'check', 2);
        $this->answer($second, 'hyphen', 2);
        $this->answer($this->items['cognitive'][0], 'check', 1);

        $skills = app(EccdExpertSystem::class)->skillsToPractice($this->record);

        $this->assertSame(['gross_motor'], array_keys($skills));
        $this->assertSame(2, $skills['gross_motor']['round']);
        $this->assertSame(['gross_motor activity 2'], array_column($skills['gross_motor']['items'], 'activity'));
    }

    public function test_the_live_preview_scores_the_form_without_saving_and_matches_what_is_saved(): void
    {
        $this->answer($this->items['fine_motor'][0], 'check');
        $this->answer($this->items['fine_motor'][1], 'check');
        [$first, $second] = $this->items['gross_motor'];
        $marks = [$first->id => [1 => 'check'], $second->id => [1 => 'hyphen']];
        $domainRowsBefore = Domain::count();

        $preview = $this->actingAs($this->teacherUser)->postJson(route('progress.preview'), [
            'child_id' => $this->child->id,
            'domain' => 'gross_motor',
            'assessment_date' => '2026-10-01',
            'results' => $marks,
        ])->assertOk()
            ->assertJsonPath('round', 1)
            ->assertJsonPath('domain.key', 'gross_motor')
            ->assertJsonPath('domain.items_answered', 2)
            ->assertJsonPath('domain.raw_score', 1)
            ->assertJsonPath('explanation.domains.fine_motor.raw_score', 2)
            ->assertJsonPath('explanation.scored_domains', 2)
            ->json();

        $this->assertSame($domainRowsBefore, Domain::count(), 'The preview must not save anything.');

        $this->actingAs($this->teacherUser)->post(route('progress.store'), [
            'child_id' => $this->child->id,
            'domain' => 'gross_motor',
            'assessment_date' => '2026-10-01',
            'results' => $marks,
        ])->assertRedirect();

        $saved = app(EccdExpertSystem::class)->compute($this->record->fresh(), 1);
        $this->assertSame($saved['raw_scores']['gross_motor'], $preview['domain']['raw_score']);
        $this->assertSame($saved['scaled_scores']['gross_motor'], $preview['domain']['scaled_score']);
    }

    public function test_the_live_preview_is_limited_to_the_teachers_own_children_and_valid_input(): void
    {
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        Teacher::create([
            'user_id' => $otherTeacher->id,
            'first_name' => 'Other',
            'middle_name' => null,
            'last_name' => 'Teacher',
            'sex' => 'Male',
            'contact_number' => '09170000009',
            'address' => 'Elsewhere',
        ]);

        $this->actingAs($otherTeacher)->postJson(route('progress.preview'), [
            'child_id' => $this->child->id,
            'domain' => 'gross_motor',
        ])->assertNotFound();

        $this->actingAs($this->teacherUser)->postJson(route('progress.preview'), [
            'child_id' => $this->child->id,
            'domain' => 'not_a_domain',
            'results' => [$this->items['gross_motor'][0]->id => [1 => 'maybe']],
        ])->assertUnprocessable()->assertJsonValidationErrors(['domain', 'results.'.$this->items['gross_motor'][0]->id.'.1']);

        $this->actingAs($this->teacherUser)->postJson(route('progress.preview'), [
            'child_id' => $this->child->id,
            'domain' => 'gross_motor',
            'assessment_date' => '2021-01-01',
        ])->assertUnprocessable()->assertJsonValidationErrors('assessment_date');
    }

    public function test_the_evaluation_form_and_record_page_show_the_interactive_sections(): void
    {
        $this->answer($this->items['gross_motor'][0], 'check');
        $this->answer($this->items['gross_motor'][1], 'hyphen');

        $this->actingAs($this->teacherUser)
            ->get(route('progress.create', ['child_id' => $this->child->id, 'domain' => 'gross_motor']))
            ->assertOk()
            ->assertSee('id="live-preview"', false)
            ->assertSee(route('progress.preview'), false);

        $this->actingAs($this->teacherUser)
            ->get(route('progress.show', $this->record->id))
            ->assertOk()
            ->assertSee('How Was This Computed?')
            ->assertSee('every month counted as 30 days')
            ->assertSee('Focus Items for the Next Evaluation')
            ->assertSee('gross_motor activity 2');
    }

    public function test_the_conversion_tables_are_the_technical_manual_tables_the_engine_scores_with(): void
    {
        $expert = app(EccdExpertSystem::class);

        $younger = $expert->scaledScoreTable('3.1-4.0');
        $this->assertSame(range(1, 19), array_keys($younger));
        $this->assertSame(array_keys(EccdExpertSystem::DOMAIN_LABELS), array_keys($younger[1]));
        $this->assertSame([0, 3], $younger[1]['gross_motor']);
        $this->assertNull($younger[4]['gross_motor']);
        $this->assertSame([0, 0], $younger[3]['cognitive']);
        $this->assertSame([19, 21], $younger[19]['cognitive']);
        $this->assertSame([13, 13], $expert->scaledScoreTable('4.1-5.0')[13]['gross_motor']);
        $this->assertSame([0, 7], $expert->scaledScoreTable('5.1-5.11')[5]['expressive_language']);

        // Every raw score shown converts back to its row's scaled score, so the page and the scoring cannot disagree.
        foreach (['3.1-4.0', '4.1-5.0', '5.1-5.11'] as $band) {
            foreach ($expert->scaledScoreTable($band) as $scaled => $rawRanges) {
                foreach (array_filter($rawRanges) as $domainKey => [$lowest, $highest]) {
                    foreach (range($lowest, $highest) as $raw) {
                        $this->assertSame($scaled, $expert->convertToScaledScores([$domainKey => $raw], ['band' => $band])[$domainKey]);
                    }
                }
            }
        }

        $standard = $expert->standardScoreTable();
        $this->assertSame(range(29, 98), array_keys($standard));
        $this->assertSame([37, 129, 138], [$standard[29], $standard[92], $standard[98]]);
        foreach ($standard as $sum => $standardScore) {
            $this->assertSame($standardScore, $expert->convertToStandardScore($sum));
        }

        $this->expectException(InvalidArgumentException::class);
        $expert->scaledScoreTable('6.0-7.0');
    }

    public function test_the_conversion_tables_mark_where_each_evaluation_scored(): void
    {
        $evaluation = $this->officialChecklistScorer();

        // Born 2022-01-10. The 1st evaluation has every item ✓, which sums to 103: above the standard-score table.
        $tables = app(EccdExpertSystem::class)->conversionTables([
            1 => $evaluation('2025-12-15', [13, 11, 27, 5, 8, 21, 24]),
            2 => $evaluation('2026-09-20', [9, 7, 22, 4, 7, 12, 20]),
            3 => $evaluation('2026-12-20', [9, 9, 24, 5, 8, 15, 22]),
        ]);

        $this->assertSame([1 => '3y 11m'], $tables['age_bands']['3.1-4.0']['ages']);
        $this->assertSame([2 => '4y 8m', 3 => '4y 11m'], $tables['age_bands']['4.1-5.0']['ages']);
        $this->assertSame([], $tables['age_bands']['5.1-5.11']['ages']);
        $this->assertSame([1], $tables['age_bands']['3.1-4.0']['rows'][19]['cognitive']['rounds']);
        $this->assertSame(['raw' => [9, 9], 'rounds' => [2, 3]], $tables['age_bands']['4.1-5.0']['rows'][7]['gross_motor']);
        $this->assertSame([2], $tables['age_bands']['4.1-5.0']['rows'][7]['fine_motor']['rounds']);
        $this->assertSame([3], $tables['age_bands']['4.1-5.0']['rows'][10]['fine_motor']['rounds']);
        $marked = fn (array $band) => array_sum(array_map(fn (array $cells) => count(array_filter(array_column($cells, 'rounds'))), $band['rows']));
        $this->assertSame(7, $marked($tables['age_bands']['3.1-4.0']));
        $this->assertSame(13, $marked($tables['age_bands']['4.1-5.0']), 'Gross Motor shares one cell for both evaluations.');
        $this->assertSame(0, $marked($tables['age_bands']['5.1-5.11']));

        $this->assertSame([1 => 103, 2 => 59, 3 => 73], $tables['standard_scores']['sums']);
        $this->assertSame([1 => ['sum' => 103, 'standard' => 'above 138', 'interpretation' => 'Suggest highly advanced development']], $tables['standard_scores']['outside']);
        $this->assertSame(['standard' => 81, 'rounds' => [2]], $tables['standard_scores']['rows'][59]);
        $this->assertSame(['standard' => 101, 'rounds' => [3]], $tables['standard_scores']['rows'][73]);

        $this->assertSame([
            ['min' => 1, 'max' => 3, 'interpretation' => 'Suggest significant delay'],
            ['min' => 4, 'max' => 6, 'interpretation' => 'Suggest slight delay'],
            ['min' => 7, 'max' => 13, 'interpretation' => 'Average development'],
            ['min' => 14, 'max' => 16, 'interpretation' => 'Suggest slightly advanced development'],
            ['min' => 17, 'max' => 19, 'interpretation' => 'Suggest highly advanced development'],
        ], $tables['scaled_interpretations']);
        $this->assertSame([
            ['min' => null, 'max' => 69, 'interpretation' => 'Suggest significant delay in overall development', 'sums' => [null, 51], 'rounds' => []],
            ['min' => 70, 'max' => 79, 'interpretation' => 'Suggest slight delay in overall development', 'sums' => [52, 58], 'rounds' => []],
            ['min' => 80, 'max' => 119, 'interpretation' => 'Average overall development', 'sums' => [59, 85], 'rounds' => [2, 3]],
            ['min' => 120, 'max' => 129, 'interpretation' => 'Suggests slightly advanced development', 'sums' => [86, 92], 'rounds' => []],
            ['min' => 130, 'max' => null, 'interpretation' => 'Suggest highly advanced development', 'sums' => [93, null], 'rounds' => [1]],
        ], $tables['standard_interpretations']);
    }

    public function test_a_sum_outside_the_standard_score_table_gets_a_bound_and_its_certain_interpretation(): void
    {
        $expert = app(EccdExpertSystem::class);
        $this->assertNull($expert->standardScoreLabel(null));
        $this->assertSame(['below 37', '37', '138', 'above 138'], array_map(
            fn (int $sum) => $expert->standardScoreLabel($sum),
            [28, 29, 98, 99]
        ));

        // Every item ✓ at 3y 11m sums to 103, above the table's highest sum (98).
        $above = $this->officialChecklistScorer()('2025-12-15', [13, 11, 27, 5, 8, 21, 24]);
        $this->assertSame(103, $above['sum_scaled_score']);
        $this->assertNull($above['standard_score'], 'The manual gives no number above 138, so none is made up.');
        $this->assertSame('above 138', $above['standard_score_label']);
        $this->assertSame('Suggest highly advanced development', $above['interpretation']['overall']);
        $this->assertSame('highly_advanced', $above['interpretation']['code']);
    }

    public function test_a_sum_below_the_standard_score_table_is_scored_saved_and_shown_as_below_37(): void
    {
        // Born 2022-01-10 and tested 2026-10-01: 4y 8m. Raw 2 everywhere sums to 12, below the table's lowest sum (29).
        foreach ($this->items as $items) {
            foreach ($items as $item) {
                $this->answer($item, 'check');
            }
        }
        $expert = app(EccdExpertSystem::class);
        $computed = $expert->compute($this->record->fresh(), 1);

        $this->assertSame(12, $computed['sum_scaled_score']);
        $this->assertNull($computed['standard_score']);
        $this->assertSame('below 37', $computed['standard_score_label']);
        $this->assertSame('Suggest significant delay in overall development', $computed['interpretation']['overall']);
        $this->assertSame('monitor_3m', $computed['interpretation']['code']);

        $explanation = $expert->explainRound($this->record->fresh(), 1);
        $this->assertSame('below 37', $explanation['standard_score_label']);
        $this->assertSame('Suggest significant delay in overall development', $explanation['overall']);
        $this->assertCount(6, $explanation['steps']);
        $this->assertStringStartsWith('Standard score: below 37, which means: Suggest significant delay in overall development.', $explanation['steps'][5]);

        // Saved with its interpretation, so the dashboard's Monitoring Schedule counts the child.
        $expert->saveScores($this->record, 1, $computed);
        $this->assertSame(7, DomainScore::where('progress_record_id', $this->record->id)->where('interpretation_code', 'monitor_3m')->whereNull('standard_score')->count());

        $this->actingAs($this->teacherUser)
            ->get(route('progress.show', $this->record->id))
            ->assertOk()
            ->assertSee('Standard score below 37 — Suggest significant delay in overall development')
            ->assertSee("1st evaluation: the sum of scaled scores (12) is below this table's lowest sum (29).")
            ->assertSee('so it is recorded as <strong>below 37</strong>: Suggest significant delay in overall development.', false);

        $this->actingAs($this->teacherUser)
            ->get(route('children.show', $this->child->id))
            ->assertOk()
            ->assertSee('below 37');

        Sanctum::actingAs($this->guardianUser, ['*']);
        $this->getJson("/api/v1/guardian/children/{$this->child->id}/dashboard")
            ->assertOk()
            ->assertJsonPath('progress.rounds.1.standard_score', null)
            ->assertJsonPath('progress.rounds.1.standard_score_label', 'below 37')
            ->assertJsonPath('progress.rounds.1.interpretation', 'Suggest significant delay in overall development');
        $this->getJson("/api/v1/guardian/children/{$this->child->id}/insights")
            ->assertOk()
            ->assertJsonPath('rounds.0.standard_score_label', 'below 37')
            ->assertJsonPath('rounds.0.overall', 'Suggest significant delay in overall development');
    }

    public function test_the_standard_scores_chart_puts_each_x_in_the_column_for_the_childs_age(): void
    {
        EccdChecklistItem::query()->forceDelete();
        $this->seed(ECCDChecklistSeeder::class);
        $itemsByDomain = EccdChecklistItem::orderBy('id')->get()->groupBy('domain');
        $this->record->update(['evaluation_date_round_2' => '2026-12-20', 'evaluation_date_round_3' => '2027-03-01']);

        // Born 2022-01-10: 4y 8m (sum 59 → 81), 4y 11m (sum 73 → 101), then 5y 1m (sum 66 → 91).
        foreach ([1 => [9, 7, 22, 4, 7, 12, 20], 2 => [9, 9, 24, 5, 8, 15, 22], 3 => [11, 10, 25, 5, 8, 18, 22]] as $round => $rawScores) {
            foreach (array_keys(EccdExpertSystem::DOMAIN_LABELS) as $index => $domainKey) {
                foreach ($itemsByDomain[$domainKey]->values() as $position => $item) {
                    $this->answer($item, $position < $rawScores[$index] ? 'check' : 'hyphen', $round);
                }
            }
        }

        $html = $this->actingAs($this->teacherUser)->get(route('progress.show', $this->record->id))->assertOk()->getContent();

        // Columns are 3 years & 1 month, 4 years, 5 years. Both 4-year-old evaluations share the middle column, side by side.
        foreach ([1 => '46.83%; top: 343.65px', 2 => '53.17%; top: 256.65px', 3 => '83.33%; top: 300.15px'] as $round => $position) {
            $this->assertMatchesRegularExpression('/data-standard-mark="'.$round.'"\s+style="left: '.preg_quote($position, '/').';"/', $html);
        }
        $this->assertMatchesRegularExpression('/data-standard-dates="0">\s*<span>MM \/ DD \/ YYYY<\/span>/', $html);
        $this->assertMatchesRegularExpression('/data-standard-dates="1">\s*<span[^>]*>10\/01\/2026<\/span>\s*<span[^>]*>12\/20\/2026<\/span>/', $html);
        $this->assertMatchesRegularExpression('/data-standard-dates="2">\s*<span[^>]*>03\/01\/2027<\/span>/', $html);
    }

    public function test_the_migration_rescores_saved_rounds_whose_sum_is_outside_the_table(): void
    {
        foreach ($this->items as $items) {
            foreach ($items as $item) {
                $this->answer($item, 'check');
            }
        }
        $expert = app(EccdExpertSystem::class);
        // How the round was saved before the fix: the sum of 12 had no interpretation.
        $expert->saveScores($this->record, 1, ['interpretation' => ['code' => null]] + $expert->compute($this->record->fresh(), 1));
        $this->assertSame(0, DomainScore::whereNotNull('interpretation_code')->count());

        (require database_path('migrations/2026_12_10_000000_rescore_sums_outside_the_standard_score_table.php'))->up();

        $this->assertSame(7, DomainScore::where('progress_record_id', $this->record->id)->where('interpretation_code', 'monitor_3m')->count());
    }

    /** Scores raw scores (in DOMAIN_LABELS order) on the official 109-item checklist for a child born 2022-01-10. */
    private function officialChecklistScorer(): Closure
    {
        EccdChecklistItem::query()->forceDelete();
        $this->seed(ECCDChecklistSeeder::class);
        $itemsByDomain = EccdChecklistItem::orderBy('id')->get()->groupBy('domain');
        $expert = app(EccdExpertSystem::class);

        return function (string $testDate, array $rawScores) use ($itemsByDomain, $expert) {
            $answers = [];
            foreach (array_keys(EccdExpertSystem::DOMAIN_LABELS) as $index => $domainKey) {
                foreach ($itemsByDomain[$domainKey]->values() as $position => $item) {
                    $answers[$item->id] = $position < $rawScores[$index] ? 'check' : 'hyphen';
                }
            }

            return $expert->computeFromAnswers('2022-01-10', $testDate, $answers);
        };
    }

    public function test_the_record_page_shows_the_conversion_tables_with_the_childs_scores_marked(): void
    {
        foreach ($this->items as $items) {
            foreach ($items as $item) {
                $this->answer($item, 'check');
            }
        }

        // Born 2022-01-10 and tested 2026-10-01: 4y 8m, so the 4.1–5.0 table. Raw 2 everywhere sums to 12 scaled points.
        $this->actingAs($this->teacherUser)
            ->get(route('progress.show', $this->record->id))
            ->assertOk()
            ->assertSee('Score Conversion Tables')
            ->assertSee('href="#scaled-score-tables"', false)
            ->assertSee('id="scaled-score-tables"', false)
            ->assertSee('href="#standard-score-table"', false)
            ->assertSee('id="standard-score-table"', false)
            ->assertSee('Table 6. Interpretation of the Scaled Scores')
            ->assertSee('Interpretation of Standard Score or Development Index')
            ->assertSee('data-child-score="cognitive"', false)
            ->assertSee('data-sums-outside-table', false)
            ->assertSee('51 and below')
            ->assertSee('93 and above')
            ->assertViewHas('conversionTables', fn (array $tables) => $tables['age_bands']['4.1-5.0']['ages'] === [1 => '4y 8m']
                && $tables['age_bands']['4.1-5.0']['rows'][3]['cognitive']['rounds'] === [1]
                && $tables['age_bands']['4.1-5.0']['rows'][1]['gross_motor']['rounds'] === [1]
                && $tables['standard_scores']['outside'][1]['standard'] === 'below 37'
                && $tables['standard_interpretations'][0]['rounds'] === [1]);
    }

    public function test_the_age_is_subtracted_the_way_the_manual_shows_it(): void
    {
        $expert = app(EccdExpertSystem::class);

        // The manual's example: 2001-03-12 − 1998-05-17 = 2 years 9 months 25 days, borrowing a month (30 days) and a year (12 months).
        $this->assertSame([
            'tested' => ['year' => 2001, 'month' => 3, 'day' => 12],
            'birth' => ['year' => 1998, 'month' => 5, 'day' => 17],
            'age' => ['years' => 2, 'months' => 9, 'days' => 25],
            'borrowed_month' => true,
            'borrowed_year' => true,
        ], $expert->ageSubtraction('1998-05-17', '2001-03-12'));
        $this->assertSame(['years' => 2, 'months' => 9, 'days' => 25, 'label' => '2y 9m'], array_intersect_key(
            $expert->computeAge('1998-05-17', '2001-03-12'),
            array_flip(['years', 'months', 'days', 'label'])
        ));

        $sameDay = $expert->ageSubtraction('2022-01-10', '2026-10-20');
        $this->assertSame([4, 9, 10, false, false], [...array_values($sameDay['age']), $sameDay['borrowed_month'], $sameDay['borrowed_year']]);

        $this->expectException(InvalidArgumentException::class);
        $expert->ageSubtraction('2026-10-20', '2026-10-19');
    }

    public function test_how_was_this_computed_works_out_each_step_and_holds_the_conversion_tables(): void
    {
        foreach ($this->items as $items) {
            foreach ($items as $item) {
                $this->answer($item, 'check');
            }
        }

        // Born 2022-01-10 and tested 2026-10-01: 4y 8m 21d (a month borrowed). Raw 2 in every domain sums to 12 scaled points.
        $this->actingAs($this->teacherUser)
            ->get(route('progress.show', $this->record->id))
            ->assertOk()
            ->assertSeeInOrder(['data-expert-explanation', 'data-scoring-procedure', 'data-explanation-round="1"', 'data-conversion-tables', 'data-focus-items'], false)
            ->assertSeeInOrder(['How Was This Computed?', 'The ECCD Scoring Procedure', 'Each Evaluation, Step by Step', 'Score Conversion Tables', 'Focus Items for the Next Evaluation'])
            ->assertSee('Each month is 30 days')
            ->assertSee('Scaled scores range from 1 to 19, with a mean of 10 and a standard deviation of 3.')
            ->assertSee('Standard scores have a mean of 100 and a standard deviation of 15.')
            ->assertSee('The checklist has 14 items: Gross Motor 2, Fine Motor 2')
            ->assertSee('raw score (0–2)')
            ->assertSee('id="age-band-4-1-5-0"', false)
            ->assertSee('href="#age-band-4-1-5-0"', false)
            ->assertSee('id="scaled-score-interpretation"', false)
            ->assertSee('id="standard-score-interpretation"', false)
            // Step 1, subtracted as in the manual.
            ->assertSee('1 is less than 10, so 1 month is borrowed as 30 days:')
            ->assertSee('1 + 30 − 10 = 21.')
            ->assertSee('10 − 1 (lent to the days) = 9.')
            ->assertSee('9 − 1 = 8.')
            ->assertSee('2026 − 2022 = 4.')
            ->assertSee('<strong>4 years 8 months 21 days</strong>', false)
            // Steps 2 and 3: raw 2 is in the 4.1–5.0 table's 0–5 Gross Motor row (scaled 1) and 2–3 Cognitive row (scaled 3).
            ->assertSee('data-table-row="gross_motor">0–5<', false)
            ->assertSee('data-table-row="cognitive">2–3<', false)
            // Steps 4 to 6.
            ->assertSee('= <strong>12</strong>.', false)
            ->assertSee("a sum of 12 is below the table's sums (29 to 98),", false)
            ->assertSee('recorded as <strong>below 37</strong>', false)
            ->assertSee('below 37 is in the "69 and below" row of the', false)
            ->assertSee('A "below 37" result has no exact number, so it is not marked on the Standard Scores chart.', false);
    }

    public function test_edit_record_is_reachable_from_the_list_the_record_page_and_each_section(): void
    {
        $edit = route('progress.edit', $this->record->id);

        $this->actingAs($this->teacherUser)
            ->get(route('progress.index'))
            ->assertOk()
            ->assertSee('href="'.$edit.'"', false);

        $record = $this->actingAs($this->teacherUser)->get(route('progress.show', $this->record->id))->assertOk();
        $record->assertSee('Edit Record')
            ->assertSee('href="'.$edit.'#assessment-dates"', false)
            ->assertSee('href="'.$edit.'#observation-notes"', false);
        foreach (array_keys(EccdExpertSystem::DOMAIN_LABELS) as $domainKey) {
            $record->assertSee('href="'.$edit.'#domain-'.$domainKey.'"', false);
        }

        $form = $this->actingAs($this->teacherUser)->get($edit)->assertOk();
        $form->assertSee('id="assessment-dates"', false)->assertSee('id="observation-notes"', false);
        foreach (array_keys(EccdExpertSystem::DOMAIN_LABELS) as $domainKey) {
            $form->assertSee('id="domain-'.$domainKey.'"', false);
        }
    }

    public function test_the_record_page_and_the_list_show_the_same_evaluation_status(): void
    {
        foreach ($this->items['gross_motor'] as $item) {
            $this->answer($item, 'check');
        }

        $this->actingAs($this->teacherUser)
            ->get(route('progress.show', $this->record->id))
            ->assertOk()
            ->assertSee('1st Evaluation · In Progress')
            ->assertSee('1/7 domains completed')
            ->assertSee('October 01, 2026')
            ->assertSee('1st of 3')
            ->assertDontSee('In Progress View');

        $this->actingAs($this->teacherUser)
            ->get(route('progress.index'))
            ->assertOk()
            ->assertSee('In Progress')
            ->assertSee('1/7 domains completed')
            ->assertSee('2026-10-01');

        foreach (array_keys(EccdExpertSystem::DOMAIN_LABELS) as $domainKey) {
            foreach ($this->items[$domainKey] as $item) {
                if ($domainKey !== 'gross_motor') {
                    $this->answer($item, 'check');
                }
            }
        }

        $this->actingAs($this->teacherUser)
            ->get(route('progress.show', $this->record->id))
            ->assertSee('1st Evaluation · Completed')
            ->assertSee('7/7 domains completed');
    }

    public function test_guardians_get_the_explanation_and_skills_for_their_own_child_only(): void
    {
        $this->answer($this->items['gross_motor'][0], 'check');
        $this->answer($this->items['gross_motor'][1], 'hyphen');
        Sanctum::actingAs($this->guardianUser, ['*']);

        $this->getJson("/api/v1/guardian/children/{$this->child->id}/insights")
            ->assertOk()
            ->assertJsonPath('latest_round', 1)
            ->assertJsonPath('rounds.0.round', 1)
            ->assertJsonPath('rounds.0.domains.gross_motor.raw_score', 1)
            ->assertJsonPath('rounds.0.age.band', '4.1–5.0')
            ->assertJsonCount(6, 'rounds.0.steps')
            ->assertJsonPath('skills_to_practice.gross_motor.items.0.activity', 'gross_motor activity 2')
            ->assertJsonMissingPath('child.address');

        $this->getJson("/api/v1/guardian/children/{$this->child->id}/domains/gross_motor")
            ->assertOk()
            ->assertJsonPath('skills_to_practice.round', 1)
            ->assertJsonPath('skills_to_practice.items.0.activity', 'gross_motor activity 2')
            ->assertJsonPath('progress.rounds.1.interpretation', fn ($value) => $value === null || is_string($value));

        $otherGuardian = Guardian::create([
            'user_id' => User::factory()->create(['role' => 'guardian'])->id,
            'first_name' => 'Other',
            'middle_name' => null,
            'last_name' => 'Guardian',
            'sex' => 'Male',
            'contact_number' => '09170000008',
            'address' => 'Elsewhere',
            'relationship_to_child' => 'Father',
        ]);
        $otherChild = $otherGuardian->children()->create([
            'first_name' => 'Riley',
            'last_name' => 'Other',
            'sex' => 'Male',
            'date_of_birth' => '2022-05-01',
            'handedness' => 'left',
            'is_studying' => false,
        ]);

        $this->getJson("/api/v1/guardian/children/{$otherChild->id}/insights")->assertNotFound();
    }

    public function test_the_app_gets_no_evaluation_date_until_something_is_answered(): void
    {
        Sanctum::actingAs($this->guardianUser, ['*']);
        $seen = function () {
            $dashboard = $this->getJson("/api/v1/guardian/children/{$this->child->id}/dashboard")->assertOk();
            $domain = $this->getJson("/api/v1/guardian/children/{$this->child->id}/domains/gross_motor")->assertOk();
            $insights = $this->getJson("/api/v1/guardian/children/{$this->child->id}/insights")->assertOk();

            return [
                $dashboard->json('progress.latest_round'), $dashboard->json('progress.rounds.1.date'),
                $domain->json('progress.latest_round'), $domain->json('progress.rounds.1.date'),
                $insights->json('latest_round'), $insights->json('rounds.*.evaluation_date'),
            ];
        };

        // Registering the child already dated the 1st evaluation.
        $this->assertSame([null, null, null, null, null, []], $seen());

        $this->answer($this->items['gross_motor'][0], 'check');

        $this->assertSame([1, '2026-10-01', 1, '2026-10-01', 1, ['2026-10-01']], $seen());
    }

    public function test_insights_for_a_child_without_a_progress_record_are_empty_not_an_error(): void
    {
        $this->record->forceDelete();
        Sanctum::actingAs($this->guardianUser, ['*']);

        $this->getJson("/api/v1/guardian/children/{$this->child->id}/insights")
            ->assertOk()
            ->assertJsonPath('latest_round', null)
            ->assertJsonCount(0, 'rounds')
            ->assertExactJson([
                'child' => [
                    'id' => $this->child->id,
                    'first_name' => 'Jordan',
                    'middle_name' => null,
                    'last_name' => 'Child',
                ],
                'latest_round' => null,
                'rounds' => [],
                'skills_to_practice' => [],
            ]);
    }
}
