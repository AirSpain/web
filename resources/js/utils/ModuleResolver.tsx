const moduleFiles = import.meta.glob('/Modules/**/resources/js/**/*.{jsx,tsx}');

export async function resolveModuleComponent(name : string ) {
    if (!name.includes('::')) {
        throw new Error(`Formato inválido: "${name}". Se esperaba "NombreModulo::Ruta/Componente".`);
    }

    const [moduleName, componentPath] = name.split('::');
    const basePath = `/Modules/${moduleName}/resources/js/${componentPath}`;

    const loader = moduleFiles[`${basePath}.tsx`] || moduleFiles[`${basePath}.jsx`];

    if (!loader) {
        console.warn(`Componente no encontrado o módulo deshabilitado: ${basePath}`);
        return null;
    }

    const module : any  = await loader();
    return module.default;
}
