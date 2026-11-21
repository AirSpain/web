import {About} from "@cristian9751/sky-portal-component-library";
import {router} from "@inertiajs/react";

export  default function AboutPage() {
    return <About redirectToRegister={() => router.get("/register")}></About>
}
