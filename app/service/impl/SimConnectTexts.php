<?php

namespace App\service\impl;

/**
 * The texts of the Start flight button and the pairing popup, from lang/{locale}.json (keys "simconnect.*"),
 * so they follow the web's existing translations.
 */
final class SimConnectTexts
{
    public const KEYS = [
        'simconnect.start_flight', 'simconnect.needs_dispatch', 'simconnect.starting', 'simconnect.waiting_listener',
        'simconnect.tracking', 'simconnect.phase', 'simconnect.completed', 'simconnect.cancelled', 'simconnect.abandoned',
        'simconnect.failed_listener_offline', 'simconnect.failed_sim_not_running', 'simconnect.failed_generic',
        'simconnect.error_listener_offline', 'simconnect.error_sim_not_running', 'simconnect.error_not_dispatched',
        'simconnect.error_generic', 'simconnect.choose_device', 'simconnect.finish_flight', 'simconnect.cancel_flight',
        'simconnect.confirm_cancel', 'simconnect.confirm_finish', 'simconnect.pair_title', 'simconnect.pair_intro',
        'simconnect.pair_expires', 'simconnect.pair_expired', 'simconnect.pair_new_code', 'simconnect.pair_waiting',
        'simconnect.pair_done', 'simconnect.devices_title', 'simconnect.devices_none', 'simconnect.device_online',
        'simconnect.device_offline', 'simconnect.device_sim_open', 'simconnect.unpair', 'simconnect.confirm_unpair',
        'simconnect.pair_another', 'simconnect.manage_devices', 'simconnect.close', 'simconnect.retry',
        'simconnect.phase_preflight', 'simconnect.phase_pushback', 'simconnect.phase_taxi_out', 'simconnect.phase_takeoff',
        'simconnect.phase_climb', 'simconnect.phase_cruise', 'simconnect.phase_descent', 'simconnect.phase_approach',
        'simconnect.phase_landing', 'simconnect.phase_taxi_in', 'simconnect.phase_arrived',
    ];

    /** ['start_flight' => 'Iniciar vuelo', ...] in the current locale. */
    public static function current(): array
    {
        $out = [];
        foreach (self::KEYS as $key) {
            $out[substr($key, strlen('simconnect.'))] = __($key);
        }

        return $out;
    }
}
