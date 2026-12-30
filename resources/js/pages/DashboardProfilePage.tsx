// pages/Dashboard/DashboardProfilePage.tsx
import { router } from "@inertiajs/react";
import { DashboardProfile, useI18n,  } from "@cristian9751/sky-portal-component-library";
import { MapRegistrationFormFiels} from "@/pages/RegistrationPage";
import PairedPcsCard from "@/components/simconnect/PairedPcsCard";

const PROFILE_ERROR_BAG = "updateProfileInformation";


export default function DashboardProfilePage() {
    const { t } = useI18n();

    const put = (url: string, data: Record<string, any>): Promise<void> =>
        new Promise((resolve, reject) => {
            router.put(url, data, {
                errorBag: PROFILE_ERROR_BAG,
                preserveScroll: true,
                onSuccess: () => resolve(),
                onError: (errors) => {
                    const messages = Object.values(errors).filter(Boolean);
                    reject(new Error(messages.length ? messages.join(" ") : String(t.errors.connectionIssue)));
                },
            });
        });

    const handleUpdateSubmit = async (data: FormData): Promise<void> => {
        const values = MapRegistrationFormFiels(data);
        await put("/user/profile-information", values);
    };

    const handlePasswordChangeSubmit = async (data : FormData) : Promise<void> => {
        const values = {
            current_password: String(data.get("oldPassword")) ?? "",
            password: String(data.get("newPassword")) ?? ""

        }
        await put("/user/password", {
            ...values,
            error_bag: PROFILE_ERROR_BAG,
            password_confirmation: values.password
        })
    }

    return (
        <>
            <DashboardProfile handleUpdateProfile={handleUpdateSubmit} handleChangePassword={handlePasswordChangeSubmit} />
            {/* AirSpainSimConnect: the PCs paired with this account. */}
            <PairedPcsCard />
        </>
    );
}
