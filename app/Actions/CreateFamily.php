<?php

namespace App\Actions;

use App\Enums\FamilyRole;
use App\Models\Family;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CreateFamily
{
    public function __construct(private CreateDefaultCategories $createDefaultCategories) {}

    /**
     * Create a family owned by the given member, with its first house and
     * the default categories. It lives in the given timezone, usually the
     * owner's browser's, or Toronto when that isn't a known one.
     */
    public function handle(User $owner, ?string $timezone = null): Family
    {
        return DB::transaction(function () use ($owner, $timezone): Family {
            $family = Family::create([
                'name' => Str::before($owner->name, ' ')."'s family",
                'timezone' => in_array($timezone, Family::timezones(), true) ? $timezone : Family::DEFAULT_TIMEZONE,
            ]);

            $family->members()->attach($owner, ['role' => FamilyRole::Owner]);

            $family->houses()->create(['name' => 'Our house']);

            $this->createDefaultCategories->handle($family);

            Log::info('family.created', ['family_id' => $family->id, 'owner_id' => $owner->id, 'timezone' => $family->timezone]);

            return $family;
        });
    }
}
