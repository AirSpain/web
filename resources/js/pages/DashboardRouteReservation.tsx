import {type AirportLocation, RouteReservation} from "@cristian9751/sky-portal-component-library";
import { router } from "@inertiajs/react";
import { useState } from "react";
import { toast } from "sonner";
import { useWebText } from "@/lib/web-texts";

export default function DashboardRouteReservation({defaultDeparture, airlineId} : {defaultDeparture: AirportLocation, airlineId : string  }) {
    const T = useWebText('jumpseat');
    // RouteReservation keeps its own departure: a new key puts it back where the server says the pilot is.
    const [reset, setReset] = useState(0);

    // Jumpseat: the pilot travels to the chosen airport, in this airline only (airline_user.location).
    const jumpseat = (icao: string) => {
        router.post('/dashboard/jumpseat', { airlineId, icao }, {
            preserveScroll: true,
            onSuccess: () => toast.success(T('done', { icao })),
            onError: (errors) => {
                const reason = (errors as Record<string, string>).jumpseat;
                toast.error(T(reason ? `error_${reason}` : 'error_generic'));
                setReset((n) => n + 1);
            },
        });
    };

    return <RouteReservation
        key={`${defaultDeparture.icao}-${reset}`}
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
        onJumpseat={jumpseat}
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
