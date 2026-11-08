import {
    AircraftInput,
    type AircraftsAdministrationProps,
    DashboardAircraftsAdministration, useI18n
} from "@cristian9751/sky-portal-component-library";
import {router} from "@inertiajs/react";

type Props = Pick<AircraftsAdministrationProps, "airlines" | "aircraftTypes" | "aircrafts">;

export function mapError(errors : Object, t : any) {
    console.log(errors);
    if(Object.keys(errors)[0] == "registration") {
        if(Object.values(errors)[0].includes("format")) {
            return new Error(t.dashboard.admin.invalidRegistration)
        } else {
            return new Error(t.dashboard.admin.registrationExists)
        }
    }
    if (Object.keys(errors)[0] == "name")  return new Error(t.dashboard.admin.nameExists);
    if (Object.keys(errors)[0] == "money") return new Error(t.dashboard.admin.notEnoughMoney)
    return new Error(Object.values(errors).join(" ") || "Error");
}
export default function DashboardAircraftsAdministrationPage(props : Props) {
    const { t } = useI18n();
    const getAircrafts = () =>
        new Promise((resolve, reject) => {
            router.reload({
                only: ["aircrafts"],
                onSuccess: (page) => resolve((page.props.aircrafts ?? [])),
                onError: (errors) => {
                    reject(new Error(Object.values(errors).join(" ")))
                }
            });
        });
    return <DashboardAircraftsAdministration
        {...props}
        getAircrafts={getAircrafts}
        onBuyAircraft={(aircraft: AircraftInput) => {
            return new Promise<void>((resolve, reject) => {
                router.post(`/dashboard/aircrafts/save`, aircraft, {
                    onSuccess: () => resolve(),
                    onError: (errors) => reject(mapError(errors, t))
                })
            })
        }}
        onSellAircraft={(id : string ) => {
            return new Promise<void>((resolve, reject) => {
                router.post(`/dashboard/aircrafts/delete`, {'aircraftId': id}, {
                    onSuccess: () => resolve(),
                    onError: (errors) => reject(errors)
                })
            })
        }}
        onEditAircraft={(aircraft : AircraftInput) => {
            return new Promise<void>((resolve, reject) => {
                router.put( '/dashboard/aircrafts/edit', {
                    ...aircraft,
                    id: Number(aircraft.id)
                }, {
                    onSuccess: () =>  resolve(),
                    onError: (errors) => reject(mapError(errors, t))
                })
            })
        }}
    >

    </DashboardAircraftsAdministration>
}
