<?php
namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Blade::directive('inr', fn($e) => "<?php echo '₹' . number_format((float) ($e), 2); ?>");
        Blade::directive('d', fn($e) => "<?php echo ($e) ? \\Carbon\\Carbon::parse($e)->format('d M Y') : ''; ?>");
        // Route bindings use the standard {model} naming, so nothing else is required here.
    }
}
