import { useForm } from '@inertiajs/react';
import { PackagePlus } from 'lucide-react';

import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogTitle } from '@/components/ui/dialog';

type CommodityOption = {
    id: number;
    name: string;
    sku: string;
    category: string;
    unit: string;
};

function localDate(): string {
    const date = new Date();
    const offset = date.getTimezoneOffset();

    return new Date(date.getTime() - offset * 60_000).toISOString().slice(0, 10);
}

export default function StockReceiptDialog({
    open,
    commodities,
    depots,
    onOpenChange,
}: {
    open: boolean;
    commodities: CommodityOption[];
    depots: { id: number; name: string }[];
    onOpenChange: (open: boolean) => void;
}) {
    const form = useForm({
        depot_id: '',
        commodity_id: '',
        lot_no: '',
        supplier_name: '',
        received_at: localDate(),
        expires_on: '',
        on_hand_qty: '',
        capacity_qty: '',
        reorder_point: '',
        runway_days: '',
    });
    const selectedCommodity = commodities.find((commodity) => String(commodity.id) === form.data.commodity_id);

    function close(open: boolean) {
        if (!open) {
            form.reset();
            form.clearErrors();
        }

        onOpenChange(open);
    }

    function submit(event: React.FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post(route('stock-levels.store'), {
            onSuccess: () => {
                form.reset();
                form.clearErrors();
                onOpenChange(false);
            },
        });
    }

    const inputClassName =
        'h-10 rounded-md border border-[#d0d5dd] bg-white px-3 text-sm text-[#101828] outline-none focus:border-[#175cd3] focus:ring-2 focus:ring-[#175cd3]/15';
    const labelClassName = 'grid gap-1.5 text-sm font-medium text-[#344054]';

    return (
        <Dialog open={open} onOpenChange={close}>
            <DialogContent className="max-h-[90vh] overflow-x-hidden overflow-y-auto border-[#d0d5dd] bg-white text-[#101828] shadow-2xl sm:max-w-2xl">
                <div className="flex size-10 items-center justify-center rounded-lg bg-[#ecfdf3] text-[#067647]">
                    <PackagePlus className="size-5" />
                </div>
                <DialogTitle className="text-[#101828]">Receive stock</DialogTitle>
                <DialogDescription className="text-[#475467]">
                    Record a new batch, where it was received, its quantity basis, and any expiry date. The receipt and stock balance are saved together.
                </DialogDescription>
                <form onSubmit={submit} className="grid gap-4 sm:grid-cols-2">
                    <label className={labelClassName}>
                        Commodity
                        <select
                            required
                            value={form.data.commodity_id}
                            onChange={(event) => form.setData('commodity_id', event.target.value)}
                            className={inputClassName}
                        >
                            <option value="">Select commodity</option>
                            {commodities.map((commodity) => (
                                <option key={commodity.id} value={commodity.id}>
                                    {commodity.sku} · {commodity.name} ({commodity.unit})
                                </option>
                            ))}
                        </select>
                        {form.errors.commodity_id && <span className="text-xs font-normal text-red-600">{form.errors.commodity_id}</span>}
                    </label>
                    <label className={labelClassName}>
                        Receiving depot
                        <select
                            required
                            value={form.data.depot_id}
                            onChange={(event) => form.setData('depot_id', event.target.value)}
                            className={inputClassName}
                        >
                            <option value="">Select depot</option>
                            {depots.map((depot) => (
                                <option key={depot.id} value={depot.id}>
                                    {depot.name}
                                </option>
                            ))}
                        </select>
                        {form.errors.depot_id && <span className="text-xs font-normal text-red-600">{form.errors.depot_id}</span>}
                    </label>
                    <label className={labelClassName}>
                        Batch / lot number
                        <input
                            required
                            maxLength={255}
                            value={form.data.lot_no}
                            onChange={(event) => form.setData('lot_no', event.target.value)}
                            className={inputClassName}
                            placeholder="Unique supplier lot number"
                        />
                        {form.errors.lot_no && <span className="text-xs font-normal text-red-600">{form.errors.lot_no}</span>}
                    </label>
                    <label className={labelClassName}>
                        Supplier
                        <input
                            maxLength={255}
                            value={form.data.supplier_name}
                            onChange={(event) => form.setData('supplier_name', event.target.value)}
                            className={inputClassName}
                            placeholder="Optional"
                        />
                        {form.errors.supplier_name && <span className="text-xs font-normal text-red-600">{form.errors.supplier_name}</span>}
                    </label>
                    <label className={labelClassName}>
                        Quantity received{selectedCommodity ? ` (${selectedCommodity.unit})` : ''}
                        <input
                            required
                            min="0.01"
                            step="0.01"
                            type="number"
                            value={form.data.on_hand_qty}
                            onChange={(event) => form.setData('on_hand_qty', event.target.value)}
                            className={inputClassName}
                        />
                        {form.errors.on_hand_qty && <span className="text-xs font-normal text-red-600">{form.errors.on_hand_qty}</span>}
                    </label>
                    <label className={labelClassName}>
                        Received on
                        <input
                            required
                            max={localDate()}
                            type="date"
                            value={form.data.received_at}
                            onChange={(event) => form.setData('received_at', event.target.value)}
                            className={inputClassName}
                        />
                        {form.errors.received_at && <span className="text-xs font-normal text-red-600">{form.errors.received_at}</span>}
                    </label>
                    <label className={labelClassName}>
                        Expires on (optional)
                        <input
                            min={form.data.received_at}
                            type="date"
                            value={form.data.expires_on}
                            onChange={(event) => form.setData('expires_on', event.target.value)}
                            className={inputClassName}
                        />
                        {form.errors.expires_on && <span className="text-xs font-normal text-red-600">{form.errors.expires_on}</span>}
                    </label>
                    <label className={labelClassName}>
                        Capacity{selectedCommodity ? ` (${selectedCommodity.unit})` : ''}
                        <input
                            min="0"
                            step="0.01"
                            type="number"
                            value={form.data.capacity_qty}
                            onChange={(event) => form.setData('capacity_qty', event.target.value)}
                            className={inputClassName}
                        />
                        {form.errors.capacity_qty && <span className="text-xs font-normal text-red-600">{form.errors.capacity_qty}</span>}
                    </label>
                    <label className={labelClassName}>
                        Reorder point{selectedCommodity ? ` (${selectedCommodity.unit})` : ''}
                        <input
                            min="0"
                            step="0.01"
                            type="number"
                            value={form.data.reorder_point}
                            onChange={(event) => form.setData('reorder_point', event.target.value)}
                            className={inputClassName}
                        />
                        {form.errors.reorder_point && <span className="text-xs font-normal text-red-600">{form.errors.reorder_point}</span>}
                    </label>
                    <label className={labelClassName}>
                        Runway (days)
                        <input
                            min="0"
                            step="1"
                            type="number"
                            value={form.data.runway_days}
                            onChange={(event) => form.setData('runway_days', event.target.value)}
                            className={inputClassName}
                        />
                        {form.errors.runway_days && <span className="text-xs font-normal text-red-600">{form.errors.runway_days}</span>}
                    </label>
                    {commodities.length === 0 || depots.length === 0 ? (
                        <p className="rounded-md border border-[#fedf89] bg-[#fffaeb] p-3 text-xs font-medium text-[#7a2e0e] sm:col-span-2">
                            Add a commodity and a depot before receiving stock.
                        </p>
                    ) : null}
                    <DialogFooter className="sm:col-span-2">
                        <button
                            type="button"
                            onClick={() => close(false)}
                            className="h-10 rounded-md border border-[#d0d5dd] bg-white px-4 text-sm font-medium text-[#344054] hover:bg-[#f9fafb]"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            disabled={form.processing || commodities.length === 0 || depots.length === 0}
                            className="h-10 rounded-md bg-[#175cd3] px-4 text-sm font-semibold text-white hover:bg-[#1849a9] disabled:cursor-not-allowed disabled:bg-[#98a2b3]"
                        >
                            {form.processing ? 'Saving…' : 'Save receipt'}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
