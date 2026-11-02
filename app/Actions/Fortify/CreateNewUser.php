<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Exceptions\InvalidAirportIcaoException;
use App\Models\Airport;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();


        $used = User::pluck('pilot_number')->all();
        $pilotNumber = min(array_diff(range(1, count($used) + 1), $used));


        $icao = $input['airport'];
        $nearestIcaoExists = Airport::exists('nearest_icao', $icao);

        if (!$nearestIcaoExists) {
            throw new InvalidAirportIcaoException($icao);
        }

        return retry(3, function () use ($input, $icao) {
            return DB::transaction(function () use ($input, $icao) {
                $used = User::pluck('pilot_number')
                    ->map(fn ($n) => (int) $n)
                    ->all();

                $pilotNumber = min(array_diff(range(1, count($used) + 1), $used));

                return User::create([
                    'name' => $input['name'],
                    'surname' => $input['surname'],
                    'email' => $input['email'],
                    'password' => $input['password'],
                    'pilot_number' => str_pad($pilotNumber, 3, '0', STR_PAD_LEFT),
                    'country_code' => $input['country_code'],
                    'id_ivao' => $input['id_ivao'],
                    'id_vatsim' => $input['id_vatsim'],
                    'id_simbrief' => $input['id_simbrief'],
                    'nearest_icao' => $icao,
                ]);
            });
        }, 50);
    }
}
