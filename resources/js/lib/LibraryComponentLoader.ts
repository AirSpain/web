import type { ComponentType } from "react"
import { isValidElementType } from "react-is";
import * as SkyPortal from "@cristian9751/sky-portal-component-library"

type ComponentRegistry = Record<string, ComponentType<any>>

 function getLibraryComponents() : ComponentRegistry {
    return Object.fromEntries(
        Object.entries(SkyPortal).filter(([, value]) =>
            isValidElementType(value),
        ),

    ) as ComponentRegistry
}
const libraryComponents = getLibraryComponents();
const localPages = import.meta.glob("../pages/**/*.tsx");
export async function resolveComponent(name : string) : Promise<ComponentType> {
    const component = libraryComponents[name];

    if (component) {
        return component;
    }

    const pageLoader = localPages[`../pages/${name}.tsx`];

    if (!pageLoader) {
        throw new Error(
            `No se encuentra el componente "${name}" en la libreria ni en resources/js/pages.`,
        );
    }

    const page = await pageLoader() as {
        default: ComponentType<any>;
    };

    return page.default;
}
