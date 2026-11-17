import {type Airline, AirlineSelector} from "@cristian9751/sky-portal-component-library";
import {router} from "@inertiajs/react";

export default function DashboardAirlineSelectorPage({airlines} : {airlines : Airline[]}) {
    const onSelected = (airline: Airline) => {
        return new Promise<void>((resolve, reject) => {
            router.get('/dashboard/bid/map', {
                airlineId: airline.id,
            }, {
                onSuccess: () => resolve(),
                onError: (errors) => reject(errors)
            })
        })
    }

    return <AirlineSelector airlines={airlines} onSelect={onSelected}></AirlineSelector>
}
