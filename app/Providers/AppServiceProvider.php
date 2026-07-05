<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        View::composer('*', function ($view): void {
            static $genres = null;

            if ($genres === null) {
                $genres = DB::table('genres')->orderBy('name')->get();
            }

            $view->with('sidebarGenres', $genres);
        });
    }
}
