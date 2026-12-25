<?php

declare(strict_types=1);

namespace App\Providers;

use App\Languages\Keywords\KeywordSearches;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/** Creates the class for keyword search of each language, as named in config/languages.php. */
final class LanguageServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            KeywordSearches::class,
            fn(Application $app) => new KeywordSearches(
                collect(config('languages'))
                    ->groupBy('keywords', preserveKeys: true)
                    ->map(fn($languages, $class) => $app->make($class, ['languages' => $languages->all()]))
                    ->values(),
            ),
        );
    }
}
