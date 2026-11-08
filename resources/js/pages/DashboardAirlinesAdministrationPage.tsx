import {
    type Airline as AirlineLibraryType,
    type AirlineInput,
    type AirlinesAdministrationProps,
    DashboardAirlinesAdministration,
    useI18n,
} from "@cristian9751/sky-portal-component-library";
import { router } from "@inertiajs/react";

type Props = Pick<AirlinesAdministrationProps, "airlines">;

export function mapError(errors: Record<string, unknown>, t: any) {
    const key = Object.keys(errors)[0];

    if (key === "callsign") {
        return new Error(t.dashboard.admin.callsignExists || "This callsign already exists");
    }

    if (key === "name") {
        console.log(t.dashboard.admin.airlineNameExists);
        return new Error(t.dashboard.admin.airlineNameExists || "This airline name already exists");
    }

    return new Error(Object.values(errors).join(" ") || "Error");
}

export default function DashboardAirlinesAdministrationPage(props: Props) {
    const { t } = useI18n();

    const getAirlines = () =>
        new Promise((resolve, reject) => {
            router.reload({
                only: ["airlines"],
                onSuccess: (page) => resolve((page.props.airlines ?? []) as AirlineLibraryType[]),
                onError: (errors) => reject(new Error(Object.values(errors).join(" ") || "Error")),
            });
        });

    return (
        <DashboardAirlinesAdministration
            {...props}
            getAirlines={getAirlines}
            onCreateAirline={(airline: AirlineInput) => {
                return new Promise<void>((resolve, reject) => {
                    router.post("/dashboard/airlines/create", airline, {
                        onSuccess: () => resolve(),
                        onError: (errors) => reject(mapError(errors as Record<string, unknown>, t)),
                    });
                });
            }}
            onEditAirline={(id: string, airline: AirlineInput) => {
                return new Promise<void>((resolve, reject) => {
                    router.put("/dashboard/airlines/update", {
                        ...airline,
                        id,
                    }, {
                        onSuccess: () => resolve(),
                        onError: (errors) => reject(mapError(errors as Record<string, unknown>, t)),
                    });
                });
            }}
            onDeleteAirline={(id: string) => {
                return new Promise<void>((resolve, reject) => {
                    router.post("/dashboard/airlines/delete", { id }, {
                        onSuccess: () => resolve(),
                        onError: (errors) => reject(mapError(errors as Record<string, unknown>, t)),
                    });
                });
            }}
        />
    );
}
