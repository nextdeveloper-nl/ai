<?php


namespace NextDeveloper\AI;

use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Support\Facades\Log;
use NextDeveloper\Commons\AbstractServiceProvider;

/**
 * Class AIServiceProvider
 *
 * @package NextDeveloper\AI
 */
class AIServiceProvider extends AbstractServiceProvider
{
    /**
     * @var bool
     */
    protected $defer = false;

    /**
     * @return void
     * @throws \Exception
     *
     */
    public function boot()
    {
        $this->publishes([
            __DIR__ . '/../config/ai.php' => config_path('ai.php'),
        ], 'config');

        $this->loadViewsFrom($this->dir . '/../resources/views', 'AI');

//        $this->bootErrorHandler();
        $this->bootChannelRoutes();
        $this->bootModelBindings();
        $this->bootLogger();
    }

    /**
     * @return void
     */
    public function register()
    {
        // Merge config first: api.routes.php reads ai.llm.* while routes are registered.
        $this->mergeConfigFrom(__DIR__ . '/../config/ai.php', 'ai');

        $this->registerHelpers();
        $this->registerMiddlewares('ai');
        $this->registerRoutes();
        $this->registerCommands();
        $this->registerSchedule();

    }

    /**
     * @return void
     */
    public function bootLogger()
    {
//        $monolog = Log::getMonolog();
//        $monolog->pushProcessor(new \Monolog\Processor\WebProcessor());
//        $monolog->pushProcessor(new \Monolog\Processor\MemoryUsageProcessor());
//        $monolog->pushProcessor(new \Monolog\Processor\MemoryPeakUsageProcessor());
    }

    /**
     * @return array
     */
    public function provides()
    {
        return ['ai'];
    }

//    public function bootErrorHandler() {
//        $this->app->singleton(
//            ExceptionHandler::class,
//            Handler::class
//        );
//    }

    /**
     * @return void
     */
    private function bootChannelRoutes()
    {
        if (file_exists(($file = $this->dir . '/../config/channel.routes.php'))) {
            require_once $file;
        }
    }

    /**
     * Register module routes
     *
     * @return void
     */
    protected function registerRoutes()
    {
        if (!$this->app->routesAreCached() && config('leo.allowed_routes.ai', true)) {
            $this->app['router']
                ->namespace('NextDeveloper\AI\Http\Controllers')
                ->middleware([
                    // Fail closed: these routes sit outside the host app's `api` group, so nothing else rejects
                    // anonymous callers. Authenticate skips app.anonymous_uris (the API-key proxy at /ai/v1/*).
                    \NextDeveloper\IAM\Http\Middleware\Authenticate::class,
                    \NextDeveloper\AI\Http\Middlewares\EnsureAiRoles::class,
                ])
                ->group(__DIR__ . DIRECTORY_SEPARATOR . 'Http' . DIRECTORY_SEPARATOR . 'api.routes.php');
        }
    }

    /**
     * Registers module based commands
     * @return void
     */
    /**
     * Upstream prices change, so the models of the platform providers are refreshed on a schedule.
     */
    protected function registerSchedule(): void
    {
        $this->app->booted(function () {
            $this->app->make(\Illuminate\Console\Scheduling\Schedule::class)
                ->command('ai:llm-sync')
                ->cron(config('ai.llm.sync_cron', '0 * * * *'))
                ->when(function () {
                    try {
                        return \NextDeveloper\AI\Database\Models\LlmProviders::withoutGlobalScopes()->where(fn ($q) => $q->whereNull('iam_account_id')->orWhere('is_public', true))->where('is_active', true)->exists();
                    } catch (\Throwable) {
                        return false;
                    }
                })
                ->withoutOverlapping();

            // Daily speed test of the platform models (their 1-5 speed rating).
            $this->app->make(\Illuminate\Console\Scheduling\Schedule::class)
                ->command('ai:llm-speed-test')
                ->cron(config('ai.llm.speed_test_cron', '30 3 * * *'))
                ->withoutOverlapping();
        });
    }

    protected function registerCommands()
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                \NextDeveloper\AI\Console\Commands\SyncLlmModelsCommand::class,
                \NextDeveloper\AI\Console\Commands\MeasureModelSpeedCommand::class,
                \NextDeveloper\AI\Console\Commands\CreateLlmProviderCommand::class,
                \NextDeveloper\AI\Console\Commands\SeedHelperAliasesCommand::class,
            ]);
        }
    }
    // EDIT AFTER HERE - WARNING: ABOVE THIS LINE MAY BE REGENERATED AND YOU MAY LOSE CODE
}
