<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\EccdChecklistItem;
use App\Models\Guardian;
use App\Models\ProgressRecord;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ChildsRecord2Report;
use App\Services\EccdExpertSystem;
use App\Services\EvaluationProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** The domain evaluation form and Edit Record: which evaluation they save, on what date, and when they refuse to. */
class EvaluationFormTest extends TestCase
{
    use RefreshDatabase;

    private Child $child;

    private ProgressRecord $record;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-09-15 09:00:00');

        $user = User::factory()->create(['role' => 'teacher']);
        $teacher = Teacher::create([
            'user_id' => $user->id, 'first_name' => 'Taylor', 'middle_name' => null, 'last_name' => 'Teacher',
            'sex' => 'Female', 'contact_number' => '09170000000', 'address' => 'Teacher Address',
        ]);
        $guardian = Guardian::create([
            'user_id' => User::factory()->create(['role' => 'guardian'])->id, 'first_name' => 'Casey', 'middle_name' => null,
            'last_name' => 'Guardian', 'sex' => 'Female', 'contact_number' => '09170000001', 'address' => 'Guardian Address',
            'relationship_to_child' => 'Mother',
        ]);
        $this->child = Child::create([
            'guardian_id' => $guardian->id, 'first_name' => 'Jordan', 'middle_name' => null, 'last_name' => 'Child',
            'sex' => 'Female', 'date_of_birth' => '2022-07-01', 'address' => null, 'handedness' => 'right', 'is_studying' => false,
        ]);
        // As Add Guardian saves it: registering the child dates the 1st evaluation.
        $this->record = ProgressRecord::create([
            'child_id' => $this->child->id, 'teacher_id' => $teacher->id, 'evaluation_date' => '2026-06-01',
            'evaluation_date_round_1' => '2026-06-01', 'evaluation_number' => 1, 'status' => 'pending',
        ]);
        foreach (array_keys(EccdExpertSystem::DOMAIN_LABELS) as $domain) {
            foreach ([1, 2] as $number) {
                EccdChecklistItem::create(['domain' => $domain, 'activity' => "Item {$number}", 'item_number' => $number]);
            }
        }
        $this->actingAs($user);
    }

    private function form(string $domain = 'gross_motor'): TestResponse
    {
        return $this->get(route('progress.create', ['child_id' => $this->child->id, 'domain' => $domain]));
    }

    /** Saves one answer for every item of a domain, in the given evaluation. No answer leaves the form empty. */
    private function evaluate(string $domain, int $round, ?string $answer = 'check', ?string $date = null): TestResponse
    {
        $items = EccdChecklistItem::ofType($domain)->pluck('id');

        return $this->from(route('progress.create', ['child_id' => $this->child->id, 'domain' => $domain]))->post(route('progress.store'), [
            'child_id' => $this->child->id, 'domain' => $domain, 'assessment_date' => $date ?? now()->toDateString(),
            'results' => $answer === null ? [] : $items->mapWithKeys(fn (int $id) => [$id => [$round => $answer]])->all(),
        ]);
    }

    private function finishEvaluation(int $round, ?string $date = null): void
    {
        foreach (array_keys(EccdExpertSystem::DOMAIN_LABELS) as $domain) {
            $this->evaluate($domain, $round, date: $date)->assertSessionHas('success');
        }
    }

    private function currentEvaluation(): array
    {
        return app(EvaluationProgressService::class)->currentRounds([$this->record->id])[$this->record->id];
    }

    private function dateField(TestResponse $response, string $name): string
    {
        preg_match('/name="'.preg_quote($name).'"\s+value="([^"]*)"/', $response->assertOk()->getContent(), $match);

        return $match[1] ?? 'no date field';
    }

    public function test_an_evaluation_starts_on_todays_date_not_the_day_the_child_was_registered(): void
    {
        $this->assertSame('2026-09-15', $this->dateField($this->form(), 'assessment_date'));
        $this->assertSame('2026-09-15', $this->dateField($this->get(route('progress.edit', $this->record->id)), 'assessment_dates[1]'));
        $this->assertSame('2026-09-15', $this->dateField($this->get(route('progress.add-observation', ['child_id' => $this->child->id])), 'date_administered'));
        // Until then there is no evaluation date to show.
        $this->assertNull($this->get(route('progress.index'))->viewData('children')->first()->current_round_date);

        // Once something is marked, the rest of that evaluation keeps its date.
        $this->evaluate('gross_motor', 1, date: '2026-09-14');
        Carbon::setTestNow('2026-09-16 09:00:00');

        $this->assertSame('2026-09-14', $this->dateField($this->form('fine_motor'), 'assessment_date'));
        $this->assertSame('2026-09-14', $this->dateField($this->get(route('progress.add-observation', ['child_id' => $this->child->id])), 'date_administered'));
        $this->assertSame('2026-09-14', $this->get(route('progress.index'))->viewData('children')->first()->current_round_date);
    }

    public function test_the_day_a_child_was_registered_is_not_shown_as_an_evaluation_date(): void
    {
        $page = fn () => $this->get(route('progress.show', $this->record->id))->assertOk();
        // The texts on the PDF's pages with a date or the child's age at test: 2, 17, 18 and 19.
        $pdf = fn () => collect(app(ChildsRecord2Report::class)->build($this->record->fresh()))->only([1, 16, 17, 18])
            ->map(fn (array $page) => array_values(array_filter(array_column($page['items'], 'text'))))->all();

        $page()->assertSee('Not yet tested')->assertSee("This child hasn't been evaluated yet.", false)
            ->assertDontSee('June 01, 2026')->assertDontSee('06/01/2026')
            ->assertViewHas('assessmentDates', [1 => null, 2 => null, 3 => null])
            ->assertViewHas('ageByRound', [1 => null, 2 => null, 3 => null]);
        $this->assertSame([1 => [], 16 => ['Taylor Teacher'], 17 => [], 18 => []], $pdf());

        // Once something is marked, the day of the test is shown everywhere.
        $this->evaluate('gross_motor', 1, date: '2026-09-14');

        $page()->assertSee('September 14, 2026')->assertSee('09/14/2026')->assertViewHas('assessmentDates', [1 => '2026-09-14', 2 => null, 3 => null]);
        $texts = $pdf();
        $this->assertSame(['2026', '9', '14'], array_slice($texts[1], 0, 3));
        $this->assertContains('September 14, 2026', $texts[16]);
        $this->assertContains('09/14/26', $texts[17]);
        $this->assertSame(['4 yrs 2 mos 13 days'], $texts[18]);

        // Taking every mark out again takes the date away too.
        $this->evaluate('gross_motor', 1, null);
        $page()->assertSee('Not yet tested')->assertDontSee('September 14, 2026');
        $this->assertSame([1 => [], 16 => ['Taylor Teacher'], 17 => [], 18 => []], $pdf());
    }

    public function test_a_finished_domain_can_be_corrected_before_the_others_are_done(): void
    {
        $this->evaluate('gross_motor', 1, 'check');
        $this->form()->assertSee('Save 1st Evaluation');

        $this->evaluate('gross_motor', 1, 'hyphen')->assertSessionHas('success')->assertSessionMissing('error');

        $this->assertSame(['hyphen', 'hyphen'], $this->record->domains()->with('results')->get()->flatMap->results->pluck('present')->all());
        $this->assertSame(['round' => 1, 'status' => 'in_progress', 'completed' => 1, 'finished' => null], $this->currentEvaluation());

        // Once all 7 are done, the same form moves on to the 2nd evaluation.
        $this->finishEvaluation(1);
        $this->form()->assertSee('Save 2nd Evaluation');
        $this->evaluate('gross_motor', 2)->assertSessionHas('success');
        $this->assertSame(['round' => 2, 'status' => 'in_progress', 'completed' => 1, 'finished' => 1], $this->currentEvaluation());
    }

    public function test_only_the_current_evaluation_can_be_marked_and_earlier_marks_are_shown(): void
    {
        $this->finishEvaluation(1);
        [$first, $second] = EccdChecklistItem::ofType('gross_motor')->orderBy('item_number')->get();

        $html = $this->form()->assertOk()->assertSee('1st: ✓')->getContent();
        foreach ([1 => 0, 2 => 2, 3 => 0] as $round => $choices) {
            $this->assertSame($choices, substr_count($html, "name=\"results[{$first->id}][{$round}]\""), "Evaluation {$round}");
        }

        // When the form can't be saved yet, it comes back with its marks.
        $this->from(route('progress.create', ['child_id' => $this->child->id, 'domain' => 'gross_motor']))->post(route('progress.store'), [
            'child_id' => $this->child->id, 'domain' => 'gross_motor', 'assessment_date' => '2026-09-15',
            'results' => [$first->id => [2 => 'hyphen']], 'comments' => [$second->id => 'A comment without an answer.'],
        ])->assertSessionHasErrors("comments.{$second->id}");

        $html = $this->form()->assertSee('A comment without an answer.')->getContent();
        $this->assertMatchesRegularExpression('/name="results\\['.$first->id.'\\]\\[2\\]" value="hyphen"[^>]* checked>/', $html);
        $this->assertDoesNotMatchRegularExpression('/name="results\\['.$first->id.'\\]\\[2\\]" value="check"[^>]* checked>/', $html);
    }

    public function test_an_empty_form_does_not_start_the_next_evaluation(): void
    {
        $this->finishEvaluation(1);

        $this->evaluate('gross_motor', 2, null)->assertSessionHas('error', 'Mark at least one item before saving.');

        $this->assertSame(['round' => 1, 'status' => 'completed', 'completed' => 7, 'finished' => 1], $this->currentEvaluation());
        $this->assertNull($this->record->fresh()->evaluation_date_round_2);
    }

    public function test_taking_every_mark_out_again_undoes_an_evaluation_started_by_accident(): void
    {
        $this->finishEvaluation(1, '2026-09-10');
        $this->evaluate('gross_motor', 2);
        $this->assertSame(['round' => 2, 'status' => 'in_progress', 'completed' => 1, 'finished' => 1], $this->currentEvaluation());

        $this->evaluate('gross_motor', 2, null)->assertSessionHas('success', 'All marks of this domain were removed from evaluation 2.');

        $this->assertSame(['round' => 1, 'status' => 'completed', 'completed' => 7, 'finished' => 1], $this->currentEvaluation());
        $this->assertSame(['2026-09-10', null], [$this->record->fresh()->evaluation_date_round_1, $this->record->fresh()->evaluation_date_round_2]);
        // Starting it properly later begins on that day's date.
        Carbon::setTestNow('2026-12-01 09:00:00');
        $this->assertSame('2026-12-01', $this->dateField($this->form(), 'assessment_date'));
    }

    public function test_a_later_evaluation_cannot_be_dated_before_an_earlier_one(): void
    {
        $this->finishEvaluation(1, '2026-09-10');
        $message = "The 2nd Evaluation can't be dated before the 1st Evaluation (September 10, 2026).";

        $this->form()->assertSee('min="2026-09-10"', false);
        $this->evaluate('gross_motor', 2, date: '2026-09-09')->assertSessionHasErrors(['assessment_date' => $message]);
        $this->assertSame(1, $this->currentEvaluation()['round']);

        $this->evaluate('gross_motor', 2, date: '2026-09-10')->assertSessionHasNoErrors();

        $this->put(route('progress.update', $this->record->id), ['assessment_dates' => [1 => '2026-09-10', 2 => '2026-09-01', 3 => null]])
            ->assertSessionHasErrors(['assessment_dates.2' => $message]);
        $this->put(route('progress.update', $this->record->id), ['assessment_dates' => [1 => '2026-09-10', 2 => null, 3 => '2026-09-01']])
            ->assertSessionHasErrors(['assessment_dates.3' => "The 3rd Evaluation can't be dated before the 1st Evaluation (September 10, 2026)."]);
        $this->assertSame('2026-09-10', $this->record->fresh()->evaluation_date_round_2);
    }

    public function test_an_evaluation_with_answers_keeps_its_date(): void
    {
        $this->finishEvaluation(1, '2026-09-10');
        $this->evaluate('gross_motor', 2);
        $answers = EccdChecklistItem::pluck('id')->mapWithKeys(fn (int $id) => [$id => [1 => 'check', 2 => 'check', 3 => null]])->all();

        $this->put(route('progress.update', $this->record->id), ['assessment_dates' => [1 => '2026-09-10', 2 => null, 3 => null], 'results' => $answers])
            ->assertSessionHasErrors('assessment_dates.2');
        $this->assertSame('2026-09-15', $this->record->fresh()->evaluation_date_round_2);

        $this->put(route('progress.update', $this->record->id), ['assessment_dates' => [1 => '2026-09-10', 2 => '2026-09-15', 3 => null], 'results' => $answers])
            ->assertSessionHasNoErrors();
    }
}
