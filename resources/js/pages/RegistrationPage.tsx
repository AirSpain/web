import { router } from "@inertiajs/react";
import {Register, useI18n} from "@cristian9751/sky-portal-component-library";

// clave del backend -> name del campo en el formulario
const ERROR_FIELD_MAP: Record<string, string> = {
    name: "nombre",
    surname: "apellidos",
    countryID: "countryID",
    email: "email_1",
    password: "pass_1",
    password_confirmation: "pass_2",
    airport: "airport",
    idvatsim: "idvatsim",
    idivao: "idivao",
    idsimbrief: "idsimbrief",
};



function mapMessage(field : string, msg : string, t: any ) : string  {
    let newMsg = msg;
    if(field == "password " && msg == "The given password has appeared in a data leak. Please choose a different password.") {
        newMsg = t.auth.invalidPassword
    }

    return newMsg
}
const mapErrors = (errors: Record<string, string>, t : any) =>
    Object.fromEntries(
        Object.entries(errors).map(([key, msg]) => [ERROR_FIELD_MAP[key] ?? key, mapMessage(key, msg, t)]),
    );

export default function RegistrationPage() {
    const { t } = useI18n();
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
                        const err = new Error("Validation failed") as Error & {
                            fieldErrors?: Record<string, string>;
                        };
                        err.fieldErrors = mapErrors(errors, t);
                        reject(err);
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
