<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Finishes a Wasmer deploy on the live app: migrate, db:seed and view:cache. Wasmer's free plan has no SSH, so
 * deploy/wasmer/build.sh calls POST /api/post-deploy once the new version is live. Before deploying, it saves a new
 * random POST_DEPLOY_TOKEN as an app secret. Each token works once: calling again with it only reports that the
 * work is done, and a call while an earlier one is still running gets 409.
 */
class PostDeployController extends Controller
{
    /** A shorter configured token is ignored, so a weak value can never open this endpoint. */
    public const MIN_TOKEN_LENGTH = 32;

    /** Held while the steps run, so a retry (after a proxy timeout, say) never runs them a second time at once. */
    public const LOCK_KEY = 'post-deploy:running';

    private const DONE_CACHE_KEY = 'post-deploy:done';

    /** How long the steps may run. The lock lasts longer, in case the request dies without releasing it. */
    private const TIME_LIMIT_SECONDS = 300;

    private const LOCK_SECONDS = 600;

    /** Folders Laravel needs inside its storage folder, which is the /data volume on Wasmer (LARAVEL_STORAGE_PATH). */
    private const STORAGE_FOLDERS = [
        'app/private', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs', 'fonts',
    ];

    /** The artisan commands, run in this order. Each is safe to repeat. */
    private const STEPS = [
        'migrate' => ['--force' => true],
        'db:seed' => ['--force' => true],
        'view:cache' => [],
    ];

    public function __invoke(Request $request): JsonResponse
    {
        $token = (string) config('littlestep.post_deploy_token');

        // 404 rather than 401: without the deploy's token, this endpoint looks like it doesn't exist.
        abort_if(
            strlen($token) < self::MIN_TOKEN_LENGTH || ! hash_equals($token, (string) $request->bearerToken()),
            404
        );

        // A brand-new database has no cache tables until the first migration, so the lock and the "done" mark
        // can't be read then. A failed lookup (null) means "go ahead".
        $lock = Cache::lock(self::LOCK_KEY, self::LOCK_SECONDS);
        $locked = rescue(fn () => $lock->get(), null, false);
        if ($locked === false) {
            return response()->json(['ok' => false, 'running' => true], 409);
        }

        try {
            return $this->finish(hash('sha256', $token));
        } finally {
            if ($locked) {
                rescue(fn () => $lock->release());
            }
        }
    }

    private function finish(string $tokenHash): JsonResponse
    {
        if (rescue(fn () => Cache::get(self::DONE_CACHE_KEY), null, false) === $tokenHash) {
            return response()->json(['ok' => true, 'already_done' => true]);
        }

        set_time_limit(self::TIME_LIMIT_SECONDS);

        foreach (self::STORAGE_FOLDERS as $folder) {
            File::ensureDirectoryExists(storage_path($folder));
        }

        $steps = [];
        foreach (self::STEPS as $command => $options) {
            try {
                $exitCode = Artisan::call($command, $options);
            } catch (Throwable $exception) {
                // The message can quote database values such as children's names, and the deploy log on GitHub is
                // public, so only the exception's class is returned. The full error goes to the app's log on wasmer.io.
                report($exception);

                return $this->failed($command, $steps, class_basename($exception));
            }

            $steps[] = ['command' => $command, 'exit_code' => $exitCode, 'output' => trim(Artisan::output())];

            if ($exitCode !== 0) {
                return $this->failed($command, $steps);
            }
        }

        Cache::forever(self::DONE_CACHE_KEY, $tokenHash);

        return response()->json(['ok' => true, 'steps' => $steps]);
    }

    /** @param  list<array{command: string, exit_code: int, output: string}>  $steps  the steps that finished */
    private function failed(string $command, array $steps, ?string $error = null): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'failed_step' => $command,
            'error' => $error,
            'steps' => $steps,
        ], 500);
    }
}
