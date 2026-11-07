import {
    AircraftInput,
    type AircraftsAdministrationProps,
    DashboardAircraftsAdministration
} from "@cristian9751/sky-portal-component-library";
import {router} from "@inertiajs/react";

type Props = Pick<AircraftsAdministrationProps, "airlines" | "aircraftTypes" | "aircrafts">;


export default function DashboardAircraftsAdministrationPage(props : Props) {
    const getAircrafts = () =>
        new Promise((resolve, reject) => {
            router.reload({
                only: ["aircrafts"],
                onSuccess: (page) => resolve((page.props.aircrafts ?? [])),
                onError: (errors) => reject(errors)
            });
        });
    return <DashboardAircraftsAdministration
        {...props}
        getAircrafts={getAircrafts}
        onBuyAircraft={(aircraft: AircraftInput) => {}}
        onSellAircraft={(id : string ) => {}}
    >

    </DashboardAircraftsAdministration>
}
