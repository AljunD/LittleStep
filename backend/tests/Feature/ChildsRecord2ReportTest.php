<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Domain;
use App\Models\DomainResult;
use App\Models\EccdChecklistItem;
use App\Models\Guardian;
use App\Models\ProgressRecord;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ChildsRecord2Report;
use App\Support\FormRules;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChildsRecord2ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $teacherUser;

    private ProgressRecord $record;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacherUser = User::factory()->create(['role' => 'teacher']);
        $teacher = Teacher::create([
            'user_id' => $this->teacherUser->id,
            'first_name' => 'Maria',
            'middle_name' => null,
            'last_name' => 'Santos',
            'sex' => 'Female',
            'contact_number' => '09170000000',
            'address' => 'Teacher address',
        ]);
        $guardian = Guardian::create([
            'user_id' => User::factory()->create(['role' => 'guardian'])->id,
            'first_name' => 'Ana',
            'middle_name' => null,
            'last_name' => 'Perez',
            'sex' => 'Female',
            'contact_number' => '09170000001',
            'address' => 'Guardian address',
            'relationship_to_child' => 'Mother',
        ]);
        $child = Child::create([
            'guardian_id' => $guardian->id,
            'first_name' => 'Carlos',
            'middle_name' => null,
            'last_name' => 'Perez',
            'sex' => 'Male',
            'date_of_birth' => '2022-03-14',
            'address' => 'Balite, Rodriguez, Rizal, CALABARZON',
            'handedness' => 'left',
            'is_studying' => false,
            'birth_order' => 2,
        ]);
        $this->record = ProgressRecord::create([
            'child_id' => $child->id,
            'teacher_id' => $teacher->id,
            'evaluation_date' => '2025-10-01',
            'evaluation_date_round_1' => '2025-10-01',
            'evaluation_number' => 1,
            'status' => 'in_progress',
        ]);

        foreach ([1 => 'check', 2 => 'hyphen'] as $itemNumber => $present) {
            $item = EccdChecklistItem::create(['domain' => 'gross_motor', 'activity' => "Item {$itemNumber}", 'item_number' => $itemNumber]);
            $domain = Domain::create([
                'progress_record_id' => $this->record->id,
                'checklist_item_id' => $item->id,
                'evaluation_round' => 1,
                'status' => 'completed',
            ]);
            DomainResult::create([
                'domain_id' => $domain->id,
                'present' => $present,
                'comments' => $present === 'hyphen' ? 'Needs a hand on the rail' : null,
            ]);
        }
    }

    private function texts(array $pages, int $page): array
    {
        return array_column($pages[$page - 1]['items'], 'text');
    }

    public function test_the_report_has_the_20_official_pages_with_the_childs_data_placed_on_them(): void
    {
        $pages = app(ChildsRecord2Report::class)->build($this->record);

        $this->assertCount(20, $pages);
        foreach ($pages as $index => $page) {
            $this->assertFileExists($page['template'], 'Missing official form page '.($index + 1));
        }

        $profile = $this->texts($pages, 1);
        $this->assertContains('Carlos Perez', $profile);
        $this->assertContains('March', $profile);
        $this->assertContains('Rodriguez', $profile);
        $this->assertContains('2nd', $profile);
        $checks = array_values(array_filter($pages[0]['items'], fn (array $item) => $item['text'] === '✔'));
        $this->assertCount(2, $checks);
        $this->assertEqualsWithDelta(374.3, $checks[0]['left'] + $checks[0]['width'] / 2, 0.1, 'Handedness "left" box');
        $this->assertEqualsWithDelta(428.5, $checks[1]['left'] + $checks[1]['width'] / 2, 0.1, 'Studying "No" box');

        $this->assertContains('Maria Santos', $this->texts($pages, 2));

        $marks = array_values(array_filter($pages[3]['items'], fn (array $item) => in_array($item['text'], ['✔', '—'], true)));
        $this->assertSame(['✔', '—'], array_column($marks, 'text'));
        $this->assertEqualsWithDelta(415.7, $marks[0]['left'] + $marks[0]['width'] / 2, 0.1);
        $this->assertContains('1st: Needs a hand on the rail', $this->texts($pages, 4));

        $this->assertContains('1', $this->texts($pages, 5));

        $this->assertContains('10/01/25', $this->texts($pages, 18));
        $this->assertNotNull($pages[18]['svg']);
        $this->assertNull($pages[19]['svg']);

        // With a blank barangay, the rest of the address stays above its own label.
        $this->record->child->update(['address' => FormRules::joinAddress(['municipality' => 'Rodriguez', 'province' => 'Rizal', 'region' => 'CALABARZON'])]);
        $items = collect(app(ChildsRecord2Report::class)->build($this->record)[0]['items']);
        $this->assertSame([228.0, 318.0], [$items->firstWhere('text', 'Rodriguez')['left'], $items->firstWhere('text', 'Rizal')['left']]);
    }

    /** Each text drawn on an uncompressed PDF page, with the box it is clipped to: [[x, baseline, size, [left, bottom, width, height]]]. */
    private function drawnTexts(string $stream): array
    {
        $number = '(-?[\d.]+)';
        $stream = preg_replace('/\((?:\\\\.|[^\\\\)])*\)/s', '()', $stream);
        preg_match_all("/^(?:(q)|(Q) ?|{$number} {$number} {$number} {$number} re W n|BT {$number} {$number} Td \/F\d+ {$number} Tf.*)$/m", $stream, $matches, PREG_SET_ORDER);

        $texts = [];
        $clips = [null];
        foreach ($matches as $match) {
            if (($match[1] ?? '') !== '') {
                $clips[] = end($clips);
            } elseif (($match[2] ?? '') !== '') {
                array_pop($clips);
            } elseif (($match[3] ?? '') !== '') {
                $clips[array_key_last($clips)] = array_map('floatval', array_slice($match, 3, 4));
            } else {
                $texts[] = [(float) $match[7], (float) $match[8], (float) $match[9], end($clips)];
            }
        }

        return $texts;
    }

    public function test_long_text_is_shrunk_to_fit_its_box_and_never_cut_off(): void
    {
        $sentence = 'The child did this only after being shown twice, and Lola says it is easier at home. ';
        DomainResult::query()->update(['comments' => str_repeat($sentence, 6)]);
        $this->record->domainObservation()->create([
            'background_observations' => trim(str_repeat($sentence, 58)),
            'family_environment_notes' => "First line.\n\n".str_repeat($sentence, 14),
            'stimulating_activities_notes' => str_repeat('x', 1200),
            'home_environment_notes' => 'A short note.',
            'status' => 'completed',
        ]);
        $this->record->child->update(['fathers_occupation' => 'Construction Worker and Tricycle Driver in Rodriguez']);

        $pages = app(ChildsRecord2Report::class)->build($this->record->fresh());
        $pdf = Pdf::loadView('progress.pdf.report', ['pages' => [$pages[0], $pages[3], $pages[16]]])
            ->setPaper([0, 0, ChildsRecord2Report::PAGE_WIDTH, ChildsRecord2Report::PAGE_HEIGHT])
            ->output(['compress' => 0]);

        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $streams);
        $boxes = [];
        foreach ($streams[1] as $stream) {
            foreach ($this->drawnTexts($stream) as [$x, $baseline, $size, $clip]) {
                if ($clip === null || $clip[2] >= ChildsRecord2Report::PAGE_WIDTH) {
                    continue;
                }
                [$left, $bottom, , $height] = $clip;
                $this->assertGreaterThanOrEqual($bottom, $baseline - $size * 0.2, 'A line of text is cut off at the bottom of its box.');
                $this->assertLessThanOrEqual($bottom + $height, $baseline + $size * 0.75, 'A line of text is cut off at the top of its box.');
                $this->assertEqualsWithDelta($left, $x, 0.1);
                $boxes[implode(',', $clip)][] = [$baseline, $size];
            }
        }

        // Two comments on page 4 and four notes on page 17.
        $this->assertCount(6, $boxes);
        foreach (array_slice(array_values($boxes), 0, 3) as $lines) {
            $this->assertGreaterThan(5, count($lines), 'The whole text is there, over several lines.');
        }
        // The short note keeps the normal size, and sits on the form's ruled lines like the rest.
        $this->assertSame([8.0], array_column(end($boxes), 1));
        $this->assertEqualsWithDelta(792 - 553.4, end($boxes)[0][0] - 3.5, 1.5);

        // A one-line field is shrunk to its width instead of running into the next one.
        $occupation = collect($pages[0]['items'])->firstWhere('text', 'Construction Worker and Tricycle Driver in Rodriguez');
        $this->assertLessThan(8, $occupation['size']);
        $this->assertSame(8.0, (float) collect($pages[0]['items'])->firstWhere('text', 'Carlos Perez')['size']);
    }

    public function test_the_download_is_named_after_the_child(): void
    {
        $report = app(ChildsRecord2Report::class);
        $this->assertSame('ECCD-Checklist-Carlos-Perez.pdf', $report->filename($this->record));

        $this->record->child->update(['first_name' => 'Niña José', 'middle_name' => "D'Angelo", 'last_name' => 'Dela Cruz Jr.']);
        $this->assertSame('ECCD-Checklist-Nina-Jose-D-Angelo-Dela-Cruz-Jr.pdf', $report->filename($this->record->fresh()));

        // Without a name that can be written in plain letters, it falls back to the child's number.
        $this->record->child->update(['first_name' => "'", 'middle_name' => null, 'last_name' => '.']);
        $this->assertSame("ECCD-Checklist-Child-{$this->record->child_id}.pdf", $report->filename($this->record->fresh()));
    }

    public function test_teachers_download_the_pdf_for_their_own_records_only(): void
    {
        $response = $this->actingAs($this->teacherUser)->get(route('progress.download-pdf', $this->record->id));

        $response->assertOk()->assertHeader('content-type', 'application/pdf')
            ->assertDownload('ECCD-Checklist-Carlos-Perez.pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertSame(20, preg_match_all('/\/Type\s*\/Page[^s]/', $response->getContent()));
        $this->assertDatabaseHas('logs', ['action' => 'downloaded', 'entity_id' => $this->record->id]);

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

        $this->actingAs($otherTeacher)->get(route('progress.download-pdf', $this->record->id))->assertNotFound();
    }
}
