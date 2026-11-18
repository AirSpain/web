import {HubSelector} from "@cristian9751/sky-portal-component-library";
import {router} from "@inertiajs/react";

export  default function DashboardHubSelector({hubs, airlineId}: { hubs: string[], airlineId: number }) {

    return <HubSelector hubs={hubs} onSelected={(icao: string) => {
        return new Promise<void>((resolve, reject) => {
            router.get('/dashboard/bid/map', {
                airlineId: airlineId,
                hub: icao
            }, {
                onSuccess: () => resolve(),
                onError: (errors) => reject(errors)
            })
        })
    }}/>;
}
