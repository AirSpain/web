import {
   type Airline,
    DashboardUsersAdministration,
    UsersAdministrationProps
} from "@cristian9751/sky-portal-component-library";
import {router} from "@inertiajs/react";
import {use} from "react";

export default function DashboardUserAdministrtionPage(props : UsersAdministrationProps) {


    const onUpdateUserPermissions = async (
        userId: string,
        permissions: string[]
    ) => new Promise<void>((resolve, reject) => {
        console.log(permissions)
        router.post('/dashboard/admin/users/permissions', {
            permissions: permissions,
            userId: userId
        }, {
            onSuccess: () => {
                return resolve()
            },
            onError: (errors) =>  reject( new Error(Object.values(errors).join(" ") || "Error"))
        })
    })

    const getUserPermissions = async (userId: string): Promise<string[]> => {
        const params = new URLSearchParams({ userId });
        const response = await fetch(`/dashboard/admin/users/permissions?${params}`, {
            headers: {
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
            credentials: "same-origin",
        });

        if (!response.ok) {
            throw new Error(`Error ${response.status} loading permissions`);
        }


        return response.json();
    };

    return <DashboardUsersAdministration
        {...props}
        airlines={props.airlines.map((a : Airline) => ({ ...a, id: String(a.id) }))}
        onUpdateUserPermissions={onUpdateUserPermissions}
        getUserPermissions={getUserPermissions}
    />
}
