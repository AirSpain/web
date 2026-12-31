// AirSpain ACARS: types and helpers for the Start flight button and the pairing popup.

export type SimDevice = {
    id: number;
    name: string;
    online: boolean;
    sim_connected: boolean;
    sim_product: string | null;
    sim_state: string | null;
    /** Why the program has no simulator although it is online: SimConnect.dll missing, or the simulator refusing it. */
    sim_problem: 'simconnect_missing' | 'cannot_connect' | null;
    app_version: string | null;
    last_seen_at: string | null;
};

export type TrackingStatus = 'requested' | 'active' | 'finish_requested' | 'completed' | 'cancelled' | 'failed' | 'abandoned';

export type SimTracking = {
    id: string;
    status: TrackingStatus;
    fail_reason: string | null;
    phase: string | null;
    flight: { label: string | null; departure: string; arrival: string };
    device: SimDevice | null;
    requested_at: string;
    accepted_at: string | null;
    last_data_at: string | null;
    needs_review: boolean;
};

/** Sent by FlightController@index as the "simconnect" prop. The texts are in i18n.ts. */
export type SimConnectProps = {
    dispatched: boolean;
    hasDevice: boolean;
    tracking: SimTracking | null;
};

export const isOpen = (s: TrackingStatus) => s === 'requested' || s === 'active' || s === 'finish_requested';

const xsrf = (): string => {
    const cookie = document.cookie.split('; ').find((row) => row.startsWith('XSRF-TOKEN='));

    return cookie ? decodeURIComponent(cookie.split('=')[1]) : '';
};

/** JSON call to the dashboard SimConnect routes, with the session and CSRF like the rest of the page. */
export async function api<T>(method: 'GET' | 'POST' | 'DELETE', url: string, body?: unknown): Promise<{ status: number; data: T }> {
    const response = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrf(),
        },
        credentials: 'same-origin',
        body: body === undefined ? undefined : JSON.stringify(body),
    });
    const data = response.status === 204 ? ({} as T) : ((await response.json().catch(() => ({}))) as T);

    return { status: response.status, data };
}
