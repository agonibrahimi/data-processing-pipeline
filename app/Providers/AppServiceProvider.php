<?php

namespace App\Providers;

use App\Enums\NodeType;
use App\Pipeline\Destinations\DatabaseDestination;
use App\Pipeline\Destinations\JsonFileDestination;
use App\Pipeline\NodeHandlerRegistry;
use App\Pipeline\Nodes\ExportNodeHandler;
use App\Pipeline\Nodes\FilterNodeHandler;
use App\Pipeline\Nodes\ImportNodeHandler;
use App\Pipeline\Nodes\SortNodeHandler;
use App\Pipeline\Nodes\TransformNodeHandler;
use App\Pipeline\Sources\DatabaseSource;
use App\Pipeline\Sources\HttpApiSource;
use App\Pipeline\Sources\JsonFileSource;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ImportNodeHandler::class, function ($app) {
            return new ImportNodeHandler([
                'file' => new JsonFileSource(storage_path('app')),
                'database' => $app->make(DatabaseSource::class),
                'http_api' => $app->make(HttpApiSource::class),
            ]);
        });

        $this->app->singleton(ExportNodeHandler::class, function ($app) {
            return new ExportNodeHandler([
                'file' => new JsonFileDestination(storage_path('app')),
                'database' => $app->make(DatabaseDestination::class),
            ]);
        });

        $this->app->singleton(NodeHandlerRegistry::class, function ($app) {
            return new NodeHandlerRegistry([
                NodeType::Import->value => $app->make(ImportNodeHandler::class),
                NodeType::Transform->value => $app->make(TransformNodeHandler::class),
                NodeType::Filter->value => $app->make(FilterNodeHandler::class),
                NodeType::Sort->value => $app->make(SortNodeHandler::class),
                NodeType::Export->value => $app->make(ExportNodeHandler::class),
            ]);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Role management (role CRUD + user-role assignment) is admin-only.
        Gate::define('manage-roles', fn (User $user): bool => $user->hasRole('Admin'));
    }
}
