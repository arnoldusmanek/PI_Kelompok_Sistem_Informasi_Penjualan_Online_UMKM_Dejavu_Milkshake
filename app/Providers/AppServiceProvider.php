<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
        Paginator::defaultView('pagination.simple');

        // @rp($angka) => "Rp 22.000"
        Blade::directive('rp', fn ($expr) => "<?php echo 'Rp ' . number_format((float) ({$expr}), 0, ',', '.'); ?>");
    }
}
