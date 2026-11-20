import {createInertiaApp, Link, usePage, router} from '@inertiajs/react';
import {ComponentType, ReactNode, useEffect} from 'react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import { route } from "ziggy-js"
import {
    LangProvider,
    SiteLayout,
    DashboardLayout,
    ApplicationContext, useApplicationContext, AirportsProvider
} from '@cristian9751/sky-portal-component-library';
import type { AppLinkProps, UserProps } from '@cristian9751/sky-portal-component-library';
import { resolveComponent } from '@/lib/LibraryComponentLoader';
import {resolveModuleComponent} from "@/utils/ModuleResolver";

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

const InertiaLink: ComponentType<AppLinkProps> = ({ to, ...props }) => {
    if(to == "/") {
        return <Link href={route("home")} {...props}/>
    }


    let routeName : string  = to.replace(/^\/+|\/+$/g, "").replaceAll("/", ".")
    return <Link href={route(routeName)} {...props} />

};

function MainPage({children} : {children: ReactNode}) {
    const {auth, airports, permissions } = usePage().props;
    const {setUser, clearUser } = useApplicationContext();
    useEffect(() => {
        if(auth && auth.user ) {
            let sinceDate = new Date(auth.user.created_at)
            const userData : UserProps = {
                permissions: permissions,
                name: auth.user.name,
                email: auth.user.email,
                surname: auth.user.surname,
                profileLink: {
                    onClick: () => router.get(`dashboard/profile`)
                },
                memberSince:  sinceDate.toLocaleString()

            }

            setUser(userData);
        } else {
            clearUser();
        }
    }, [auth?.user, setUser, clearUser])


    return (
        <AirportsProvider airports={airports}>
            {children}
        </AirportsProvider>
    )
}

const PanelLayout = ({ children }: { children: ReactNode }) => {
    const { hasUserBid } = usePage().props;
  return (
      <MainPage>
          <DashboardLayout hasUserBid={hasUserBid ?? false } linkComponent={InertiaLink} >{children}</DashboardLayout>
      </MainPage>
  );
}

const MainLayout = ({ children }: { children: ReactNode }) => (
    <MainPage>
        <SiteLayout linkComponent={InertiaLink}>{children}</SiteLayout>
    </MainPage>
);

void createInertiaApp({
    resolve: (name : string ) => {
        if(name.includes('::')) {
            return resolveModuleComponent(name)
        }
        return resolveComponent(name)
    },

    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name : string ) => name.startsWith("Dashboard") ?
          PanelLayout
        : MainLayout,
    strictMode: true,

    withApp(app) {
        return (
            <ApplicationContext onLogout={() => {
                router.post("/logout")
            }}>
                <LangProvider>
                    <TooltipProvider delayDuration={0}>
                        {app}
                        <Toaster />
                    </TooltipProvider>
                </LangProvider>
            </ApplicationContext>
        );
    },

    progress: {
        color: '#4B5563',
    },
});

initializeTheme();
