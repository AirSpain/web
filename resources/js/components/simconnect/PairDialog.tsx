import {
    Button,
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@cristian9751/sky-portal-component-library';
import { Loader2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { useSimConnectText } from './i18n';
import { api, type SimDevice } from './simconnect';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    /** A new PC appeared: it is already paired. */
    onPaired: (device: SimDevice) => void;
};

/**
 * Shows a one-time code to type in AirSpainSimConnect, counts down its 5 minutes, and notices the
 * moment the PC pairs (the pilot never types a password in the listener).
 */
export default function PairDialog({ open, onOpenChange, onPaired }: Props) {
    const T = useSimConnectText();
    const [code, setCode] = useState<string | null>(null);
    const [expiresAt, setExpiresAt] = useState(0);
    const [now, setNow] = useState(Date.now());
    const [paired, setPaired] = useState<SimDevice | null>(null);
    const [error, setError] = useState(false);
    const known = useRef<Set<number> | null>(null);

    const newCode = async () => {
        setError(false);
        setCode(null);
        const r = await api<{ code: string; expires_in_s: number }>('POST', '/dashboard/simconnect/pairing-code').catch(() => null);
        if (!r || r.status !== 201) {
            setError(true);

            return;
        }
        setCode(r.data.code);
        setExpiresAt(Date.now() + r.data.expires_in_s * 1000);
        setNow(Date.now());
    };

    useEffect(() => {
        if (!open) {
            return;
        }
        setPaired(null);
        known.current = null;
        void api<{ devices: SimDevice[] }>('GET', '/dashboard/simconnect/devices').then((r) => {
            known.current = new Set((r.data.devices ?? []).map((d) => d.id));
        });
        void newCode();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);

    // Countdown, and look for the new PC every 2 seconds.
    useEffect(() => {
        if (!open || paired) {
            return;
        }
        const tick = setInterval(() => setNow(Date.now()), 1000);
        const poll = setInterval(async () => {
            if (known.current === null) {
                return;
            }
            const r = await api<{ devices: SimDevice[] }>('GET', '/dashboard/simconnect/devices').catch(() => null);
            const fresh = (r?.data.devices ?? []).find((d) => !known.current!.has(d.id));
            if (fresh) {
                setPaired(fresh);
                setTimeout(() => {
                    onOpenChange(false);
                    onPaired(fresh);
                }, 1500);
            }
        }, 2000);

        return () => {
            clearInterval(tick);
            clearInterval(poll);
        };
    }, [open, paired, onOpenChange, onPaired]);

    const left = Math.max(0, Math.round((expiresAt - now) / 1000));
    const expired = code !== null && left === 0;
    const mmss = `${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{T('pair_title')}</DialogTitle>
                    <DialogDescription>{T('pair_intro')}</DialogDescription>
                </DialogHeader>

                <div className="flex min-h-32 flex-col items-center justify-center gap-3 py-4">
                    {paired ? (
                        <p className="text-lg font-semibold text-primary" role="status">
                            {T('pair_done', { name: paired.name })}
                        </p>
                    ) : error ? (
                        <p className="text-sm text-destructive" role="alert">
                            {T('error_generic')}
                        </p>
                    ) : code === null ? (
                        <Loader2 className="size-6 animate-spin text-muted-foreground" aria-label={T('loading')} />
                    ) : (
                        <>
                            <p
                                className={`select-all font-mono text-4xl font-bold tracking-widest ${expired ? 'text-muted-foreground line-through' : ''}`}
                                data-testid="simconnect-pairing-code"
                            >
                                {code}
                            </p>
                            {expired ? (
                                <p className="text-sm text-destructive">{T('pair_expired')}</p>
                            ) : (
                                <>
                                    <p className="text-sm text-muted-foreground">{T('pair_expires', { time: mmss })}</p>
                                    <p className="flex items-center gap-2 text-sm text-muted-foreground">
                                        <Loader2 className="size-3 animate-spin" /> {T('pair_waiting')}
                                    </p>
                                </>
                            )}
                        </>
                    )}
                </div>

                <DialogFooter>
                    {(expired || error) && !paired && (
                        <Button variant="outline" onClick={() => void newCode()}>
                            {T('pair_new_code')}
                        </Button>
                    )}
                    <Button variant="secondary" onClick={() => onOpenChange(false)}>
                        {T('close')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
