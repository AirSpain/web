// pages/Dashboard/DashboardProfilePage.tsx
import { router } from "@inertiajs/react";
import { DashboardProfile, useI18n,  } from "@cristian9751/sky-portal-component-library";
import { MapRegistrationFormFiels} from "@/pages/RegistrationPage";

const ERROR_BAG = "updateProfileInformation";



export default function DashboardProfilePage() {
    const { t } = useI18n();

    const put = (url: string, data: Record<string, any>): Promise<void> =>
        new Promise((resolve, reject) => {
            router.put(url, data, {
                errorBag: ERROR_BAG,
                preserveScroll: true,
                onSuccess: () => resolve(),
                onError: (errors) => {
                    const messages = Object.values(errors).filter(Boolean);
                    reject(new Error(messages.length ? messages.join(" ") : String(t.errors.connectionIssue)));
                },
            });
        });

    const handleSubmit = async (data: FormData): Promise<void> => {
        const values = MapRegistrationFormFiels(data);
        await put("/user/profile-information", values);
    };

    return <DashboardProfile handleUpdateProfile={handleSubmit} />;
}
