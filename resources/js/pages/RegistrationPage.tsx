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
    icao: 'airport'
};




const mapErrors = (errors: Record<string, string>) =>
    Object.fromEntries(
        Object.entries(errors).map(([key, msg]) => [ERROR_FIELD_MAP[key] ?? key, msg]),
    );

export default function RegistrationPage({airports} : { airports : string[]}) {
    const { t } = useI18n();
    const handleRegistration = (data: FormData): Promise<void> => {
        return new Promise((resolve, reject) => {
            router.post(
                "/register",
                {
                    name: String(data.get("nombre") ?? ""),
                    surname: String(data.get("apellidos") ?? ""),
                    country_code: String(data.get("countryID") ?? "209"),
                    email: String(data.get("email_1") ?? ""),
                    password: String(data.get("pass_1") ?? ""),
                    password_confirmation: String(data.get("pass_2") ?? ""),
                    airport: String(data.get("airport") ?? ""),
                    id_vatsim: String(data.get("idvatsim") ?? ""),
                    id_ivao: String(data.get("idivao") ?? ""),
                    id_simbrief: String(data.get("idsimbrief") ?? ""),
                },
                {
                    onSuccess: () => resolve(),
                    onError: (errors) => {
                        const err = new Error("Validation failed") as Error & {
                            fieldErrors?: Record<string, string>;
                        };
                        err.fieldErrors = mapErrors(errors);

                        if(err.fieldErrors.email_1) err.fieldErrors.email_1 = t.auth.emailAlreadyExists;
                        if(err.fieldErrors.pass_1) err.fieldErrors.pass_1 = t.auth.invalidPassword
                        if(err.fieldErrors.airport) err.fieldErrors.airport = t.auth.invalidIcao
                        reject(err);
                    },
                    onFinish: () => {
                        router.on("error", (event) => {
                            event.preventDefault()
                            reject(new Error(t.auth.errors.connectionIssue))
                        })
                    }
                },
            );
        });
    };

    const redirectToLogin = () => router.get("/login");

    return (
        <Register
            handleRegistration={handleRegistration}
            redirectToLogin={redirectToLogin}
            airportOptions={airports}
        />
    );
}
