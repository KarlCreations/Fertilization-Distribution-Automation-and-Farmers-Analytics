import { Head, useForm, usePage } from '@inertiajs/react';
import { CalendarClock, CheckCircle2, FilePlus2, Search, Sprout, X } from 'lucide-react';
import { useMemo, useState } from 'react';

import WorkspaceHeader from '@/components/workspace-header';
import WorkspaceSidebar from '@/components/workspace-sidebar';
import ListPagination from '@/components/list-pagination';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { type SharedData } from '@/types';

type Offering = { id: number; name: string; commodity_id: number | null; fiscal_period: string | null; starts_on: string | null; ends_on: string | null; status: 'planned' | 'open' | 'active' | 'closed'; available_qty: number | string | null; commodity_name: string | null; unit: string };
type FormData = { name: string; fiscal_period: string; commodity_id: string; starts_on: string; ends_on: string; available_qty: string; status: Offering['status'] };
type Props = SharedData & { allocations: Offering[]; commodities: { id: number; name: string; category: string; grade: string | null; unit: string }[]; flash?: { success?: string } };
const emptyForm: FormData = { name: '', fiscal_period: '', commodity_id: '', starts_on: '', ends_on: '', available_qty: '', status: 'planned' };

export default function SubsidyAllocations() {
    const { allocations, commodities, flash } = usePage<Props>().props;
    const [search, setSearch] = useState('');
    const [offeringsPage, setOfferingsPage] = useState(1);
    const [editing, setEditing] = useState<Offering | null>(null);
    const [showForm, setShowForm] = useState(false);
    const [deleteTarget, setDeleteTarget] = useState<Offering | null>(null);
    const [deleteError, setDeleteError] = useState<string | null>(null);
    const form = useForm<FormData>(emptyForm);
    const deleteForm = useForm({});
    const selectedCommodityUnit = commodities.find((commodity) => String(commodity.id) === form.data.commodity_id)?.unit ?? editing?.unit ?? 'unit';
    const filtered = useMemo(() => allocations.filter((item) => `${item.name} ${item.commodity_name ?? ''} ${item.fiscal_period ?? ''}`.toLowerCase().includes(search.trim().toLowerCase())), [allocations, search]);

    function closeForm(): void { if (!form.processing) { form.reset(); form.clearErrors(); setEditing(null); setShowForm(false); } }
    function create(): void { form.setData(emptyForm); form.clearErrors(); setEditing(null); setShowForm(true); }
    function edit(item: Offering): void { form.setData({ name: item.name, fiscal_period: item.fiscal_period ?? '', commodity_id: String(item.commodity_id ?? ''), starts_on: item.starts_on ?? '', ends_on: item.ends_on ?? '', available_qty: item.available_qty === null ? '' : String(item.available_qty), status: item.status }); form.clearErrors(); setEditing(item); setShowForm(true); }
    function submit(event: React.FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: closeForm };

        if (editing) {
            form.put(route('subsidy-allocations.update', editing.id), options);
        } else {
            form.post(route('subsidy-allocations.store'), options);
        }
    }
    function remove(item: Offering): void {
        setDeleteError(null);
        deleteForm.clearErrors();
        setDeleteTarget(item);
    }

    function closeDeleteDialog(): void {
        if (deleteForm.processing) {
            return;
        }

        setDeleteTarget(null);
        setDeleteError(null);
        deleteForm.reset();
        deleteForm.clearErrors();
    }

    function deleteOffering(): void {
        if (!deleteTarget || deleteForm.processing) {
            return;
        }

        setDeleteError(null);
        deleteForm.delete(route('subsidy-allocations.destroy', deleteTarget.id), {
            preserveScroll: true,
            onSuccess: () => {
                setDeleteTarget(null);
                setDeleteError(null);
                deleteForm.reset();
                deleteForm.clearErrors();
            },
            onError: (errors) => {
                setDeleteError(
                    errors.allocation ??
                        'The offering could not be deleted. Please try again.',
                );
            },
        });
    }

    return <><Head title="Subsidy offerings" /><div className="min-h-screen bg-[#f8fafc] text-[#1f2937]"><WorkspaceHeader /><div className="flex min-h-screen"><WorkspaceSidebar /><main className="min-w-0 flex-1"><div className="mx-auto max-w-[1600px] px-6 py-6 lg:px-8">
        <div className="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"><div><div className="mb-2 flex items-center gap-2 text-sm text-[#667085]"><Sprout className="size-4 text-[#c9184a]" /><span>Subsidy / Offerings</span></div><h1 className="text-2xl font-bold text-[#101828]">Subsidy offerings</h1><p className="mt-1 max-w-2xl text-sm text-[#667085]">Open time-limited product opportunities. Farmers request these offerings through the separate farmer application.</p></div><button type="button" onClick={create} className="inline-flex items-center gap-2 rounded-lg bg-[#c9184a] px-4 py-2.5 text-sm font-semibold text-white"><FilePlus2 className="size-4" />Open offering</button></div>
        {flash?.success && <div className="mb-5 flex items-center gap-3 rounded-lg border border-[#abefc6] bg-[#ecfdf3] px-4 py-3 text-sm text-[#067647]"><CheckCircle2 className="size-4" />{flash.success}</div>}
        <section className="rounded-xl border border-[#eaecf0] bg-white shadow-sm"><div className="flex flex-col gap-3 border-b border-[#eaecf0] p-5 sm:flex-row sm:items-center sm:justify-between"><div><h2 className="text-sm font-semibold text-[#101828]">Published offerings</h2><p className="mt-1 text-xs text-[#667085]">{allocations.length} offering(s); farmer requests are handled externally.</p></div><label className="relative block sm:w-80"><span className="sr-only">Search offerings</span><Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-[#98a2b3]" /><input value={search} onChange={(event) => { setSearch(event.target.value); setOfferingsPage(1); }} placeholder="Search offerings" className="h-9 w-full rounded-md border border-[#d0d5dd] pl-9 pr-3 text-sm" /></label></div><div className="overflow-x-auto"><table className="w-full min-w-[900px] text-left text-sm"><thead className="bg-[#f9fafb] text-xs text-[#667085] uppercase"><tr><th className="px-5 py-3">Offering</th><th className="px-5 py-3">Product</th><th className="px-5 py-3">Request window</th><th className="px-5 py-3">Available</th><th className="px-5 py-3">Status</th><th className="px-5 py-3 text-right">Actions</th></tr></thead><tbody className="divide-y divide-[#eaecf0]">{filtered.slice((offeringsPage - 1) * 20, offeringsPage * 20).map((item) => <tr key={item.id}><td className="px-5 py-4"><p className="font-semibold text-[#101828]">{item.name}</p><p className="text-xs text-[#98a2b3]">{item.fiscal_period ?? 'No fiscal period'}</p></td><td className="px-5 py-4">{item.commodity_name ?? '—'}</td><td className="px-5 py-4"><span className="flex items-center gap-2 text-xs"><CalendarClock className="size-4 text-[#c9184a]" />{item.starts_on ?? '—'} → {item.ends_on ?? '—'}</span></td><td className="px-5 py-4">{item.available_qty === null ? '—' : `${Number(item.available_qty).toLocaleString()} ${item.unit}`}</td><td className="px-5 py-4"><span className="rounded-full bg-[#f2f4f7] px-2.5 py-1 text-xs font-semibold">{item.status}</span></td><td className="px-5 py-4 text-right"><button type="button" onClick={() => edit(item)} className="mr-3 font-medium text-[#175cd3]">Edit</button><button type="button" onClick={() => remove(item)} className="font-medium text-[#b42318]">Delete</button></td></tr>)}{filtered.length === 0 && <tr><td colSpan={6} className="px-5 py-12 text-center text-sm text-[#667085]">No subsidy offerings found.</td></tr>}</tbody></table></div><ListPagination total={filtered.length} page={offeringsPage} onPageChange={setOfferingsPage} /></section>
    </div></main></div></div>
    <Dialog open={deleteTarget !== null} onOpenChange={(open) => !open && closeDeleteDialog()}><DialogContent className="max-w-lg bg-white"><DialogHeader><DialogTitle>Delete this subsidy offering?</DialogTitle><DialogDescription>This action cannot be undone. The selected offering will be permanently removed.</DialogDescription></DialogHeader>{deleteError && <p role="alert" className="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{deleteError}</p>}<DialogFooter><button type="button" onClick={closeDeleteDialog} disabled={deleteForm.processing} className="h-10 rounded-md border border-[#d0d5dd] px-4 text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-50">Cancel</button><button type="button" disabled={deleteForm.processing} onClick={deleteOffering} className="h-10 rounded-md bg-[#f04438] px-4 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">{deleteForm.processing ? 'Deleting...' : 'Delete offering'}</button></DialogFooter></DialogContent></Dialog>
    {showForm && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <div className="w-full max-w-2xl rounded-2xl bg-white shadow-xl">
                <div className="flex items-center justify-between border-b border-[#eaecf0] px-6 py-4">
                    <div>
                        <h2 className="text-lg font-semibold text-[#101828]">{editing ? 'Edit subsidy offering' : 'Open subsidy offering'}</h2>
                        <p className="mt-1 text-sm text-[#667085]">Set the product, available quantity, status, and request window.</p>
                    </div>
                    <button type="button" onClick={closeForm} className="p-2 text-[#667085]"><X className="size-5" /></button>
                </div>
                <form onSubmit={submit} className="grid gap-4 p-6 sm:grid-cols-2">
                    <label className="grid gap-1 text-sm font-medium sm:col-span-2">
                        Offering name
                        <input required value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} className="h-10 rounded-lg border px-3" placeholder="Sugarcane fertilizer support" />
                        {form.errors.name && <span className="text-xs text-red-600">{form.errors.name}</span>}
                    </label>
                    <label className="grid gap-1 text-sm font-medium">
                        Product
                        <select required value={form.data.commodity_id} onChange={(event) => form.setData('commodity_id', event.target.value)} className="h-10 rounded-lg border px-3">
                            <option value="">{commodities.length ? 'Select product' : 'No active products available'}</option>
                            {commodities.map((item) => (
                                <option key={item.id} value={item.id}>
                                    {item.name} · {item.unit} · {item.category.replaceAll('_', ' ')}{item.grade ? ` · ${item.grade}` : ''}
                                </option>
                            ))}
                        </select>
                        {form.errors.commodity_id && <span className="text-xs text-red-600">{form.errors.commodity_id}</span>}
                    </label>
                    <label className="grid gap-1 text-sm font-medium">
                        Fiscal period
                        <input value={form.data.fiscal_period} onChange={(event) => form.setData('fiscal_period', event.target.value)} className="h-10 rounded-lg border px-3" placeholder="2026 sugarcane season" />
                        {form.errors.fiscal_period && <span className="text-xs text-red-600">{form.errors.fiscal_period}</span>}
                    </label>
                    <label className="grid gap-1 text-sm font-medium">
                        Opens on
                        <input required type="date" value={form.data.starts_on} onChange={(event) => form.setData('starts_on', event.target.value)} className="h-10 rounded-lg border px-3" />
                        {form.errors.starts_on && <span className="text-xs text-red-600">{form.errors.starts_on}</span>}
                    </label>
                    <label className="grid gap-1 text-sm font-medium">
                        Closes on
                        <input required type="date" value={form.data.ends_on} onChange={(event) => form.setData('ends_on', event.target.value)} className="h-10 rounded-lg border px-3" />
                        {form.errors.ends_on && <span className="text-xs text-red-600">{form.errors.ends_on}</span>}
                    </label>
                    <label className="grid gap-1 text-sm font-medium">
                        Available quantity ({selectedCommodityUnit})
                        <input required min="0.01" step="0.01" type="number" value={form.data.available_qty} onChange={(event) => form.setData('available_qty', event.target.value)} className="h-10 rounded-lg border px-3" />
                        {form.errors.available_qty && <span className="text-xs text-red-600">{form.errors.available_qty}</span>}
                    </label>
                    <label className="grid gap-1 text-sm font-medium">
                        Status
                        <select required value={form.data.status} onChange={(event) => form.setData('status', event.target.value as FormData['status'])} className="h-10 rounded-lg border px-3">
                            <option value="planned">Planned</option>
                            <option value="open">Open</option>
                            <option value="active">Active</option>
                            <option value="closed">Closed</option>
                        </select>
                        {form.errors.status && <span className="text-xs text-red-600">{form.errors.status}</span>}
                    </label>
                    <div className="flex justify-end gap-3 border-t pt-4 sm:col-span-2">
                        <button type="button" onClick={closeForm} className="rounded-lg border px-4 py-2 text-sm font-semibold">Cancel</button>
                        <button type="submit" disabled={form.processing || commodities.length === 0} className="rounded-lg bg-[#c9184a] px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">
                            {form.processing ? 'Saving…' : editing ? 'Save changes' : 'Open offering'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    )}
    </>;
}
