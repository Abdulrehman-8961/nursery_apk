<?php

namespace App\Providers;

use App\Support\DashboardEntityLogCleanup;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\ServiceProvider;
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
        Validator::extend('image_or_heic', function ($attribute, $value) {
            if (!$value instanceof UploadedFile) {
                return false;
            }

            $field = '_image_or_heic_upload';

            if (Validator::make([$field => $value], [$field => ['image']])->passes()) {
                return true;
            }

            return Validator::make([$field => $value], [$field => ['mimes:heic,heif']])->passes();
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
