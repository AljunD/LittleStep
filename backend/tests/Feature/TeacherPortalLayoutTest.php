<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\Guardian;
use App\Models\ProgressRecord;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TeacherPortalLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_show_the_littlestep_logo(): void
    {
        foreach (['login', 'auth.register.form'] as $route) {
            $html = $this->get(route($route))
                ->assertOk()
                ->assertSee('<img src="'.asset('images/littlestep-logo.png').'" alt="LittleStep"', false)
                ->assertSee('class="auth-backdrop', false)
                ->getContent();

            // The blurred page background is set in the nonced style block, so it never depends on the Tailwind build.
            $this->assertMatchesRegularExpression(
                '/<style nonce="[^"]+">.*\.auth-backdrop \{\s*background-image: url\(\''.preg_quote(asset('images/background.png'), '/').'\'\);/s',
                $html
            );
        }
    }

    public function test_an_open_page_can_check_that_the_teacher_is_still_signed_in(): void
    {
        $this->getJson(route('session.check'))->assertUnauthorized();

        /** @var User $guardianUser */
        $guardianUser = User::factory()->create(['role' => 'guardian']);
        $this->actingAs($guardianUser)->getJson(route('session.check'))->assertForbidden();

        $teacherUser = $this->teacherUser();
        $response = $this->actingAs($teacherUser)->getJson(route('session.check'))->assertOk();
        $this->assertSame(csrf_token(), $response->json('token'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $this->get(route('guardians.create'))
            ->assertSee('data-session-url="'.route('session.check').'"', false)
            ->assertSee('<dialog id="session-dialog"', false)
            ->assertSee('What you typed is still here.');
    }

    public function test_a_form_sent_from_a_page_left_open_too_long_explains_what_happened(): void
    {
        $expired = fn () => throw new TokenMismatchException;
        Route::post('/expired-form', $expired)->middleware('web');
        Route::post('/expired-sign-in', $expired)->middleware('web')->name('auth.login.submit');
        Route::getRoutes()->refreshNameLookups();
        $form = route('guardians.create');

        // Signed out meanwhile: sign in first.
        $this->from($form)->post('/expired-form')->assertRedirect(route('login'))->assertSessionHas('error');
        // The sign-in page itself was left open: stay there, with the email.
        $this->from(route('login'))->post('/expired-sign-in', ['email' => 'teacher@example.com', 'password' => 'Secret-Password-1'])
            ->assertRedirect(route('login'))
            ->assertSessionHasInput('email', 'teacher@example.com')
            ->assertSessionHas('error', 'This page was open for too long. Please check it and try again.');
        $this->assertNull(session()->getOldInput('password'));
        // Signed in again in another tab: back to the form, with what was typed.
        $this->actingAs($this->teacherUser())->from($form)->post('/expired-form', ['first_name' => 'Maria'])
            ->assertRedirect($form)->assertSessionHasInput('first_name', 'Maria')->assertSessionHas('error');
        // Scripts still get the plain answer.
        $this->postJson('/expired-form')->assertStatus(419);
    }

    private function teacherUser(): User
    {
        /** @var User $user */
        $user = User::factory()->create(['role' => 'teacher']);
        Teacher::create([
            'user_id' => $user->id, 'first_name' => 'Taylor', 'middle_name' => null, 'last_name' => 'Teacher',
            'sex' => 'Female', 'contact_number' => '09170000000', 'address' => 'Teacher Address',
        ]);

        return $user;
    }

    public function test_dashboard_renders_records_and_marks_the_active_sidebar_link(): void
    {
        /** @var User $teacherUser */
        $teacherUser = User::factory()->create(['role' => 'teacher']);
        $teacher = Teacher::create([
            'user_id' => $teacherUser->id,
            'first_name' => 'Taylor',
            'middle_name' => null,
            'last_name' => 'Teacher',
            'sex' => 'Female',
            'contact_number' => '09170000000',
            'address' => 'Teacher address',
        ]);
        $guardian = Guardian::create([
            'user_id' => User::factory()->create(['role' => 'guardian'])->id,
            'first_name' => 'Casey',
            'middle_name' => null,
            'last_name' => 'Guardian',
            'sex' => 'Female',
            'contact_number' => '09170000001',
            'address' => 'Guardian address',
            'relationship_to_child' => 'Mother',
        ]);
        $child = Child::create([
            'guardian_id' => $guardian->id,
            'first_name' => 'Jordan',
            'middle_name' => null,
            'last_name' => 'Child',
            'sex' => 'Female',
            'date_of_birth' => '2022-01-15',
            'address' => 'Child address',
            'handedness' => 'right',
            'is_studying' => false,
        ]);
        ProgressRecord::create([
            'child_id' => $child->id,
            'teacher_id' => $teacher->id,
            'evaluation_date' => '2026-10-01',
            'evaluation_number' => 1,
            'status' => 'pending',
        ]);

        $html = $this->actingAs($teacherUser)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Taylor!')
            ->assertSee('Jordan Child')
            ->assertSee('Action required')
            ->assertDontSee('KidWatch')
            ->assertSee('<img src="'.asset('images/littlestep-logo.png').'" alt="LittleStep"', false)
            // The dark theme swaps in a recolored logo instead of a white badge behind it.
            ->assertSee('<img src="'.asset('images/littlestep-logo-dark.png').'" alt="LittleStep"', false)
            ->assertDontSee('dark:bg-[#ffffff]', false)
            ->assertSee('<link rel="icon" type="image/png" href="'.asset('images/littlestep-mark.png').'">', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/href="'.preg_quote(route('dashboard'), '/').'"\s+aria-current="page"/', $html);
        $this->assertDoesNotMatchRegularExpression('/href="'.preg_quote(route('guardians.index'), '/').'"\s+aria-current="page"/', $html);
    }
}
