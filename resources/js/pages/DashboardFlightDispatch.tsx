import type {AirportLocation, Aircraft, AircraftType} from "@cristian9751/sky-portal-component-library";
import { FlightDispatch} from "@cristian9751/sky-portal-component-library"
export default function DashboardFlightDispatch({departure, arrival, aircrafts, aircraftTypes} : {
    departure: AirportLocation
    arrival: AirportLocation
    aircrafts: Aircraft[]
    aircraftTypes : AircraftType[]


} ) {
    const onDispatch = (aircraftId : string, alternates: string[])=>
        new Promise<void>((resolve, reject) => {

        })
    return <FlightDispatch
        departure={departure}
        arrival={arrival}
        aircrafts={aircrafts}
        aircraftTypes={aircraftTypes}
        onDispatch={onDispatch}
    />
}
