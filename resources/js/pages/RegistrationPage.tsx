
import { router } from "@inertiajs/react";
import { Register } from "@cristian9751/sky-portal-component-library";

export default function RegistrationPage() {
    const handleRegistration = (data: FormData): Promise<void> => {
        return new Promise((resolve, reject) => {
            router.post(
                "/register",
                {
                    name: String(data.get("nombre") ?? ""),
                    surname: String(data.get("apellidos") ?? ""),
                    countryID: String(data.get("countryID") ?? "209"),
                    email: String(data.get("email_1") ?? ""),
                    password: String(data.get("pass_1") ?? ""),
                    password_confirmation: String(data.get("pass_2") ?? ""),
                    airport: String(data.get("airport") ?? ""),
                    idvatsim: String(data.get("idvatsim") ?? ""),
                    idivao: String(data.get("idivao") ?? ""),
                    idsimbrief: String(data.get("idsimbrief") ?? ""),
                },
                {
                    onSuccess: () => resolve(),
                    onError: (errors) => {
                        const message =
                            Object.entries(errors).map(([key, value]) => {
                                let newKey = ""
                                switch(key) {
                                    case "password":
                                        newKey = `pass_1`
                                        break;
                                    case "name":
                                        newKey = `nombre`
                                        break;
                                    case "surname":
                                        newKey = `apellidos`
                                        break;
                                    default:
                                        newKey = key
                                }
                                return [ newKey, value]
                            }).find(
                                (error) => typeof error === "string",
                            ) ?? "registrationError";
                        const error = new Error(String(message));
                        console.log(`Error object`, error);
                        reject(error);
                    },
                },
            );
        });
    };

    const redirectToLogin = () => router.get("/login");

    return (
        <Register
            handleRegistration={handleRegistration}
            redirectToLogin={redirectToLogin}
        />
    );
}
