import {
   type Airline,
    DashboardUsersAdministration,
    UsersAdministrationProps
} from "@cristian9751/sky-portal-component-library";
import {router} from "@inertiajs/react";

export default function DashboardUserAdministrtionPage(props : UsersAdministrationProps) {
    console.log(JSON.stringify(props.users))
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
    const onAssignUserRole = async function(userId : string, roleId : string ) : Promise<void> {
        return new Promise<void>((resolve, reject) => {
            router.post('/dashboard/admin/roles/assign', {
                roleId,
                userId
            }, {
                onSuccess: () => resolve(),
                onError: (errors) => reject( new Error(Object.values(errors).join(" ") || "Error"))
            })
        })
    }

    return <DashboardUsersAdministration
        {...props}
        onUpdateUserPermissions={onUpdateUserPermissions}
        getUserPermissions={getUserPermissions}
        onAssignUserRole={onAssignUserRole}
    />
}
