// pages/Dashboard/ProfilePage.tsx
import { router } from "@inertiajs/react";
import { DashboardUserEdit, useI18n, type DashboardUserEditValues } from "@cristian9751/sky-portal-component-library";

const ERROR_BAG = "updateProfileInformation";


type ProfileFormValues = DashboardUserEditValues & {
    currentPassword?: string;
    password?: string;
    passwordConfirmation?: string;
};

export default function ProfilePage() {
    const { t } = useI18n();

    const putRequest = (url: string, data: Record<string, any>): Promise<void> =>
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

    const handleSubmit = async (values: ProfileFormValues): Promise<void> => {
        await putRequest("/user/profile-information", {
            name: values.name,
            surname: values.surname,
            email: values.email,
            country_code: values.countryID,
        });

        if (values.password) {
            await putRequest("/user/password", {
                current_password: values.currentPassword,
                password: values.password,
                password_confirmation: values.passwordConfirmation,
            });
        }
    };

    return <DashboardUserEdit onSubmit={handleSubmit} />;
}
