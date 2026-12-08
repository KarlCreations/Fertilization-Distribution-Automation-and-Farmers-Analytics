import { usePage } from '@inertiajs/react';
import { CheckCircle2, X, XCircle } from 'lucide-react';
import { useEffect, useState } from 'react';

import { type SharedData } from '@/types';

export default function WorkspaceFlash() {
    const { flash } = usePage<SharedData>().props;

    const message = flash.success ?? flash.error;
    const isSuccess = Boolean(flash.success);
    const [visible, setVisible] = useState(true);

    useEffect(() => {
        setVisible(true);
        const timeout = window.setTimeout(() => setVisible(false), 4500);

        return () => window.clearTimeout(timeout);
    }, [message]);

    if (!message || !visible) {
        return null;
    }

    return (
        <div
            role={isSuccess ? 'status' : 'alert'}
            className={`fixed top-20 right-4 z-50 flex max-w-sm items-start gap-3 rounded-lg border px-4 py-3 text-sm shadow-lg ${
                isSuccess ? 'border-[#a6f4c5] bg-[#ecfdf3] text-[#067647]' : 'border-[#fecdca] bg-[#fef3f2] text-[#b42318]'
            }`}
        >
            {isSuccess ? <CheckCircle2 className="mt-0.5 size-5 shrink-0" /> : <XCircle className="mt-0.5 size-5 shrink-0" />}
            <span className="flex-1">{message}</span>
            <button type="button" onClick={() => setVisible(false)} aria-label="Dismiss notification" className="rounded p-0.5 opacity-70 hover:opacity-100">
                <X className="size-4" />
            </button>
        </div>
    );
}
