<?php

namespace Tests\Feature;

use App\Models\EccdChecklistItem;
use App\Services\EccdExpertSystem;
use Database\Seeders\ECCDChecklistSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChecklistSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_loads_the_109_items_of_childs_record_2_in_order_once(): void
    {
        $this->seed(ECCDChecklistSeeder::class);
        $this->seed(ECCDChecklistSeeder::class); // Seeding again updates the same rows.

        $numbersByDomain = EccdChecklistItem::inOfficialOrder()->get()->groupBy('domain')
            ->map(fn ($items) => $items->pluck('item_number')->all());

        $this->assertSame(array_keys(EccdExpertSystem::DOMAIN_LABELS), $numbersByDomain->keys()->all());
        $itemCounts = ['gross_motor' => 13, 'fine_motor' => 11, 'self_help' => 27, 'receptive_language' => 5, 'expressive_language' => 8, 'cognitive' => 21, 'social_emotional' => 24];
        foreach ($itemCounts as $domain => $count) {
            $this->assertSame(range(1, $count), $numbersByDomain[$domain], $domain);
        }
    }

    public function test_it_uses_the_forms_full_wording_and_credit_rules(): void
    {
        $this->seed(ECCDChecklistSeeder::class);
        $item = fn (string $domain, int $number) => EccdChecklistItem::where('domain', $domain)->where('item_number', $number)->firstOrFail();

        // No text is cut short, and every item says how to administer it.
        $this->assertFalse(EccdChecklistItem::where('materials_and_procedure', 'like', '%...%')->exists());
        $this->assertFalse(EccdChecklistItem::whereNull('materials_and_procedure')->orWhere('materials_and_procedure', '')->exists());

        $this->assertSame('Appropriately uses cultural gestures of greeting without much prompting (e.g., mano, bless, kiss, etc.)', $item('social_emotional', 12)->activity);
        $this->assertStringContainsString('so he can be brought to a designated place', $item('self_help', 20)->activity);
        $this->assertStringContainsString('Credit if he uses the same hand two out of three times.', $item('fine_motor', 3)->materials_and_procedure);
        $this->assertStringContainsString('Do not point or use gestures', $item('receptive_language', 4)->materials_and_procedure);
        // Each line of the form's Material/Procedure column stays its own line.
        $this->assertSame("MATERIALS: small objects, container\nThis must be elicited by the interviewer.", $item('fine_motor', 4)->materials_and_procedure);
    }
}
