import { useForm, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { TriangleAlert } from 'lucide-react';

type Option = { label: string; value: string | number };
type Field = {
    name: string;
    label: string;
    type?: 'text' | 'number' | 'select' | 'checkbox';
    required?: boolean;
    readOnly?: boolean;
    hideOnCreate?: boolean;
    readOnlyOnEdit?: boolean;
    options?: Option[];
    displayName?: string;
};
type RecordData = Record<string, string | number | boolean | null> & { id: number };

function formDefaults(fields: Field[]): Record<string, string | number | boolean | null> {
    return Object.fromEntries(fields.map(({ name, type }) => [name, type === 'checkbox' ? false : '']));
}

export default function CrudManager({
    id,
    title,
    fields,
    records,
    createUrl,
    updateUrl,
    deleteUrl,
    formDescription = 'Set stock quantities and thresholds. Status is calculated automatically.',
    totalRecordCount,
    emptyMessage = 'No records yet.',
    canManage = true,
    canCreate = true,
    canDelete = true,
}: {
    id?: string;
    title: string;
    fields: Field[];
    records: RecordData[];
    createUrl: string;
    updateUrl: (id: number) => string;
    deleteUrl: (id: number) => string;
    formDescription?: string;
    totalRecordCount?: number;
    emptyMessage?: string;
    canManage?: boolean;
    canCreate?: boolean;
    canDelete?: boolean;
}) {
    const { auth } = usePage<{ auth: { user: { role?: string } } }>().props;
    const isReadOnlyExecutive = auth.user.role === 'executive';
    const canManageRecords = canManage && !isReadOnlyExecutive;
    const canCreateRecords = canCreate && canManageRecords;
    const canDeleteRecords = canDelete && canManageRecords;
    const [editingId, setEditingId] = useState<number | null>(null);
    const [dialogOpen, setDialogOpen] = useState(false);
    const [deleteTarget, setDeleteTarget] = useState<RecordData | null>(null);
    const [optionSearch, setOptionSearch] = useState<Record<string, string>>({});
    const [page, setPage] = useState(1);
    const form = useForm<Record<string, string | number | boolean | null>>(formDefaults(fields));
    const visibleFields = fields.filter((field) => field.type !== 'checkbox');
    const pageSize = 10;
    const totalPages = Math.max(1, Math.ceil(Math.min(records.length, 20) / pageSize));
    const visibleRecords = records.slice(0, 20).slice((page - 1) * pageSize, page * pageSize);

    function resetForm() {
        form.reset();
        form.clearErrors();
        setEditingId(null);
        setDialogOpen(false);
    }

    function startEditing(record: RecordData) {
        const values = formDefaults(fields);

        for (const field of fields) {
            values[field.name] = record[field.name] ?? values[field.name];
        }

        form.setData(values);
        form.clearErrors();
        setEditingId(record.id);
        setDialogOpen(true);
    }

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        const options = { onSuccess: resetForm };

        if (editingId === null) {
            form.post(createUrl, options);
        } else {
            form.put(updateUrl(editingId), options);
        }
    }

    function deleteRecord(record: RecordData) { setDeleteTarget(record); }

    return (
        <section
            id={id}
            className="mt-6 scroll-mt-20 overflow-hidden rounded-lg border border-[#eaecf0] bg-white shadow-[0_1px_2px_rgba(16,24,40,0.04)]"
        >
            <div className="flex items-center justify-between gap-4 border-b border-[#eaecf0] p-5">
                <div>
                    <h2 className="text-sm font-semibold text-[#101828]">{title}</h2>
                    <p className="mt-1 text-xs text-[#667085]">
                    {totalRecordCount !== undefined && totalRecordCount !== records.length
                        ? `Showing ${records.length} of ${totalRecordCount} record(s) saved in SQLite.`
                        : `${records.length} record(s) saved in SQLite.`}
                    </p>
                </div>
                {canManageRecords && canCreateRecords && (
                    <button id={id ? `add-${id}` : undefined} type="button" onClick={() => { resetForm(); setDialogOpen(true); }} className="h-9 rounded-md bg-[#175cd3] px-3 text-sm font-semibold text-white">
                        Add {title}
                    </button>
                )}
            </div>
            <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
                <DialogContent className="max-h-[90vh] max-w-3xl overflow-y-auto bg-white">
                    <DialogHeader>
                        <DialogTitle>{editingId === null ? `Add ${title}` : `Edit ${title}`}</DialogTitle>
                        <DialogDescription>{formDescription}</DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submit} className="grid gap-4 py-4 sm:grid-cols-2">
                    {fields.filter((field) => !(editingId === null && field.hideOnCreate)).map((field) => (
                        <label
                            key={field.name}
                            className={`grid gap-1.5 text-xs font-medium text-[#475467] ${field.type === 'checkbox' ? 'flex items-center gap-2 self-end pb-2' : ''}`}
                        >
                            {field.type === 'checkbox' ? (
                                <>
                                    <input
                                        type="checkbox"
                                        checked={Boolean(form.data[field.name])}
                                        onChange={(event) => form.setData(field.name, event.target.checked)}
                                        disabled={field.readOnly || (editingId !== null && field.readOnlyOnEdit)}
                                        className="size-4 rounded border-[#d0d5dd]"
                                    />
                                    {field.label}
                                </>
                            ) : (
                                <>
                                    {field.label}
                                    {field.type === 'select' ? (
                                        <>
                                            {(field.options ?? []).length > 20 && (
                                                <input
                                                    type="search"
                                                    value={optionSearch[field.name] ?? ''}
                                                    onChange={(event) => setOptionSearch((current) => ({ ...current, [field.name]: event.target.value }))}
                                                    placeholder={`Search ${field.label.toLowerCase()}...`}
                                                    className="h-8 rounded-md border border-[#d0d5dd] bg-white px-2 text-sm"
                                                />
                                            )}
                                            <select
                                                required={field.required}
                                                value={String(form.data[field.name] ?? '')}
                                                onChange={(event) => form.setData(field.name, event.target.value)}
                                                disabled={field.readOnly || (editingId !== null && field.readOnlyOnEdit)}
                                                className="h-9 rounded-md border border-[#d0d5dd] bg-white px-2 text-sm"
                                            >
                                                <option value="">Select {field.label.toLowerCase()}</option>
                                                {(field.options ?? [])
                                                    .filter(
                                                        (option) =>
                                                            typeof option.label === 'string' &&
                                                            option.label.toLowerCase().includes((optionSearch[field.name] ?? '').toLowerCase()),
                                                    )
                                                    .map((option) => (
                                                        <option key={option.value} value={option.value}>
                                                            {option.label}
                                                        </option>
                                                    ))}
                                            </select>
                                        </>
                                    ) : (
                                        <input
                                            type={field.type ?? 'text'}
                                            required={field.required}
                                            min={field.type === 'number' ? 0 : undefined}
                                            step={field.type === 'number' ? 'any' : undefined}
                                            value={String(form.data[field.name] ?? '')}
                                            onChange={(event) => form.setData(field.name, event.target.value)}
                                            readOnly={field.readOnly || (editingId !== null && field.readOnlyOnEdit)}
                                            tabIndex={field.readOnly || (editingId !== null && field.readOnlyOnEdit) ? -1 : undefined}
                                            aria-readonly={field.readOnly || (editingId !== null && field.readOnlyOnEdit)}
                                            className={`h-9 rounded-md border border-[#d0d5dd] px-2 text-sm ${field.readOnly || (editingId !== null && field.readOnlyOnEdit) ? 'cursor-not-allowed bg-[#f2f4f7] text-[#667085]' : 'bg-white'}`}
                                        />
                                    )}
                                </>
                            )}
                            {form.errors[field.name] && <span className="font-normal text-red-600">{form.errors[field.name]}</span>}
                        </label>
                    ))}
                    <DialogFooter className="sm:col-span-2">
                        <button
                            type="submit"
                            disabled={form.processing}
                            className="h-9 rounded-md bg-[#175cd3] px-4 text-sm font-semibold text-white disabled:opacity-50"
                        >
                            {form.processing ? 'Saving…' : editingId === null ? `Add ${title.toLowerCase()}` : 'Save changes'}
                        </button>
                        {editingId !== null && (
                            <button type="button" onClick={resetForm} className="h-9 rounded-md border border-[#d0d5dd] px-4 text-sm text-[#475467]">
                                Cancel
                            </button>
                        )}
                    </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
            <Dialog open={deleteTarget !== null} onOpenChange={(open) => !open && setDeleteTarget(null)}>
                <DialogContent className="max-w-lg bg-white">
                    <DialogHeader>
                        <DialogTitle>Delete this {title.toLowerCase()}?</DialogTitle>
                        <DialogDescription>This action cannot be undone. The selected record will be permanently removed.</DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <button type="button" onClick={() => setDeleteTarget(null)} className="h-10 rounded-md border border-[#d0d5dd] px-4 text-sm font-semibold text-[#344054]">Cancel</button>
                        <button type="button" disabled={form.processing} onClick={() => deleteTarget && form.delete(deleteUrl(deleteTarget.id), { onSuccess: () => setDeleteTarget(null) })} className="h-10 rounded-md bg-[#f04438] px-4 text-sm font-semibold text-white disabled:opacity-50">Delete {title.toLowerCase()}</button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
            <div className="max-h-[560px] overflow-auto">
                <table className="w-full min-w-[640px] text-left text-sm">
                    <thead className="bg-[#f9fafb] text-xs text-[#667085] uppercase">
                        <tr>
                            <th className="px-5 py-3">ID</th>
                            {visibleFields.map((field) => (
                                <th key={field.name} className="px-5 py-3">
                                    {field.label}
                                </th>
                            ))}
                            {canManageRecords && <th className="px-5 py-3">Actions</th>}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-[#eaecf0]">
                        {visibleRecords.length === 0 ? (
                            <tr>
                                <td colSpan={visibleFields.length + (canManageRecords ? 2 : 1)} className="px-5 py-10 text-center text-sm text-[#667085]">
                                    {emptyMessage}
                                </td>
                            </tr>
                        ) : (
                            visibleRecords.map((record) => (
                                <tr key={record.id} className="text-[#475467]">
                                    <td className="px-5 py-3 font-mono text-xs text-[#667085]">{record.id}</td>
                                    {visibleFields.map((field) => (
                                        <td key={field.name} className="px-5 py-3">
                                            {field.name === 'approval_status' && String(record[field.name] ?? '').toLowerCase().includes('pending') ? (
                                                <span className="inline-flex items-center gap-1.5 font-medium text-[#b54708]" title="This entry needs approval">
                                                    <TriangleAlert className="size-4" aria-hidden="true" />
                                                    {String(record[field.name])}
                                                </span>
                                            ) : (
                                                String(record[field.displayName ?? field.name] ?? record[field.name] ?? '—')
                                            )}
                                        </td>
                                    ))}
                                    {canManageRecords && (
                                        <td className="px-5 py-3">
                                            <div className="flex gap-3">
                                                {canManage && (
                                                    <button type="button" onClick={() => startEditing(record)} className="font-medium text-[#175cd3]">
                                                        Edit
                                                    </button>
                                                )}
                                                {canDeleteRecords && (
                                                    <button
                                                        type="button"
                                                        disabled={form.processing}
                                                        onClick={() => deleteRecord(record)}
                                                        className="font-medium text-red-600 disabled:opacity-50"
                                                    >
                                                        Delete
                                                    </button>
                                                )}
                                            </div>
                                        </td>
                                    )}
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>
            {Math.min(records.length, 20) > pageSize && (
                <div className="flex items-center justify-between border-t border-[#eaecf0] px-5 py-3 text-xs text-[#667085]">
                    <span>Showing page {page} of {totalPages}</span>
                    <div className="flex gap-2">
                        <button type="button" disabled={page === 1} onClick={() => setPage((current) => Math.max(1, current - 1))} className="rounded-md border border-[#d0d5dd] px-3 py-1.5 font-medium disabled:opacity-40">Previous</button>
                        <button type="button" disabled={page === totalPages} onClick={() => setPage((current) => Math.min(totalPages, current + 1))} className="rounded-md border border-[#d0d5dd] px-3 py-1.5 font-medium disabled:opacity-40">Next</button>
                    </div>
                </div>
            )}
        </section>
    );
}
