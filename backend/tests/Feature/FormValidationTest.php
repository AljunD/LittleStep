<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Domain;
use App\Models\DomainResult;
use App\Models\EccdChecklistItem;
use App\Models\Guardian;
use App\Models\Log;
use App\Models\ProgressRecord;
use App\Models\Teacher;
use App\Models\User;
use App\Notifications\CustomVerifyEmail;
use App\Support\FormRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FormValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $teacherUser;

    private Teacher $teacher;

    private Guardian $guardian;

    private Child $child;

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
        $this->guardian = Guardian::create([
            'user_id' => User::factory()->create(['role' => 'guardian'])->id,
            'first_name' => 'Casey',
            'middle_name' => null,
            'last_name' => 'Guardian',
            'sex' => 'Female',
            'contact_number' => '09170000001',
            'address' => 'Guardian address',
            'relationship_to_child' => 'Mother',
        ]);
        $this->child = Child::create([
            'guardian_id' => $this->guardian->id,
            'first_name' => 'Jordan',
            'middle_name' => null,
            'last_name' => 'Child',
            'sex' => 'Female',
            'date_of_birth' => '2022-01-15',
            'address' => 'Child address',
            'handedness' => 'right',
            'is_studying' => false,
            'fathers_education' => 'Some College',
        ]);
        ProgressRecord::create([
            'child_id' => $this->child->id,
            'teacher_id' => $this->teacher->id,
            'evaluation_date' => '2026-10-01',
            'evaluation_date_round_1' => '2026-10-01',
            'evaluation_number' => 1,
            'status' => 'pending',
        ]);
    }

    private function guardianRegistration(array $overrides = []): array
    {
        return array_merge([
            'email' => 'new.guardian@example.com',
            'first_name' => 'María',
            'middle_name' => 'Dela Peña',
            'last_name' => "O'Neil-Cruz",
            'sex' => 'Female',
            'contact_number' => '09170000002',
            'relationship_to_child' => 'Mother',
            'child_first_name' => 'Niño',
            'child_last_name' => "O'Neil-Cruz",
            'child_sex' => 'Male',
            'child_date_of_birth' => '2022-03-01',
            'child_handedness' => 'right',
            'is_studying' => '0',
        ], $overrides);
    }

    private function childProfile(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Avery',
            'last_name' => 'Child',
            'sex' => 'Male',
            'date_of_birth' => '2023-02-01',
            'handedness' => 'left',
            'is_studying' => '0',
        ], $overrides);
    }

    public function test_guardian_registered_without_a_password_gets_a_random_temporary_password(): void
    {
        Notification::fake();

        $this->actingAs($this->teacherUser)
            ->post(route('guardians.store'), $this->guardianRegistration())
            ->assertRedirect(route('guardians.index'))
            ->assertSessionHas('success', fn (string $message) => str_contains($message, 'temporary password'));

        $temporaryPassword = session('temporary_password');
        $this->assertMatchesRegularExpression('/^[a-hjkmnp-z2-9]{4}-[a-hjkmnp-z2-9]{4}-[a-hjkmnp-z2-9]{4}$/', $temporaryPassword);

        $user = User::where('email', 'new.guardian@example.com')->firstOrFail();
        $this->assertTrue(Hash::check($temporaryPassword, $user->password));
        $this->assertFalse(Hash::check('Password123@', $user->password));
        $this->assertTrue($user->must_change_password);
        $this->assertSame('guardian', $user->role);
        // Only the teacher sees the password: it is never emailed or written to System Logs.
        Notification::assertSentTo($user, CustomVerifyEmail::class, fn (CustomVerifyEmail $notification) => ! str_contains(
            json_encode($notification->toMail($user)->toArray()),
            $temporaryPassword
        ));
        $this->assertSame(0, Log::where('details', 'like', '%'.$temporaryPassword.'%')->count());

        $this->assertDatabaseHas('guardians', ['user_id' => $user->id, 'first_name' => 'María', 'last_name' => "O'Neil-Cruz"]);
        $this->assertDatabaseHas('children', ['first_name' => 'Niño']);
    }

    public function test_every_guardian_gets_a_different_temporary_password(): void
    {
        Notification::fake();

        $this->actingAs($this->teacherUser)->post(route('guardians.store'), $this->guardianRegistration());
        $first = session('temporary_password');
        $this->actingAs($this->teacherUser)->post(route('guardians.store'), $this->guardianRegistration([
            'email' => 'second.guardian@example.com',
            'contact_number' => '09170000003',
        ]));
        $second = session('temporary_password');

        $this->assertNotSame($first, $second);
        $this->assertTrue(Hash::check($second, User::where('email', 'second.guardian@example.com')->value('password')));
    }

    public function test_a_typed_guardian_password_is_used_and_still_validated(): void
    {
        Notification::fake();

        $this->actingAs($this->teacherUser)
            ->post(route('guardians.store'), $this->guardianRegistration([
                'password' => 'short',
                'password_confirmation' => 'short',
            ]))
            ->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'new.guardian@example.com']);

        $this->actingAs($this->teacherUser)
            ->post(route('guardians.store'), $this->guardianRegistration([
                'password' => 'Custom-Password-42',
                'password_confirmation' => 'Custom-Password-42',
            ]))
            ->assertSessionHas('success', 'Guardian and child registered successfully.')
            ->assertSessionMissing('temporary_password');

        $user = User::where('email', 'new.guardian@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('Custom-Password-42', $user->password));
        $this->assertFalse(Hash::check('Password123@', $user->password));
        $this->assertTrue($user->must_change_password, 'The teacher knows the password, so the guardian is asked to change it.');
    }

    public function test_the_registration_form_explains_the_temporary_password(): void
    {
        $this->actingAs($this->teacherUser)->get(route('guardians.create'))
            ->assertOk()
            ->assertSee('Leave both password fields empty to create a random temporary password')
            ->assertSee('Temporary password (shown after saving)')
            ->assertDontSee('Password123@')
            ->assertDontSee('default password')
            ->assertDontSee('id="guardianPassword" name="password" minlength="12" maxlength="72" autocomplete="new-password" required', false);
    }

    public function test_names_with_digits_and_future_birth_dates_are_rejected(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('guardians.store'), $this->guardianRegistration([
                'first_name' => 'Maria2',
                'child_date_of_birth' => now()->addDay()->toDateString(),
            ]))
            ->assertSessionHasErrors(['first_name', 'child_date_of_birth']);

        $this->actingAs($this->teacherUser)
            ->post(route('guardians.store-child', $this->guardian->id), $this->childProfile([
                'date_of_birth' => now()->addDay()->toDateString(),
                'fathers_age' => 500,
                'fathers_education' => 'Anything',
            ]))
            ->assertSessionHasErrors(['date_of_birth', 'fathers_age', 'fathers_education']);
    }

    public function test_linked_child_photo_and_studying_fields_are_normalised(): void
    {
        $this->actingAs($this->teacherUser)
            ->post(route('guardians.store-child', $this->guardian->id), $this->childProfile([
                'is_studying' => '0',
                'school_name' => 'Should be cleared',
                'fathers_education' => 'College',
            ]))
            ->assertRedirect(route('guardians.index'));

        $this->assertDatabaseHas('children', [
            'first_name' => 'Avery',
            'is_studying' => false,
            'school_name' => null,
            'fathers_education' => 'College',
        ]);
    }

    public function test_each_part_of_an_address_stays_in_its_own_field(): void
    {
        $this->actingAs($this->teacherUser)->post(route('guardians.store'), $this->guardianRegistration([
            'barangay' => '', 'municipality' => 'Rodriguez', 'province' => 'Rizal', 'region' => 'CALABARZON',
            'child_barangay' => 'Blk 3, San Jose', 'child_municipality' => 'Rodriguez', 'child_province' => '', 'child_region' => 'CALABARZON',
        ]))->assertSessionHasNoErrors();

        // A blank part keeps its place.
        $guardian = Guardian::latest('id')->first();
        $this->get(route('guardians.edit', $guardian->id))
            ->assertSee('name="barangay" value=""', false)
            ->assertSee('name="municipality" value="Rodriguez"', false)
            ->assertSee('name="province" value="Rizal"', false)
            ->assertSee('name="region" value="CALABARZON"', false);
        $this->get(route('guardians.show', $guardian->id))->assertSeeText('Rodriguez, Rizal, CALABARZON')->assertDontSeeText(', Rodriguez');

        // A comma inside a part doesn't push the others along.
        $child = $guardian->children()->first();
        $this->assertSame(['Blk 3 San Jose', 'Rodriguez', '', 'CALABARZON'], [$child->barangay, $child->city, $child->province, $child->region]);

        Sanctum::actingAs($guardian->user, ['*']);
        $guardian->user->markEmailAsVerified();
        $this->getJson('/api/v1/guardian/profile')->assertJsonPath('address', 'Rodriguez, Rizal, CALABARZON');
        $this->getJson("/api/v1/guardian/children/{$child->id}")->assertJsonPath('address', 'Blk 3 San Jose, Rodriguez, CALABARZON');
    }

    public function test_an_older_address_with_a_comma_in_it_keeps_its_city_province_and_region(): void
    {
        $this->assertSame(
            ['barangay' => 'Blk 3 San Jose', 'municipality' => 'Rodriguez', 'province' => 'Rizal', 'region' => 'CALABARZON'],
            FormRules::splitAddress('Blk 3, San Jose, Rodriguez, Rizal, CALABARZON')
        );
    }

    public function test_editing_a_guardian_clears_an_optional_field_but_not_a_required_one(): void
    {
        $this->guardian->update(['middle_name' => 'Lopez']);
        $update = fn (array $changes) => $this->actingAs($this->teacherUser)->put(route('guardians.update', $this->guardian->id), array_merge([
            'email' => $this->guardian->user->email, 'first_name' => 'Casey', 'middle_name' => 'Lopez', 'last_name' => 'Guardian', 'sex' => 'Female',
            'contact_number' => '09170000001', 'relationship_to_child' => 'Mother', 'barangay' => 'Balite',
        ], $changes));

        foreach (['email', 'first_name', 'last_name', 'sex', 'contact_number', 'relationship_to_child'] as $field) {
            $update([$field => ''])->assertSessionHasErrors($field);
        }
        $this->assertSame('Lopez', $this->guardian->fresh()->middle_name);

        $update(['middle_name' => '', 'barangay' => ''])->assertSessionHasNoErrors();
        $this->assertNull($this->guardian->fresh()->middle_name);
        $this->assertSame('', $this->guardian->fresh()->address);
    }

    public function test_the_relationship_to_the_child_is_chosen_from_a_list_or_typed_under_others(): void
    {
        $this->actingAs($this->teacherUser);
        $hiddenBox = '/<input type="text" id="guardianRelationOther"[^>]*disabled[^>]*hidden/s';
        $this->get(route('guardians.create'))->assertSee('<option value="Grandmother" >Grandmother</option>', false)
            ->assertSee('<option value="Others" >Others</option>', false);

        $this->post(route('guardians.store'), $this->guardianRegistration(['relationship_to_child' => 'Others', 'relationship_other' => '']))
            ->assertSessionHasErrors(['relationship_other' => 'Type the relationship to the child, or choose one from the list.']);
        $this->post(route('guardians.store'), $this->guardianRegistration(['relationship_to_child' => 'Others', 'relationship_other' => 'ninang']))
            ->assertSessionHasNoErrors();
        $guardian = Guardian::latest('id')->first();
        $this->assertSame('Ninang', $guardian->relationship_to_child);

        // Editing shows the typed one under "Others", and one from the list (however it was typed before) as that choice.
        $html = $this->get(route('guardians.edit', $guardian->id))->assertSee('<option value="Others" selected>Others</option>', false)->getContent();
        $this->assertMatchesRegularExpression('/<input type="text" id="guardianRelationOther"[^>]*value="Ninang"[^>]*required/s', $html);
        $this->assertDoesNotMatchRegularExpression($hiddenBox, $html);

        DB::table('guardians')->where('id', $guardian->id)->update(['relationship_to_child' => 'mother']);
        $html = $this->get(route('guardians.edit', $guardian->id))->assertSee('<option value="Mother" selected>Mother</option>', false)->getContent();
        $this->assertMatchesRegularExpression($hiddenBox, $html);

        $this->put(route('guardians.update', $guardian->id), ['relationship_to_child' => 'Others'])->assertSessionHasErrors('relationship_other');
        $this->put(route('guardians.update', $guardian->id), ['relationship_to_child' => 'Others', 'relationship_other' => 'lola'])->assertSessionHasNoErrors();
        $this->assertSame('Lola', $guardian->fresh()->relationship_to_child);
    }

    public function test_typed_text_is_saved_with_consistent_capital_letters(): void
    {
        $this->actingAs($this->teacherUser)->post(route('guardians.store'), $this->guardianRegistration([
            'first_name' => 'MARIA', 'middle_name' => 'dela peña', 'last_name' => "o'neil-cruz", 'barangay' => 'BALITE', 'municipality' => 'rodriguez',
            'province' => 'Rizal', 'region' => 'calabarzon', 'child_first_name' => 'juan  carlos', 'child_last_name' => 'DELA CRUZ III',
            'is_studying' => '1', 'school_name' => 'balite day care center', 'fathers_name' => 'jose dela cruz', 'fathers_occupation' => 'tricycle DRIVER',
        ]))->assertSessionHasNoErrors();

        $guardian = Guardian::latest('id')->first();
        $this->assertSame(['Maria', 'Dela Peña', "O'Neil-Cruz", 'Balite, Rodriguez, Rizal, CALABARZON'], [$guardian->first_name, $guardian->middle_name, $guardian->last_name, $guardian->address]);
        $child = $guardian->children()->first();
        $this->assertSame(
            ['Juan Carlos', 'Dela Cruz III', 'Balite Day Care Center', 'Jose Dela Cruz', 'Tricycle DRIVER'],
            [$child->first_name, $child->last_name, $child->school_name, $child->fathers_name, $child->fathers_occupation]
        );

        $this->post(route('progress.observation.store'), [
            'child_id' => $this->child->id, 'date_administered' => '2026-10-01', 'place_administered' => 'balite day care center', 'other_notes' => 'shy at first. Warms up later.',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('domain_observations', ['place_administered' => 'Balite Day Care Center', 'other_notes' => 'Shy at first. Warms up later.']);
    }

    public function test_the_migration_capitalizes_text_saved_before(): void
    {
        DB::table('children')->where('id', $this->child->id)->update(['first_name' => 'juan', 'school_name' => 'balite day care', 'updated_at' => '2026-01-02 03:04:05']);
        DB::table('guardians')->where('id', $this->guardian->id)->update(['relationship_to_child' => 'mother', 'deleted_at' => now()]);

        $result = DomainResult::create(['domain_id' => Domain::create([
            'progress_record_id' => ProgressRecord::firstOrFail()->id, 'checklist_item_id' => EccdChecklistItem::create(['domain' => 'cognitive', 'activity' => 'Item', 'item_number' => 1])->id, 'evaluation_round' => 1,
        ])->id, 'present' => 'check']);
        DB::table('domain_results')->where('id', $result->id)->update(['comments' => 'needs a hand']);

        (require database_path('migrations/2026_12_11_000000_capitalize_saved_text.php'))->up();

        $this->assertDatabaseHas('domain_results', ['id' => $result->id, 'comments' => 'Needs a hand', 'present' => 'check']);
        $this->assertDatabaseHas('children', ['id' => $this->child->id, 'first_name' => 'Juan', 'school_name' => 'Balite Day Care', 'updated_at' => '2026-01-02 03:04:05']);
        $this->assertDatabaseHas('guardians', ['id' => $this->guardian->id, 'relationship_to_child' => 'Mother']);
    }

    public function test_every_photo_field_uses_the_one_that_makes_photos_smaller(): void
    {
        $this->actingAs($this->teacherUser);

        foreach ([route('guardians.create'), route('guardians.create-child', $this->guardian->id), route('children.edit', $this->child->id)] as $page) {
            $this->get($page)->assertOk()
                ->assertSee('data-photo-field', false)
                ->assertSee('<input type="file" id="photoInput" name="photo" accept="image/*"', false)
                // A dropdown without its arrow looks like a text box.
                ->assertDontSee('appearance-none', false);
        }
        $this->get(route('guardians.create'))->assertSee('data-photo-review', false);
    }

    public function test_child_update_without_handedness_is_a_validation_error_not_a_crash(): void
    {
        $this->actingAs($this->teacherUser)
            ->from(route('children.edit', $this->child->id))
            ->put(route('children.update', $this->child->id), $this->childProfile(['handedness' => '']))
            ->assertRedirect(route('children.edit', $this->child->id))
            ->assertSessionHasErrors('handedness');

        $this->assertSame('right', $this->child->fresh()->handedness);
    }

    public function test_child_update_keeps_an_education_value_saved_before_the_dropdown(): void
    {
        $this->actingAs($this->teacherUser)->get(route('children.edit', $this->child->id))
            ->assertOk()
            ->assertSee('<option value="Some College" selected>Some College</option>', false);

        $this->actingAs($this->teacherUser)
            ->put(route('children.update', $this->child->id), $this->childProfile([
                'first_name' => 'Jordan',
                'fathers_education' => 'Some College',
            ]))
            ->assertRedirect(route('children.show', $this->child->id));

        $this->assertSame('Some College', $this->child->fresh()->fathers_education);
    }

    public function test_changing_a_guardian_email_requires_verifying_the_new_address(): void
    {
        Notification::fake();
        $user = $this->guardian->user;
        $user->createToken('mobile');

        $this->actingAs($this->teacherUser)
            ->put(route('guardians.update', $this->guardian->id), ['email' => 'Casey.New@Example.com'])
            ->assertRedirect(route('guardians.index'))
            ->assertSessionHas('success', fn (string $message) => str_contains($message, 'verification link'));

        $user->refresh();
        $this->assertSame('casey.new@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertSame(0, $user->tokens()->count());
        Notification::assertSentTo($user, CustomVerifyEmail::class);
    }

    public function test_saving_the_same_guardian_email_keeps_the_account_verified(): void
    {
        Notification::fake();
        $user = $this->guardian->user;

        $this->actingAs($this->teacherUser)
            ->put(route('guardians.update', $this->guardian->id), ['email' => $user->email, 'first_name' => 'Casey'])
            ->assertSessionHas('success', 'Guardian updated successfully.');

        $this->assertNotNull($user->fresh()->email_verified_at);
        Notification::assertNothingSent();
    }

    public function test_reopening_a_verification_link_does_not_repeat_the_verified_email(): void
    {
        $user = User::factory()->create(['role' => 'guardian', 'email_verified_at' => null]);
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->get($url)->assertRedirect();
        $this->get($url)->assertRedirect();

        $this->assertSame(1, Log::where('action', 'email_verified')->where('entity_id', $user->id)->count());
    }

    public function test_a_progress_comment_needs_a_response_before_it_is_saved(): void
    {
        $item = EccdChecklistItem::create(['domain' => 'gross_motor', 'activity' => 'Climbs on chair', 'item_number' => 1]);

        $this->actingAs($this->teacherUser)
            ->from(route('progress.create', ['child_id' => $this->child->id, 'domain' => 'gross_motor']))
            ->post(route('progress.store'), [
                'child_id' => $this->child->id,
                'domain' => 'gross_motor',
                'assessment_date' => '2026-10-01',
                'comments' => [$item->id => 'Needed help'],
            ])
            ->assertSessionHasErrors("comments.{$item->id}");

        $this->assertSame(0, Domain::count());
    }

    public function test_log_filters_accept_a_single_date_and_literal_wildcards(): void
    {
        $this->actingAs($this->teacherUser);
        recordLog('viewed', 'Child', 1, 'Plain entry');
        recordLog('viewed', 'Child', 2, 'Progress 100% done');

        $this->get(route('logs.index', ['to_date' => now()->toDateString()]))
            ->assertOk()
            ->assertSessionHasNoErrors()
            ->assertSee('Plain entry');

        $this->get(route('logs.index', ['from_date' => now()->addDay()->toDateString()]))
            ->assertOk()
            ->assertDontSee('Plain entry');

        $this->get(route('logs.index', ['search' => '100%']))
            ->assertOk()
            ->assertSee('Progress 100% done')
            ->assertDontSee('Plain entry');

        $this->get(route('logs.index', ['search' => '%']))
            ->assertOk()
            ->assertDontSee('Plain entry');
    }

    public function test_the_unused_child_store_endpoint_is_removed(): void
    {
        $this->actingAs($this->teacherUser)
            ->post('/children', ['guardian_id' => $this->guardian->id, 'first_name' => 'X'])
            ->assertStatus(405);
    }

    public function test_teacher_registration_uses_the_shared_contact_and_name_rules(): void
    {
        $this->post(route('auth.register.submit'), [
            'first_name' => 'Taylor1',
            'last_name' => 'Teacher',
            'sex' => 'Female',
            'contact_number' => '555-0100',
            'barangay' => 'Balite',
            'municipality' => 'Rodriguez',
            'province' => 'Rizal',
            'region' => 'CALABARZON',
            'email' => 'teacher2@example.com',
            'password' => 'a-secure-test-password',
            'password_confirmation' => 'a-secure-test-password',
        ])->assertSessionHasErrors(['first_name', 'contact_number']);

        $this->assertDatabaseMissing('users', ['email' => 'teacher2@example.com']);
    }

    public function test_teacher_registration_requires_every_address_part(): void
    {
        $this->post(route('auth.register.submit'), [
            'first_name' => 'Taylor',
            'last_name' => 'Teacher',
            'sex' => 'Female',
            'contact_number' => '09170000100',
            'address' => 'Old single address field',
            'email' => 'teacher3@example.com',
            'password' => 'a-secure-test-password',
            'password_confirmation' => 'a-secure-test-password',
        ])->assertSessionHasErrors(['barangay', 'municipality', 'province', 'region']);

        $this->assertDatabaseMissing('users', ['email' => 'teacher3@example.com']);
    }

    public function test_registration_form_has_the_address_parts_and_a_digits_only_contact_number(): void
    {
        $html = $this->get(route('auth.register.form'))->assertOk()->getContent();

        foreach (['barangay', 'municipality', 'province', 'region'] as $part) {
            $this->assertMatchesRegularExpression('/<input type="text" id="'.$part.'" name="'.$part.'"[^>]*required/', $html);
        }
        $this->assertDoesNotMatchRegularExpression('/name="address"/', $html);
        $this->assertMatchesRegularExpression('/name="contact_number"[^>]*maxlength="11"[^>]*pattern="09\[0-9\]\{9\}"[^>]*inputmode="numeric"[^>]*data-digits-only/', $html);
    }

    public function test_every_contact_number_field_accepts_digits_only(): void
    {
        $this->actingAs($this->teacherUser);
        $pages = [
            route('guardians.create'),
            route('guardians.edit', $this->guardian->id),
            route('settings.profile.edit'),
        ];

        foreach ($pages as $page) {
            $this->assertMatchesRegularExpression('/name="contact_number"[^>]*data-digits-only/', $this->get($page)->assertOk()->getContent(), $page);
        }
    }
}
