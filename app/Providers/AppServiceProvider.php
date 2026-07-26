<?php

namespace App\Providers;

use App\Enums\NodeType;
use App\Pipeline\NodeHandlerRegistry;
use App\Pipeline\Nodes\ImportNodeHandler;
use App\Pipeline\Nodes\TransformNodeHandler;
use App\Pipeline\Sources\DatabaseSource;
use App\Pipeline\Sources\HttpApiSource;
use App\Pipeline\Sources\JsonFileSource;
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

        $this->app->singleton(NodeHandlerRegistry::class, function ($app) {
            return new NodeHandlerRegistry([
                NodeType::Import->value => $app->make(ImportNodeHandler::class),
                NodeType::Transform->value => $app->make(TransformNodeHandler::class),
            ]);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
