import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    Badge,
    Button,
    buttonVariants,
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    useI18n,
} from '@cristian9751/sky-portal-component-library';
import { Loader2 } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import { useSimConnectText } from './i18n';
import PairDialog from './PairDialog';
import { api, type SimDevice } from './simconnect';

/**
 * "PCs emparejados" in /dashboard/profile: the pilot's AirSpain ACARS PCs, whether each one is
 * connected and has the simulator open, Unpair (the listener then asks for a code again), and a
 * button that shows a pairing code.
 */
export default function PairedPcsCard() {
    const T = useSimConnectText();
    const { lang } = useI18n();
    const [devices, setDevices] = useState<SimDevice[] | null>(null);
    const [failed, setFailed] = useState(false);
    const [pairOpen, setPairOpen] = useState(false);
    const [unpairing, setUnpairing] = useState<SimDevice | null>(null);
    const [busy, setBusy] = useState(false);

    const load = useCallback(async () => {
        const r = await api<{ devices: SimDevice[] }>('GET', '/dashboard/simconnect/devices').catch(() => null);
        if (!r || r.status !== 200) {
            setFailed(true);

            return;
        }
        setFailed(false);
        setDevices(r.data.devices ?? []);
    }, []);

    // Load now, then every 15 s so "conectado" and "simulador abierto" stay current.
    useEffect(() => {
        void load();
        const id = setInterval(() => void load(), 15000);

        return () => clearInterval(id);
    }, [load]);

    const unpair = async (d: SimDevice) => {
        setBusy(true);
        await api('DELETE', `/dashboard/simconnect/devices/${d.id}`).catch(() => null);
        setBusy(false);
        setUnpairing(null);
        await load();
    };

    const lastSeen = (iso: string | null) => (iso ? new Date(iso).toLocaleString(lang) : null);

    return (
        <Card className="mt-8" data-testid="simconnect-paired-pcs">
            <CardHeader className="flex flex-col gap-4 space-y-0 md:flex-row md:items-start md:justify-between">
                <div className="space-y-1.5">
                    {/* Same heading as "Cambiar contraseña" in the library's DashboardProfile. */}
                    <h2 className="font-display text-xs font-bold uppercase tracking-[0.25em] text-primary">{T('devices_title')}</h2>
                    <CardDescription>{T('devices_intro')}</CardDescription>
                </div>
                <Button onClick={() => setPairOpen(true)}>{devices && devices.length > 0 ? T('pair_another') : T('pair_pc')}</Button>
            </CardHeader>
            <CardContent>
                {devices === null && !failed ? (
                    <Loader2 className="size-5 animate-spin text-muted-foreground" aria-label={T('loading')} />
                ) : failed ? (
                    <div className="flex items-center gap-3">
                        <p className="text-sm text-destructive">{T('devices_load_failed')}</p>
                        <Button variant="outline" size="sm" onClick={() => void load()}>
                            {T('retry')}
                        </Button>
                    </div>
                ) : devices!.length === 0 ? (
                    <p className="text-sm text-muted-foreground">{T('devices_none')}</p>
                ) : (
                    <ul className="mb-0 list-none divide-y divide-border pl-0">
                        {devices!.map((d) => (
                            <li key={d.id} className="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                                <div className="flex flex-col gap-1">
                                    <span className="font-medium">{d.name}</span>
                                    <span className="flex flex-wrap items-center gap-2">
                                        <Badge variant={d.online ? 'default' : 'secondary'}>
                                            {d.online ? T('device_online') : T('device_offline')}
                                        </Badge>
                                        {d.sim_connected && <Badge variant="outline">{T('device_sim_open')}</Badge>}
                                        {d.sim_problem && <Badge variant="destructive">{T(`device_${d.sim_problem}`)}</Badge>}
                                        {!d.online && lastSeen(d.last_seen_at) && (
                                            <span className="text-xs text-muted-foreground">
                                                {T('device_last_seen', { time: lastSeen(d.last_seen_at)! })}
                                            </span>
                                        )}
                                    </span>
                                </div>
                                <Button variant="outline" size="sm" onClick={() => setUnpairing(d)}>
                                    {T('unpair')}
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>

            <PairDialog open={pairOpen} onOpenChange={setPairOpen} onPaired={() => void load()} />

            <AlertDialog open={unpairing !== null} onOpenChange={(o) => !o && !busy && setUnpairing(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>{T('unpair')}</AlertDialogTitle>
                        <AlertDialogDescription>{T('confirm_unpair', { name: unpairing?.name ?? '' })}</AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel disabled={busy}>{T('cancel')}</AlertDialogCancel>
                        <AlertDialogAction
                            className={buttonVariants({ variant: 'destructive' })}
                            disabled={busy}
                            onClick={(e) => {
                                e.preventDefault(); // close only once it is done
                                if (unpairing) void unpair(unpairing);
                            }}
                        >
                            {busy ? T('unpairing') : T('unpair')}
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </Card>
    );
}
