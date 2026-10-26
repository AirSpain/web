import { createInertiaApp, Link } from '@inertiajs/react';
import type { ComponentType } from 'react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import {
    LangProvider,
    SiteLayout,
} from '@cristian9751/sky-portal-component-library';
import type { AppLinkProps } from '@cristian9751/sky-portal-component-library';
import { resolveComponent } from '@/lib/LibraryComponentLoader';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

const InertiaLink: ComponentType<AppLinkProps> = ({ to, ...props }) => {
    if(to == "/") {
        return <Link href={"/"} {...props}/>
    }
    return <Link href={to.split("/")[1]} {...props} />
};

void createInertiaApp({
    resolve: resolveComponent,

    title: (title) => (title ? `${title} - ${appName}` : appName),

    strictMode: true,

    withApp(app) {
        return (
            <LangProvider>
                <TooltipProvider delayDuration={0}>
                    <SiteLayout linkComponent={InertiaLink}>
                        {app}
                    </SiteLayout>
                    <Toaster />
                </TooltipProvider>
            </LangProvider>
        );
    },

    progress: {
        color: '#4B5563',
    },
});

initializeTheme();
