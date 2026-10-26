
import { router } from "@inertiajs/react";
import {Login, useI18n} from "@cristian9751/sky-portal-component-library"

export default function LoginPage() {

    const { t } = useI18n()
    const handleLogin = (data: FormData): Promise<void> => {
        return new Promise((resolve, reject) => {
            router.post(
                "/login",
                {
                    username: String(data.get("usuario") ?? ""),
                    password: String(data.get("pass") ?? ""),
                },
                {
                    onSuccess: () => resolve(),

                    onError: (errors) => {
                        const message =
                            errors.username ??
                            errors.password ??
                            t.auth.invalidCredentials;

                        reject(new Error(String(message)));
                    },
                }
            );
        });
    };

    const redirectToRegister = () => router.get("/register")

    return (
        <Login
            handleLogin={handleLogin}
            redirectToRegister={redirectToRegister}
        />
    );
}
