<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\FamilyUpdateRequest;
use App\Models\Family;
use App\Support\Tenancy\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class FamilyController extends Controller
{
    /**
     * Show the family's settings page.
     */
    public function edit(Tenant $tenant): Response
    {
        return Inertia::render('settings/Family', [
            'family' => $tenant->family()->only(['id', 'name', 'timezone']),
            'timezones' => Family::timezones(),
        ]);
    }

    /**
     * Update the family's name and timezone.
     */
    public function update(FamilyUpdateRequest $request, Tenant $tenant): RedirectResponse
    {
        $family = $tenant->family();
        $family->update($request->validated());

        Log::info('family.updated', ['family_id' => $family->id, 'changes' => Arr::except($family->getChanges(), ['updated_at'])]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Family updated.')]);

        return to_route('family.edit');
    }
}
