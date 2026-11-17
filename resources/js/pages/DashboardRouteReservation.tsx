import {type AirportLocation, RouteReservation} from "@cristian9751/sky-portal-component-library";
import { router } from "@inertiajs/react";
export default function DashboardRouteReservation({defaultDeparture, airlineId} : {defaultDeparture: AirportLocation, airlineId : string  }) {
    return <RouteReservation
        defaultDeparture={defaultDeparture}
        fetchDestinations={async (icao: string): Promise<AirportLocation[]> => {
            const params = new URLSearchParams({
                airlineId: airlineId,
                departureAirportIcao: icao,
            });

            const res = await fetch(`/dashboard/destinations?${params.toString()}`, {
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
            });

            if (!res.ok) throw new Error("Error fetching destinations");
            return res.json();
        }}
        onBidded={(departureIcao : string, arrivalIcao: string ) => {
            return new Promise<void>((resolve, reject) => {
                router.post('/dashboard/bid', {
                    airlineId: airlineId,
                    departureIcao: departureIcao,
                    arrivalIcao: arrivalIcao
                }, {
                    onSuccess: () => resolve(),
                    onError: (errors) => reject(errors)
                })
            })
        }}
    />
}
