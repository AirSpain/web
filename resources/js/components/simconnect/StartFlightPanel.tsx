import { useCallback, useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import DevicesDialog from './DevicesDialog';
import PairDialog from './PairDialog';
import { api, isOpen, SimConnectProps, SimDevice, SimTracking, text } from './simconnect';

type StartError = { error?: string; tracking?: SimTracking; devices?: SimDevice[] };

/**
 * "Start flight" (AirSpainSimConnect). The page talks to the server, never to the pilot's PC: the server
 * wakes the listener, and this shows "waiting", then "connected, tracking" with the phase. Without a
 * paired PC it opens the pairing popup instead.
 */
export default function StartFlightPanel({ simconnect, dispatched }: { simconnect: SimConnectProps; dispatched: boolean }) {
    const T = (key: string, params?: Record<string, string>) => text(simconnect.texts, key, params);
    const [tracking, setTracking] = useState<SimTracking | null>(simconnect.tracking);
    const [busy, setBusy] = useState(false);
    const [message, setMessage] = useState<string | null>(null);
    const [choices, setChoices] = useState<SimDevice[] | null>(null);
    const [pairOpen, setPairOpen] = useState(false);
    const [devicesOpen, setDevicesOpen] = useState(false);

    // While the flight is open, follow its status every 2 seconds.
    useEffect(() => {
        if (!tracking || !isOpen(tracking.status)) {
            return;
        }
        const id = setInterval(async () => {
            const r = await api<{ tracking: SimTracking }>('GET', `/dashboard/simconnect/trackings/${tracking.id}`);
            if (r.status === 200 && r.data.tracking) {
                setTracking(r.data.tracking);
            }
        }, 2000);

        return () => clearInterval(id);
    }, [tracking?.id, tracking?.status]);

    const start = useCallback(
        async (deviceId?: number) => {
            setBusy(true);
            setMessage(null);
            setChoices(null);
            try {
                const r = await api<StartError & { tracking?: SimTracking }>('POST', '/dashboard/simconnect/start-flight', deviceId ? { device_id: deviceId } : {});
                if (r.status === 201 && r.data.tracking) {
                    setTracking(r.data.tracking);

                    return;
                }
                switch (r.data.error) {
                    case 'no_device':
                        setPairOpen(true);
                        break;
                    case 'already_open':
                        setTracking(r.data.tracking ?? null);
                        break;
                    case 'choose_device':
                        setChoices(r.data.devices ?? []);
                        break;
                    case 'listener_offline':
                        setMessage(T('error_listener_offline'));
                        break;
                    case 'sim_not_running':
                        setMessage(T('error_sim_not_running'));
                        break;
                    case 'not_dispatched':
                        setMessage(T('error_not_dispatched'));
                        break;
                    default:
                        setMessage(T('error_generic'));
                }
            } catch {
                setMessage(T('error_generic'));
            } finally {
                setBusy(false);
            }
        },
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [simconnect.texts],
    );

    const act = async (what: 'cancel' | 'finish') => {
        if (!tracking || !window.confirm(T(what === 'cancel' ? 'confirm_cancel' : 'confirm_finish'))) {
            return;
        }
        const r = await api<{ tracking: SimTracking }>('POST', `/dashboard/simconnect/trackings/${tracking.id}/${what}`);
        if (r.data.tracking) {
            setTracking(r.data.tracking);
        }
    };

    if (!dispatched && !tracking) {
        return null; // the button appears once the booking is dispatched
    }

    const open = tracking !== null && isOpen(tracking.status);
    const phase = tracking?.phase ? T(`phase_${tracking.phase}`) : null;
    let status: string | null = null;
    if (tracking) {
        switch (tracking.status) {
            case 'requested':
                status = T('waiting_listener');
                break;
            case 'active':
            case 'finish_requested':
                status = phase ? `${T('tracking')} · ${T('phase')}: ${phase}` : T('tracking');
                break;
            case 'completed':
                status = T('completed');
                break;
            case 'cancelled':
                status = T('cancelled');
                break;
            case 'abandoned':
                status = T('abandoned');
                break;
            case 'failed':
                status = T(tracking.fail_reason === 'sim_not_running' ? 'failed_sim_not_running' : tracking.fail_reason === 'listener_offline' ? 'failed_listener_offline' : 'failed_generic');
                break;
        }
    }

    return (
        <div className="flex flex-col items-end gap-2" data-testid="simconnect-start-flight">
            {status && (
                <p className="text-muted-foreground flex items-center gap-2 text-sm" role="status">
                    {tracking?.status === 'requested' && <Spinner className="size-3" />}
                    {status}
                </p>
            )}
            {message && (
                <p className="text-sm text-red-600" role="alert">
                    {message}
                </p>
            )}
            {choices && (
                <div className="flex flex-col items-end gap-1">
                    <p className="text-sm">{T('choose_device')}</p>
                    <div className="flex flex-wrap justify-end gap-2">
                        {choices.map((d) => (
                            <Button key={d.id} variant="outline" size="sm" onClick={() => void start(d.id)}>
                                {d.name}
                            </Button>
                        ))}
                    </div>
                </div>
            )}
            <div className="flex items-center gap-2">
                <Button variant="link" size="sm" onClick={() => setDevicesOpen(true)}>
                    {T('manage_devices')}
                </Button>
                {open ? (
                    <>
                        {tracking.status === 'active' && (
                            <Button variant="outline" onClick={() => void act('finish')}>
                                {T('finish_flight')}
                            </Button>
                        )}
                        <Button variant="destructive" onClick={() => void act('cancel')}>
                            {T('cancel_flight')}
                        </Button>
                    </>
                ) : (
                    <Button onClick={() => void start()} disabled={busy || !dispatched}>
                        {busy && <Spinner className="size-4" />}
                        {busy ? T('starting') : T('start_flight')}
                    </Button>
                )}
            </div>

            <PairDialog open={pairOpen} onOpenChange={setPairOpen} texts={simconnect.texts} onPaired={() => void start()} />
            <DevicesDialog
                open={devicesOpen}
                onOpenChange={setDevicesOpen}
                texts={simconnect.texts}
                onPairAnother={() => {
                    setDevicesOpen(false);
                    setPairOpen(true);
                }}
            />
        </div>
    );
}
