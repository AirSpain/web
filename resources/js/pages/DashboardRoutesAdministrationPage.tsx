import { router } from "@inertiajs/react";
import {
    DashboardRoutesAdministration,
    type AirlineRoute as LibraryAirlineRoute,
    type AirlineRouteInput,
    type RoutesAdministrationProps,
    useI18n,
} from "@cristian9751/sky-portal-component-library";

type Props = Pick<RoutesAdministrationProps, "routes" | "airlines">;

export function mapError(errors: Record<string, unknown>, t: any) {
    if (Object.keys(errors)[0] === "callsign") {
        return new Error(t.dashboard.admin.routeCallsignExists);
    }


    return new Error(Object.values(errors).join(" ") || "Error");
}

export default function DashboardRoutesAdministrationPage(props: Props) {
    const { t } = useI18n();
    console.table(props.airlines)
    const getRoutes = () =>
        new Promise((resolve, reject) => {
            router.reload({
                only: ["routes"],
                onSuccess: (page) => resolve((page.props.routes ?? []) as LibraryAirlineRoute[]),
                onError: (errors) => reject(mapError(errors as Record<string, unknown>, t)),
            });
        });

    return (
        <DashboardRoutesAdministration
            {...props}
            getRoutes={getRoutes}
            onCreateRoute={(route: AirlineRouteInput) => {
                return new Promise<void>((resolve, reject) => {
                    router.post("/dashboard/routes/create", route, {
                        onSuccess: () => resolve(),
                        onError: (errors) => reject(mapError(errors as Record<string, unknown>, t)),
                    });
                });
            }}
            onEditRoute={(id: string, route: AirlineRouteInput) => {
                return new Promise<void>((resolve, reject) => {
                    router.put("/dashboard/routes/update", {
                        ...route,
                        id,
                    }, {
                        onSuccess: () => resolve(),
                        onError: (errors) => reject(mapError(errors as Record<string, unknown>, t)),
                    });
                });
            }}
            onDeleteRoute={(id: string) => {
                return new Promise<void>((resolve, reject) => {
                    router.post("/dashboard/routes/delete", { id }, {
                        onSuccess: () => resolve(),
                        onError: (errors) => reject(mapError(errors as Record<string, unknown>, t)),
                    });
                });
            }}
        />
    );
}
