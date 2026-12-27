<?php

namespace App\Providers;

use App\View\Composers\AppShellComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer(['components.layouts.app', 'components.layouts.pos'], AppShellComposer::class);
    }
}
