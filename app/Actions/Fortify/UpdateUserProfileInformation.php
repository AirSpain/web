<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    public function update(User $user, array $input): void
    {
        // Normaliza el ICAO antes de validar
        if (filled($input['nearest_icao'] ?? null)) {
            $input['nearest_icao'] = strtoupper(trim($input['nearest_icao']));
        }

        // validateWithBag devuelve solo los campos que tienen regla,
        // así que nada más puede colarse desde el request.
        $data = Validator::make($input, [
            'name'         => ['required', 'string', 'max:255'],
            'surname'      => ['required', 'string', 'max:255'],
            'email'        => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'country_code' => ['required', 'string', Rule::exists('countries', 'code')],
            'id_vatsim'    => ['nullable', 'integer', 'min:1', Rule::unique('users', 'id_vatsim')->ignore($user->id)],
            'id_ivao'      => ['nullable', 'integer', 'min:1', Rule::unique('users', 'id_ivao')->ignore($user->id)],
            'id_simbrief'  => ['nullable', 'string', 'max:64'],
            'nearest_icao' => ['nullable', 'string', 'size:4', Rule::exists('airports', 'icao')],
        ])->validateWithBag('updateProfileInformation');

        $emailChanged = $data['email'] !== $user->email;

        $user->forceFill(
            $data + ($emailChanged ? ['email_verified_at' => null] : [])
        )->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }
    }
}
