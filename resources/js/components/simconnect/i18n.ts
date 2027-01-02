import { useWebText, type WebText } from '@/lib/web-texts';

/** Texts of the AirSpain ACARS screens: the "simconnect.*" keys of lang/*.json (see lib/web-texts). */
export type SimText = WebText;

export function useSimConnectText(): SimText {
    return useWebText('simconnect');
}
