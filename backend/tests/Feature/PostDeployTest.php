<?php

namespace Tests\Feature;

use App\Http\Controllers\PostDeployController;
use App\Models\EccdChecklistItem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

/**
 * No RefreshDatabase: every test starts on an empty database, like the first deploy on a new Wasmer database.
 * A refused call must leave it empty, and the deploy's own call must build it.
 */
class PostDeployTest extends TestCase
{
    /** Shaped like the deploy's token (`openssl rand -hex 32`). */
    private const TOKEN = '3f9a1c7e5b2d4086a1e3c5b7d9f02468ace13579bdf02468ace13579bdf0246a';

    private function finishDeploy(string $token = self::TOKEN): TestResponse
    {
        return $this->withToken($token)->postJson(route('post-deploy'));
    }

    private function assertNothingRan(): void
    {
        $this->assertFalse(Schema::hasTable('migrations'), 'No migration should have run.');
    }

    public function test_it_is_closed_while_no_token_is_configured(): void
    {
        config(['littlestep.post_deploy_token' => null]);

        $this->postJson(route('post-deploy'))->assertNotFound();
        $this->finishDeploy()->assertNotFound();

        $this->assertNothingRan();
    }

    public function test_a_missing_or_wrong_token_gets_not_found_and_runs_nothing(): void
    {
        config(['littlestep.post_deploy_token' => self::TOKEN]);

        $this->postJson(route('post-deploy'))->assertNotFound();
        $this->finishDeploy(strrev(self::TOKEN))->assertNotFound();
        $this->finishDeploy(substr(self::TOKEN, 0, -1))->assertNotFound();

        $this->assertNothingRan();
    }

    public function test_a_short_configured_token_never_opens_it(): void
    {
        $short = str_repeat('a', PostDeployController::MIN_TOKEN_LENGTH - 1);
        config(['littlestep.post_deploy_token' => $short]);

        $this->finishDeploy($short)->assertNotFound();

        $this->assertNothingRan();
    }

    public function test_the_deploy_token_sets_up_a_brand_new_database_only_once(): void
    {
        // The live site keeps its cache in the database, whose cache tables only exist after the first migration.
        config(['littlestep.post_deploy_token' => self::TOKEN, 'cache.default' => 'database']);

        $this->finishDeploy()
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('steps.*.command', ['migrate', 'db:seed', 'view:cache'])
            ->assertJsonPath('steps.*.exit_code', [0, 0, 0]);
        $this->assertTrue(EccdChecklistItem::exists());

        // The same token again reports the work as done without seeding again.
        EccdChecklistItem::query()->delete();
        $this->finishDeploy()->assertOk()->assertExactJson(['ok' => true, 'already_done' => true]);

        $this->assertFalse(EccdChecklistItem::exists());
        // The lock (in the database's cache_locks table now) was given back.
        $this->assertTrue(Cache::lock(PostDeployController::LOCK_KEY, 600)->get());
    }

    public function test_a_call_while_an_earlier_one_is_still_running_gets_conflict(): void
    {
        config(['littlestep.post_deploy_token' => self::TOKEN]);
        // An earlier call, cut off by a proxy timeout, is still running the steps.
        $this->assertTrue(Cache::lock(PostDeployController::LOCK_KEY, 600)->get());
        Artisan::shouldReceive('call')->never();

        $this->finishDeploy()->assertStatus(409)->assertExactJson(['ok' => false, 'running' => true]);
    }

    public function test_a_failing_step_is_named_without_its_message(): void
    {
        config(['littlestep.post_deploy_token' => self::TOKEN]);
        Artisan::shouldReceive('call')->once()->with('migrate', ['--force' => true])->andReturn(0);
        Artisan::shouldReceive('output')->once()->andReturn('Nothing to migrate.');
        Artisan::shouldReceive('call')->once()->with('db:seed', ['--force' => true])
            ->andThrow(new RuntimeException("Duplicate entry 'Juan Dela Cruz' for key 'children.name'"));

        $response = $this->finishDeploy()
            ->assertStatus(500)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('failed_step', 'db:seed')
            ->assertJsonPath('error', 'RuntimeException')
            ->assertJsonPath('steps.0.command', 'migrate');

        // The deploy log is public: the message, which can quote database values, stays out of the response.
        $this->assertStringNotContainsString('Juan', $response->getContent());
        // A failed run gives the lock back, so the deploy's next try isn't told it is still running.
        $this->assertTrue(Cache::lock(PostDeployController::LOCK_KEY, 600)->get());
    }
}
