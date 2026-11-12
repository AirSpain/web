import {
    DashboardRolesAdministration,
    type RolesAdministrationProps,
} from "@cristian9751/sky-portal-component-library";
import { router } from "@inertiajs/react";

type RoleInput = Parameters<NonNullable<RolesAdministrationProps["onCreateRole"]>>[0];

const visit = (method: "post" | "put" | "delete", url: string, data: any = {}) =>
    new Promise<void>((resolve, reject) => {
        router.visit(url, {
            method,
            data,
            preserveScroll: true,
            onSuccess: () => resolve(),
            onError: (errors) => reject(new Error(Object.values(errors).join(" ") || "Error")),
        });
    });

export default function DashboardRolesAdministrationPage(props: RolesAdministrationProps) {

    return (
        <DashboardRolesAdministration
            {...props}
            onCreateRole={(role: RoleInput) => {
                console.log(JSON.stringify(role))
                return visit("post", "/dashboard/admin/roles", role)
            }}
            onEditRole={(id: string, role: RoleInput) => visit("put", `/dashboard/admin/roles/${id}`, role)}
            onDeleteRole={(id: string) => visit("delete", `/dashboard/admin/roles/${id}`)}
        />
    );
}
