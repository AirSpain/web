
import {
    AirportLocation,
    Aircraft,
    AircraftType,
    DispatchableData,
    SimbriefOfp
} from "@cristian9751/sky-portal-component-library";

import { FlightDispatch } from "@cristian9751/sky-portal-component-library";
import { useState } from "react";
import {router} from "@inertiajs/react";
import StartFlightPanel from "@/components/simconnect/StartFlightPanel";
import { isOpen, type SimConnectProps } from "@/components/simconnect/simconnect";

type Props = {
    departure: AirportLocation;
    arrival: AirportLocation;
    aircrafts: Aircraft[];
    aircraftTypes: AircraftType[];
    ofp?: SimbriefOfp | null,
    simconnect?: SimConnectProps,
};

export default function DashboardFlightDispatch({
                                                    departure,
                                                    arrival,
                                                    aircrafts,
                                                    aircraftTypes,
                                                    ofp: initialOfp,
                                                    simconnect
                                                }: Props) {
    const [dispatchableData, setDispatchableData] =
        useState<DispatchableData | undefined>(undefined);
    const [ofp, setOfp] = useState<SimbriefOfp | null>(initialOfp);
    const onDispatch = async (
        aircraftId: string,
        alternates: string[]
    ): Promise<void> => {
        const getXsrfToken = () => {
            const cookie = document.cookie
                .split('; ')
                .find(row => row.startsWith('XSRF-TOKEN='));

            return cookie
                ? decodeURIComponent(cookie.split('=')[1])
                : '';
        };
        const response = await fetch('/dashboard/bid/dispatch', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': getXsrfToken(),
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                aircraftId: Number(aircraftId),
                alternates,
            }),
        });


        if (!response.ok) {
            const error = await response.json().catch(() => null);
            throw new Error(
                error?.message ?? `Error al despachar el vuelo (${response.status})`
            );
        }

        const data: DispatchableData = await response.json();

        console.log("DispatchableData:", data);

        setDispatchableData(data);
    };

    const onFetchOfp = async (): Promise<void> => {
        // El XML puede tardar un momento en estar disponible tras cerrarse el popup
        for (let attempt = 0; attempt < 3; attempt++) {
            const response = await fetch('/dashboard/bid/ofp', {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (response.ok) {
                setOfp(await response.json());
                return;
            }
            await new Promise((resolve) => setTimeout(resolve, 1500));
        }
        // Tras los tres intentos no hay plan: el usuario cerró el popup sin generarlo
    };

    const deleteBid = () => new Promise<void>((resolve, reject) => {
        router.post('/dashboard/bid/cancel', {}, {
            onSuccess: () => resolve(),
            onError: (errors) => reject(errors)
        })
    });

    // AirSpainSimConnect: once the flight is dispatched, the bottom row has "Eliminar reserva" on the
    // left and "Iniciar vuelo" on the right (StartFlightPanel). Before that, FlightDispatch shows its own row.
    const withStartFlight = simconnect !== undefined
        && (ofp != null || (simconnect.tracking !== null && isOpen(simconnect.tracking.status)));

    return (
        <div className="grid gap-4">
        <FlightDispatch
            departure={departure}
            arrival={arrival}
            aircrafts={aircrafts}
            aircraftTypes={aircraftTypes}
            onDispatch={onDispatch}
            dispatchableData={dispatchableData}
            onFetchOfp={onFetchOfp}
            ofp={ofp}
            onDeleteBid={withStartFlight ? undefined : deleteBid}
        />
        {withStartFlight && simconnect && <StartFlightPanel simconnect={simconnect} onDeleteBid={deleteBid} />}
        </div>
    );
}
