<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** The owner account of a restaurant, as managed by the super admin. */
class OwnerController extends Controller
{
    public function update(Request $request, Restaurant $restaurant)
    {
        $owner = $this->owner($restaurant);

        $owner->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($owner)],
        ]));

        return back()->with('success', 'Akun owner berhasil diperbarui.');
    }

    /**
     * Sets a random password and shows it once, so it can be handed to the owner.
     * Their other sessions are not kept: remember tokens are rotated.
     */
    public function resetPassword(Restaurant $restaurant)
    {
        $owner = $this->owner($restaurant);
        $password = Str::password(12, symbols: false);

        $owner->forceFill([
            'password' => $password, // hashed by the model cast
            'remember_token' => Str::random(60),
        ])->save();

        return back()
            ->with('success', "Password owner \"{$owner->name}\" sudah direset.")
            ->with('new_password', $password);
    }

    private function owner(Restaurant $restaurant): User
    {
        $owner = $restaurant->owners()->oldest('id')->first();

        abort_if($owner === null, 404);

        return $owner;
    }
}
