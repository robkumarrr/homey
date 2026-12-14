<?php

namespace App\Listeners;

use Illuminate\Database\Events\ModelsPruned;
use Illuminate\Support\Facades\Log;

/**
 * Logs how many records a scheduled prune removed, such as Recently deleted
 * entries past their 30 days.
 */
class LogPrunedRecords
{
    public function handle(ModelsPruned $event): void
    {
        Log::info('records.purged', ['model' => class_basename($event->model), 'count' => $event->count]);
    }
}
