<?php

namespace Modules\Semana\Providers;

use App\Policies\DuenoPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Semana\Entities\ScheduleEntry;
use Modules\Semana\Entities\ScheduleItem;
use Modules\Semana\Entities\ScheduleRow;
use Modules\Semana\Entities\ScheduleTag;
use Modules\Semana\Entities\WeekNote;

class SemanaServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(module_path('Semana', 'resources/views'), 'semana');

        foreach ([ScheduleEntry::class, ScheduleItem::class, ScheduleRow::class, ScheduleTag::class, WeekNote::class] as $modelo) {
            Gate::policy($modelo, DuenoPolicy::class);
        }
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }
}
