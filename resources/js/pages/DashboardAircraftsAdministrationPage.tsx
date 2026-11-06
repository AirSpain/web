import {
    type AircraftsAdministrationProps,
    DashboardAircraftsAdministration
} from "@cristian9751/sky-portal-component-library";

type Props = Pick<AircraftsAdministrationProps, "airlines" | "aircraftTypes" | "aircrafts">;


export default function DashboardAircraftsAdministrationPage(props : Props) {
    return <DashboardAircraftsAdministration {...props}></DashboardAircraftsAdministration>
}
