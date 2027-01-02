<?php

use App\Models\Pilot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require_once __DIR__.'/SimConnect/helpers.php';

/** The airports table comes from a separate SQL script in production: a minimal one for the tests. */
function jumpseatWorld(): void
{
    if (! Schema::hasTable('airports')) {
        Schema::create('airports', function ($t) {
            $t->string('icao', 4)->primary();
            $t->string('name')->nullable();
            $t->double('latitude')->nullable();
            $t->double('longitude')->nullable();
            $t->boolean('is_hub')->default(false);
        });
    }
    foreach (['LEMD' => 'Madrid', 'LEBL' => 'Barcelona', 'GCLP' => 'Gran Canaria'] as $icao => $name) {
        DB::table('airports')->insert(['icao' => $icao, 'name' => $name, 'latitude' => 40, 'longitude' => -3]);
    }
    foreach ([1 => 'Air Spain', 2 => 'Air Spain Cargo', 3 => 'Other'] as $id => $name) {
        DB::table('airlines')->insert(['id' => $id, 'name' => $name, 'description' => $name, 'callsign' => 'AS'.$id, 'money' => 0, 'is_charter' => false, 'created_at' => now(), 'updated_at' => now()]);
    }
}

function pilotAt($user, int $airlineId, string $icao): void
{
    DB::table('airline_user')->insert(['user_id' => $user->id, 'airline_id' => $airlineId, 'location' => $icao, 'created_at' => now(), 'updated_at' => now()]);
}

function locationOf($user, int $airlineId): ?string
{
    return Pilot::where('user_id', $user->id)->where('airline_id', $airlineId)->value('location');
}

beforeEach(function () {
    withoutRedisPermissions();
    jumpseatWorld();
});

it('moves the pilot to another airport, in that airline only', function () {
    $user = simUser();
    pilotAt($user, 1, 'LEMD');
    pilotAt($user, 2, 'LEMD');

    $this->actingAs($user)->post('/dashboard/jumpseat', ['airlineId' => 1, 'icao' => 'lebl'])
        ->assertRedirect('/dashboard/bid/map?airlineId=1')->assertSessionHasNoErrors();

    expect(locationOf($user, 1))->toBe('LEBL');
    expect(locationOf($user, 2))->toBe('LEMD'); // the other airline keeps its own location
});

it('says why a jumpseat is not possible and moves nothing', function () {
    $user = simUser();
    pilotAt($user, 1, 'LEMD');

    $this->actingAs($user)->post('/dashboard/jumpseat', ['airlineId' => 1, 'icao' => 'XXXX'])->assertSessionHasErrors(['jumpseat' => 'unknown_airport']);
    $this->actingAs($user)->post('/dashboard/jumpseat', ['airlineId' => 3, 'icao' => 'LEBL'])->assertSessionHasErrors(['jumpseat' => 'not_a_pilot']);
    $this->actingAs($user)->post('/dashboard/jumpseat', ['airlineId' => 1])->assertSessionHasErrors(['icao']);
    $this->actingAs($user)->post('/dashboard/jumpseat', ['airlineId' => 99, 'icao' => 'LEBL'])->assertNotFound();

    dispatchedBid($user); // a booking departs from where the pilot is
    $this->actingAs($user)->post('/dashboard/jumpseat', ['airlineId' => 1, 'icao' => 'GCLP'])->assertSessionHasErrors(['jumpseat' => 'has_bid']);

    expect(locationOf($user, 1))->toBe('LEMD');
});

it('needs a logged-in pilot', function () {
    $this->post('/dashboard/jumpseat', ['airlineId' => 1, 'icao' => 'LEBL'])->assertRedirect('/login');
});

it('has the jumpseat texts in the four languages', function () {
    foreach (['es', 'en', 'fr', 'de'] as $locale) {
        $json = json_decode(file_get_contents(lang_path("{$locale}.json")), true);
        foreach (['done', 'error_has_bid', 'error_unknown_airport', 'error_not_a_pilot', 'error_generic'] as $key) {
            expect($json)->toHaveKey("jumpseat.{$key}");
        }
        expect($json['jumpseat.done'])->toContain(':icao');
    }
});
