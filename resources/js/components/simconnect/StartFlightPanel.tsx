import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
    Button,
    buttonVariants,
    Card,
    CardContent,
    useI18n,
} from '@cristian9751/sky-portal-component-library';
import { Loader2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useSimConnectText } from './i18n';
import PairDialog from './PairDialog';
import { api, isOpen, type SimConnectProps, type SimDevice, type SimTracking } from './simconnect';

type StartAnswer = { error?: string; tracking?: SimTracking; devices?: SimDevice[]; sim_problem?: 'simconnect_missing' | 'cannot_connect' | null };

type Props = {
    simconnect: SimConnectProps;
    /** Deletes the booking, as FlightDispatch's own "Eliminar reserva" does. */
    onDeleteBid: () => Promise<void>;
};

/**
 * The bottom row of the flight page once the flight is dispatched: "Eliminar reserva" on the left
 * (same behaviour and texts as the library's FlightDispatch) and "Iniciar vuelo" on the right.
 * The page talks to the server, never to the pilot's PC: the server wakes AirSpain ACARS, and
 * this shows "waiting", then "connected, tracking" with the phase. Without a paired PC it opens
 * the pairing popup instead.
 */
export default function StartFlightPanel({ simconnect, onDeleteBid }: Props) {
    const T = useSimConnectText();
    const { t } = useI18n();
    // The library's own "Eliminar reserva" texts; its en/fr/de files lack them, so ours fill the gap.
    const library = (t.dashboard as unknown as { flightDispatch?: Record<string, string | undefined> }).flightDispatch ?? {};
    const labels = {
        deleteBid: library.deleteBid || T('delete_bid'),
        deleteBidConfirm: library.deleteBidConfirm || T('delete_bid_confirm'),
        deleteBidConfirmAction: library.deleteBidConfirmAction || T('delete_bid_confirm_action'),
        deleteBidCancel: library.deleteBidCancel || T('delete_bid_cancel'),
        deletingBid: library.deletingBid || T('deleting_bid'),
        deleteBidFailed: library.deleteBidFailed || T('delete_bid_failed'),
    };
    const [tracking, setTracking] = useState<SimTracking | null>(simconnect.tracking);
    const [busy, setBusy] = useState(false);
    const [message, setMessage] = useState<string | null>(null);
    const [choices, setChoices] = useState<SimDevice[] | null>(null);
    const [pairOpen, setPairOpen] = useState(false);
    const [confirm, setConfirm] = useState<'cancel' | 'finish' | null>(null);
    const [confirmingDelete, setConfirmingDelete] = useState(false);
    const [deleting, setDeleting] = useState(false);
    const [deleteError, setDeleteError] = useState<string | null>(null);

    // While the flight is open, follow its status every 2 seconds.
    useEffect(() => {
        if (!tracking || !isOpen(tracking.status)) {
            return;
        }
        const id = setInterval(async () => {
            const r = await api<{ tracking: SimTracking }>('GET', `/dashboard/simconnect/trackings/${tracking.id}`).catch(() => null);
            if (r?.status === 200 && r.data.tracking) {
                setTracking(r.data.tracking);
            }
        }, 2000);

        return () => clearInterval(id);
    }, [tracking?.id, tracking?.status]);

    const start = async (deviceId?: number) => {
        setBusy(true);
        setMessage(null);
        setChoices(null);
        try {
            const r = await api<StartAnswer>('POST', '/dashboard/simconnect/start-flight', deviceId ? { device_id: deviceId } : {});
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
                case 'sim_not_running':
                    setMessage(T(r.data.sim_problem ? `error_${r.data.sim_problem}` : 'error_sim_not_running'));
                    break;
                case 'listener_offline':
                case 'not_dispatched':
                    setMessage(T(`error_${r.data.error}`));
                    break;
                default:
                    setMessage(T('error_generic'));
            }
        } catch {
            setMessage(T('error_generic'));
        } finally {
            setBusy(false);
        }
    };

    const act = async (what: 'cancel' | 'finish') => {
        if (!tracking) {
            return;
        }
        const r = await api<{ tracking: SimTracking }>('POST', `/dashboard/simconnect/trackings/${tracking.id}/${what}`).catch(() => null);
        if (r?.data.tracking) {
            setTracking(r.data.tracking);
        }
    };

    const deleteBid = async () => {
        if (deleting) {
            return;
        }
        setDeleteError(null);
        setDeleting(true);
        try {
            await onDeleteBid();
        } catch {
            setDeleteError(labels.deleteBidFailed);
        } finally {
            setDeleting(false);
            setConfirmingDelete(false);
        }
    };

    const open = tracking !== null && isOpen(tracking.status);
    let status: string | null = null;
    if (tracking) {
        const phase = tracking.phase ? T(`phase_${tracking.phase}`) : null;
        switch (tracking.status) {
            case 'requested':
                status = T('waiting_listener');
                break;
            case 'active':
            case 'finish_requested':
                status = phase ? `${T('tracking')} · ${T('phase')}: ${phase}` : T('tracking');
                break;
            case 'failed':
                status = T(tracking.fail_reason === 'sim_not_running' || tracking.fail_reason === 'listener_offline' ? `failed_${tracking.fail_reason}` : 'failed_generic');
                break;
            default:
                status = T(tracking.status); // completed, cancelled, abandoned
        }
    }

    return (
        <Card data-testid="simconnect-flight-actions">
            <CardContent className="flex flex-col gap-3 pt-6 md:flex-row md:items-center md:justify-between">
                {/* Left: "Eliminar reserva", as in FlightDispatch. */}
                <div className="flex flex-col gap-2">
                    {confirmingDelete ? (
                        <>
                            <p className="text-sm">{labels.deleteBidConfirm}</p>
                            <div className="flex gap-2">
                                <Button variant="destructive" onClick={() => void deleteBid()} disabled={deleting}>
                                    {deleting ? labels.deletingBid : labels.deleteBidConfirmAction}
                                </Button>
                                <Button variant="outline" onClick={() => setConfirmingDelete(false)} disabled={deleting}>
                                    {labels.deleteBidCancel}
                                </Button>
                            </div>
                        </>
                    ) : (
                        <div>
                            <Button variant="destructive" onClick={() => setConfirmingDelete(true)} disabled={busy}>
                                {labels.deleteBid}
                            </Button>
                        </div>
                    )}
                    {deleteError && <p className="text-sm text-destructive">{deleteError}</p>}
                </div>

                {/* Right: "Iniciar vuelo" and what AirSpain ACARS is doing. */}
                <div className="flex flex-col items-start gap-2 md:items-end">
                    {status && (
                        <p className="flex items-center gap-2 text-sm text-muted-foreground" role="status">
                            {tracking?.status === 'requested' && <Loader2 className="size-3 animate-spin" />}
                            {status}
                        </p>
                    )}
                    {message && (
                        <p className="text-sm text-destructive" role="alert">
                            {message}
                        </p>
                    )}
                    {choices && (
                        <div className="flex flex-col gap-1 md:items-end">
                            <p className="text-sm">{T('choose_device')}</p>
                            <div className="flex flex-wrap gap-2 md:justify-end">
                                {choices.map((d) => (
                                    <Button key={d.id} variant="outline" size="sm" onClick={() => void start(d.id)}>
                                        {d.name}
                                    </Button>
                                ))}
                            </div>
                        </div>
                    )}
                    <div className="flex flex-wrap gap-2">
                        {open ? (
                            <>
                                {tracking.status === 'active' && (
                                    <Button variant="outline" onClick={() => setConfirm('finish')}>
                                        {T('finish_flight')}
                                    </Button>
                                )}
                                <Button variant="outline" onClick={() => setConfirm('cancel')}>
                                    {T('cancel_flight')}
                                </Button>
                            </>
                        ) : (
                            <Button onClick={() => void start()} disabled={busy || deleting || confirmingDelete}>
                                {busy && <Loader2 className="size-4 animate-spin" />}
                                {busy ? T('starting') : T('start_flight')}
                            </Button>
                        )}
                    </div>
                </div>
            </CardContent>

            <PairDialog open={pairOpen} onOpenChange={setPairOpen} onPaired={() => void start()} />

            <AlertDialog open={confirm !== null} onOpenChange={(o) => !o && setConfirm(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>{T(confirm === 'finish' ? 'finish_flight' : 'cancel_flight')}</AlertDialogTitle>
                        <AlertDialogDescription>{T(confirm === 'finish' ? 'confirm_finish' : 'confirm_cancel')}</AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>{T('back')}</AlertDialogCancel>
                        <AlertDialogAction
                            className={confirm === 'cancel' ? buttonVariants({ variant: 'destructive' }) : undefined}
                            onClick={() => confirm && void act(confirm)}
                        >
                            {T(confirm === 'finish' ? 'finish_flight' : 'cancel_flight')}
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </Card>
    );
}
