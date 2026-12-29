import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { api, SimDevice, text } from './simconnect';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    texts: Record<string, string>;
    /** A new PC appeared with this name. */
    onPaired: (device: SimDevice) => void;
};

/**
 * Shows a one-time code to type in AirSpainSimConnect, counts down its 5 minutes, and notices the
 * moment the PC pairs (the pilot never types a password in the listener).
 */
export default function PairDialog({ open, onOpenChange, texts, onPaired }: Props) {
    const T = (key: string, params?: Record<string, string>) => text(texts, key, params);
    const [code, setCode] = useState<string | null>(null);
    const [expiresAt, setExpiresAt] = useState<number>(0);
    const [now, setNow] = useState<number>(Date.now());
    const [paired, setPaired] = useState<SimDevice | null>(null);
    const [error, setError] = useState<string | null>(null);
    const known = useRef<Set<number> | null>(null);

    const newCode = async () => {
        setError(null);
        setCode(null);
        const r = await api<{ code: string; expires_in_s: number }>('POST', '/dashboard/simconnect/pairing-code');
        if (r.status !== 201) {
            setError(T('error_generic'));

            return;
        }
        setCode(r.data.code);
        setExpiresAt(Date.now() + r.data.expires_in_s * 1000);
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
            const r = await api<{ devices: SimDevice[] }>('GET', '/dashboard/simconnect/devices');
            const fresh = (r.data.devices ?? []).find((d) => !known.current!.has(d.id));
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

                <div className="flex flex-col items-center gap-3 py-4">
                    {paired ? (
                        <p className="text-lg font-semibold text-green-600">{T('pair_done', { name: paired.name })}</p>
                    ) : code === null ? (
                        error ? <p className="text-sm text-red-600">{error}</p> : <Spinner />
                    ) : (
                        <>
                            <p
                                className={`font-mono text-4xl font-bold tracking-widest select-all ${expired ? 'text-muted-foreground line-through' : ''}`}
                                aria-label={code}
                            >
                                {code}
                            </p>
                            {expired ? (
                                <p className="text-sm text-red-600">{T('pair_expired')}</p>
                            ) : (
                                <>
                                    <p className="text-muted-foreground text-sm">{T('pair_expires', { time: mmss })}</p>
                                    <p className="text-muted-foreground flex items-center gap-2 text-sm">
                                        <Spinner className="size-3" /> {T('pair_waiting')}
                                    </p>
                                </>
                            )}
                        </>
                    )}
                </div>

                <DialogFooter>
                    {expired && !paired && (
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
