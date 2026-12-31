import { useEffect, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { api, SimDevice, text } from './simconnect';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    texts: Record<string, string>;
    onPairAnother: () => void;
};

/** The pilot's paired PCs, with Unpair (the listener then shows its code box again). */
export default function DevicesDialog({ open, onOpenChange, texts, onPairAnother }: Props) {
    const T = (key: string, params?: Record<string, string>) => text(texts, key, params);
    const [devices, setDevices] = useState<SimDevice[] | null>(null);

    const load = async () => {
        const r = await api<{ devices: SimDevice[] }>('GET', '/dashboard/simconnect/devices');
        setDevices(r.data.devices ?? []);
    };

    useEffect(() => {
        if (open) {
            setDevices(null);
            void load();
        }
    }, [open]);

    const unpair = async (d: SimDevice) => {
        if (!window.confirm(T('confirm_unpair', { name: d.name }))) {
            return;
        }
        await api('DELETE', `/dashboard/simconnect/devices/${d.id}`);
        await load();
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{T('devices_title')}</DialogTitle>
                </DialogHeader>
                {devices === null ? (
                    <Spinner />
                ) : devices.length === 0 ? (
                    <p className="text-muted-foreground text-sm">{T('devices_none')}</p>
                ) : (
                    <ul className="divide-y">
                        {devices.map((d) => (
                            <li key={d.id} className="flex items-center justify-between gap-3 py-2">
                                <div className="flex flex-col">
                                    <span className="font-medium">{d.name}</span>
                                    <span className="flex gap-1">
                                        <Badge variant={d.online ? 'default' : 'secondary'}>{d.online ? T('device_online') : T('device_offline')}</Badge>
                                        {d.sim_connected && <Badge variant="outline">{T('device_sim_open')}</Badge>}
                                    </span>
                                </div>
                                <Button variant="outline" size="sm" onClick={() => void unpair(d)}>
                                    {T('unpair')}
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}
                <DialogFooter>
                    <Button variant="outline" onClick={onPairAnother}>
                        {T('pair_another')}
                    </Button>
                    <Button variant="secondary" onClick={() => onOpenChange(false)}>
                        {T('close')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
