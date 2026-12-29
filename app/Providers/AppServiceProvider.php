<?php

namespace App\Providers;

use App\Support\DashboardEntityLogCleanup;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Live site: always make https links, even when the CDN reaches Laravel over http.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Validator::extend('image_or_heic', function ($attribute, $value) {
            if (!$value instanceof UploadedFile) {
                return false;
            }

            // Photos only: Laravel's "image" rule also accepts SVG, which can carry script.
            $field = '_image_or_heic_upload';

            return Validator::make([$field => $value], [$field => ['mimes:jpg,jpeg,png,gif,webp,heic,heif']])->passes();
        }, 'The :attribute must be an image.');

        foreach (DashboardEntityLogCleanup::modelEntityMap() as $modelClass => $entityType) {
            $modelClass::deleting(function ($model) use ($entityType) {
                if (!DashboardEntityLogCleanup::automaticCleanupEnabled()) {
                    return;
                }

                DashboardEntityLogCleanup::purge(
                    $entityType,
                    (int) $model->getKey(),
                    isset($model->nursery_id) ? (int) $model->nursery_id : null
                );
            });
        }
    }
}
