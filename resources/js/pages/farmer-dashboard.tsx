import { Head, router, useForm } from '@inertiajs/react';
import { CalendarDays, CheckCircle2, Clock3, MapPin, Package, Settings, Sprout, UserRound } from 'lucide-react';
import { useMemo, useState } from 'react';
import AppLayout from '@/layouts/app-layout';
import DashboardChart from '@/components/dashboard-chart';
import WorkspaceNotifications from '@/components/workspace-notifications';

type Farmer = { id: number; full_name: string; phone: string | null; house_address: string | null; barangay: string | null; municipality: string | null; province: string | null; region: string | null; postal_code: string | null; latitude: number | null; longitude: number | null; zone_id: number | null; status: string; biometric_verified: boolean; zone_name: string | null };
type Quota = { id: number; commodity_name: string; unit: string; cycle_name: string; allocated_quantity: number; disbursed_quantity: number; status: string };
type Offering = { id: number; name: string; commodity_name: string | null; unit: string | null; status: string; starts_on: string | null; ends_on: string | null; available_qty: number; commodity_id: number | null };
type MunicipalityOption = { name: string; postal_code: string };
type Tab = 'overview' | 'offerings' | 'profile' | 'settings';

export default function FarmerDashboard({ farmer, quotas, offerings, allocated, disbursed, missingProfileFields = [], municipalityOptions = [] }: { farmer: Farmer; quotas: Quota[]; offerings: Offering[]; allocated: number; disbursed: number; missingProfileFields?: string[]; municipalityOptions?: MunicipalityOption[] }) {
    const [tab] = useState<Tab>(() => {
        if (typeof window === 'undefined') return 'overview';
        const requestedView = new URLSearchParams(window.location.search).get('view');
        return requestedView === 'offerings' || requestedView === 'profile' || requestedView === 'settings' ? requestedView : 'overview';
    });
    const progress = allocated ? Math.min((disbursed / allocated) * 100, 100) : 0;
    const allocationsByOffering = useMemo(() => {
        const groups = new Map<string, number[]>();
        for (const quota of quotas) {
            const label = `${quota.commodity_name} · ${quota.cycle_name}`;
            const quantities = groups.get(label) ?? [0, 0];
            quantities[0] += toKilograms(Number(quota.allocated_quantity), quota.unit);
            quantities[1] += toKilograms(Number(quota.disbursed_quantity), quota.unit);
            groups.set(label, quantities);
        }
        return Array.from(groups, ([label, values]) => ({ label, values }));
    }, [quotas]);
    if (missingProfileFields.length > 0) {
        return <AppLayout breadcrumbs={[{ title: 'Complete profile', href: route('farmer-dashboard', { view: 'profile' }) }]}><Head title="Complete your farmer profile" /><main className="mx-auto w-full max-w-3xl space-y-5 p-3 sm:p-5 lg:p-8">
            <div className="flex items-center justify-end"><WorkspaceNotifications /></div>
            <section className="rounded-2xl bg-[#123b2a] p-5 text-white shadow-sm sm:p-8"><p className="text-sm text-emerald-200">Farmer portal</p><h1 className="mt-2 text-2xl font-semibold sm:text-3xl">Complete your profile</h1><p className="mt-2 text-sm leading-6 text-emerald-100">Please complete the required information to access your dashboard. Your service zone will be assigned from your farm coordinates.</p></section>
            <div className="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"><p className="font-semibold">Information still needed</p><p className="mt-1">{missingProfileFields.join(', ')}</p></div>
            <ProfilePanel farmer={farmer} municipalityOptions={municipalityOptions} />
        </main></AppLayout>;
    }
    return <AppLayout breadcrumbs={[{ title: 'Farmer dashboard', href: route('farmer-dashboard') }]}><Head title="Farmer dashboard" /><main className="mx-auto w-full max-w-7xl space-y-4 overflow-x-hidden p-3 sm:space-y-6 sm:p-5 lg:p-8">
        <div className="flex items-center justify-end"><WorkspaceNotifications /></div><section className="rounded-2xl bg-[#123b2a] p-5 text-white shadow-sm sm:p-8"><div className="flex flex-col justify-between gap-5 sm:flex-row sm:items-end"><div className="min-w-0"><p className="text-sm text-emerald-200">Farmer portal</p><h1 className="mt-2 truncate text-2xl font-semibold sm:text-3xl">{farmer.full_name}</h1><p className="mt-2 max-w-xl text-sm leading-6 text-emerald-100">Manage your fertilizer access, offerings, and profile.</p></div><div className="flex items-center gap-2 text-sm text-emerald-100"><MapPin className="size-4 shrink-0" />{farmer.zone_name ?? 'Location pending'}</div></div></section>
        {tab === 'overview' && <><div className="grid gap-4 sm:grid-cols-3"><Metric icon={Package} label="Allocated fertilizer (Kg equivalent)" value={`${allocated.toLocaleString()} Kg`} /><Metric icon={Sprout} label="Disbursed fertilizer (Kg equivalent)" value={`${disbursed.toLocaleString()} Kg`} /><Metric icon={CheckCircle2} label="Fulfillment" value={`${progress.toFixed(0)}%`} /></div>
            <div className="grid gap-4 xl:grid-cols-2">
                <DashboardChart title="Allocations by offering and cycle" description="Recorded fertilizer converted to kilograms for comparison across products." data={allocationsByOffering} series={[{ label: 'Allocated', color: '#2563eb' }, { label: 'Disbursed', color: '#059669' }]} unit="Kg" emptyMessage="Your allocations will appear here once recorded." />
                <DashboardChart title="Quota fulfillment" description="Disbursed fertilizer and remaining allocation, shown as kilograms equivalent." type="donut" data={[{ label: 'Disbursed', values: [Number(disbursed)] }, { label: 'Remaining', values: [Math.max(0, Number(allocated) - Number(disbursed))] }]} series={[{ label: 'Fertilizer quantity' }]} unit="Kg" emptyMessage="No fertilizer quota has been allocated yet." />
            </div>
            <div className="grid gap-6 xl:grid-cols-[1.4fr_1fr]"><OfferingList offerings={offerings} /><ProfileStatus farmer={farmer} /></div><AllocationTable quotas={quotas} /></>}
        {tab === 'offerings' && <OfferingList offerings={offerings} />}
        {tab === 'profile' && <ProfilePanel farmer={farmer} municipalityOptions={municipalityOptions} />}
        {tab === 'settings' && <SettingsPanel />}
    </main></AppLayout>;
}
function OfferingList({ offerings }: { offerings: Offering[]; detailed?: boolean }) {
    const [filter, setFilter] = useState('');
    const [quantities, setQuantities] = useState<Record<number, string>>({});
    const [requesting, setRequesting] = useState<number | null>(null);
    const visibleOfferings = useMemo(() => offerings.filter((offering) => `${offering.name} ${offering.commodity_name ?? ''}`.toLowerCase().includes(filter.toLowerCase())), [offerings, filter]);
    const request = (offering: Offering) => {
        setRequesting(offering.id);
        router.post(route('farmer-offerings.request', { cycle: offering.id }), { quantity: quantities[offering.id] }, { preserveScroll: true, onFinish: () => setRequesting(null) });
    };
    return <Panel title="Open offerings" icon={Sprout}><div className="mb-4"><input value={filter} onChange={(event) => setFilter(event.target.value)} placeholder="Filter offerings by name..." className="h-10 w-full rounded-lg border border-slate-200 px-3 text-sm outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20" /></div><div className="space-y-3">{visibleOfferings.length ? visibleOfferings.map((offering) => <div key={offering.id} className="rounded-xl border border-slate-200 p-4"><div className="flex flex-col justify-between gap-2 sm:flex-row"><p className="font-medium text-slate-900">{offering.name}</p><span className="text-sm font-semibold text-emerald-700">{Number(offering.available_qty).toLocaleString()} {offering.unit ?? 'units'} available</span></div><p className="mt-1 flex items-center gap-1 text-xs text-slate-500"><CalendarDays className="size-3.5" />{offering.starts_on ? `Opened ${new Date(offering.starts_on).toLocaleDateString()} · ` : ''}Closes {offering.ends_on ? new Date(offering.ends_on).toLocaleDateString() : 'until allocation ends'}</p><div className="mt-4 flex flex-col gap-2 sm:flex-row"><input type="number" min="1" max={offering.available_qty} step="0.01" value={quantities[offering.id] ?? ''} onChange={(event) => setQuantities((current) => ({ ...current, [offering.id]: event.target.value }))} placeholder="Quantity" className="h-10 rounded-lg border border-slate-200 px-3 text-sm sm:max-w-48" /><button type="button" disabled={!offering.commodity_id || !quantities[offering.id] || requesting === offering.id} onClick={() => request(offering)} className="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-50">{requesting === offering.id ? 'Submitting...' : 'Request allocation'}</button></div></div>) : <Empty text={offerings.length ? 'No offerings match your filter.' : 'No open offerings are available right now.'} />}</div></Panel>;
}
function ProfileStatus({ farmer }: { farmer: Farmer }) { return <Panel title="Profile status" icon={UserRound}><div className="space-y-4"><Status label="Registration" value={farmer.status.replaceAll('_', ' ')} /><Status label="Identity verification" value={farmer.biometric_verified ? 'Verified' : 'Pending'} /><Status label="Location" value={farmer.zone_name ?? 'Not assigned'} /></div></Panel>; }
function ProfilePanel({ farmer, municipalityOptions }: { farmer: Farmer; municipalityOptions: MunicipalityOption[] }) {
    const initialMunicipality = municipalityOptions.find((option) => option.name === farmer.municipality);
    const { data, setData, patch, processing, errors } = useForm({ full_name: farmer.full_name, phone: farmer.phone ?? '', house_address: farmer.house_address ?? '', barangay: farmer.barangay ?? '', municipality: farmer.municipality ?? '', postal_code: initialMunicipality?.postal_code ?? farmer.postal_code ?? '', latitude: farmer.latitude?.toString() ?? '', longitude: farmer.longitude?.toString() ?? '' });
    const setMunicipality = (municipality: string) => {
        const postalCode = municipalityOptions.find((option) => option.name === municipality)?.postal_code ?? '';
        setData((current) => ({ ...current, municipality, postal_code: postalCode }));
    };
    return <Panel title="My profile" icon={UserRound}><form onSubmit={(event) => { event.preventDefault(); patch(route('farmer-profile.update'), { preserveScroll: true }); }} className="space-y-6"><div><h3 className="font-semibold text-slate-900">Personal information</h3><div className="mt-4 grid gap-4 sm:grid-cols-2"><Field label="Full name" value={data.full_name} onChange={(value) => setData('full_name', value)} error={errors.full_name} required /><Field label="Phone number" value={data.phone} onChange={(value) => setData('phone', value)} error={errors.phone} required /><ReadOnly label="Identity verification" value={farmer.biometric_verified ? 'Verified' : 'Pending'} /></div></div><div><h3 className="font-semibold text-slate-900">Farm location</h3><div className="mt-4 grid gap-4 sm:grid-cols-2"><Field label="House / farm address" value={data.house_address} onChange={(value) => setData('house_address', value)} error={errors.house_address} required /><Field label="Barangay" value={data.barangay} onChange={(value) => setData('barangay', value)} error={errors.barangay} required /><SelectField label="Municipality / city" value={data.municipality} onChange={setMunicipality} options={municipalityOptions} error={errors.municipality} required /><ReadOnly label="Province" value="Davao del Sur" /><Field label="Postal code" value={data.postal_code} onChange={() => undefined} error={errors.postal_code} required readOnly /><Field label="Farm latitude" value={data.latitude} onChange={(value) => setData('latitude', value)} error={errors.latitude} required /><Field label="Farm longitude" value={data.longitude} onChange={(value) => setData('longitude', value)} error={errors.longitude} required /></div><p className="mt-3 text-xs text-slate-500">Farm coordinates must fall inside one of Davao del Sur&apos;s municipality boundaries, including Digos City. The matching municipality is your service zone; locations outside the province cannot be assigned.</p></div><div className="flex justify-end"><button type="submit" disabled={processing} className="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 disabled:opacity-50">{processing ? 'Saving...' : 'Save profile'}</button></div></form><p className="mt-5 text-sm text-slate-500">National ID, verification status, and assigned service zone can only be changed by the internal validation team.</p></Panel>;
}
function Field({ label, value, onChange, error, required = false, readOnly = false }: { label: string; value: string; onChange: (value: string) => void; error?: string; required?: boolean; readOnly?: boolean }) { return <label className="grid gap-1.5 text-sm font-medium text-slate-700"><span>{label}{required ? ' *' : ''}</span><input value={value} onChange={(event) => onChange(event.target.value)} required={required} readOnly={readOnly} className={`h-10 rounded-lg border border-slate-200 px-3 font-normal outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 ${readOnly ? 'bg-slate-100 text-slate-500' : ''}`} />{error && <span className="text-xs text-red-600">{error}</span>}</label>; }
function SelectField({ label, value, onChange, options, error, required = false }: { label: string; value: string; onChange: (value: string) => void; options: MunicipalityOption[]; error?: string; required?: boolean }) { return <label className="grid gap-1.5 text-sm font-medium text-slate-700"><span>{label}{required ? ' *' : ''}</span><select value={value} onChange={(event) => onChange(event.target.value)} required={required} className="h-10 rounded-lg border border-slate-200 bg-white px-3 font-normal outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20"><option value="">Select a municipality or city</option>{options.map((option) => <option key={option.name} value={option.name}>{option.name}</option>)}</select>{error && <span className="text-xs text-red-600">{error}</span>}</label>; }
function ReadOnly({ label, value }: { label: string; value: string }) { return <div className="grid gap-1.5 text-sm font-medium text-slate-700"><span>{label}</span><div className="flex h-10 items-center rounded-lg bg-slate-100 px-3 capitalize text-slate-500">{value}</div></div>; }
function SettingsPanel() { return <Panel title="Settings" icon={Settings}><p className="text-sm text-slate-600">Profile reminders and offering updates appear in your notifications.</p></Panel>; }
function AllocationTable({ quotas }: { quotas: Quota[] }) {
    return <Panel title="My allocations" icon={Package}>
        <div className="overflow-x-auto">
            <table className="w-full min-w-[760px] text-left text-sm">
                <thead className="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th className="px-3 py-3">Offering</th>
                        <th className="px-3 py-3">Allocated</th>
                        <th className="px-3 py-3">Disbursed</th>
                        <th className="px-3 py-3">Remaining</th>
                        <th className="px-3 py-3">Status</th>
                    </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                    {quotas.map((quota) => {
                        const allocatedQuantity = Number(quota.allocated_quantity);
                        const disbursedQuantity = Number(quota.disbursed_quantity);
                        const remainingQuantity = Math.max(allocatedQuantity - disbursedQuantity, 0);

                        return <tr key={quota.id}>
                            <td className="px-3 py-4 font-medium text-slate-800">{quota.commodity_name}<span className="block text-xs font-normal text-slate-500">{quota.cycle_name}</span></td>
                            <td className="px-3 py-4">{allocatedQuantity.toLocaleString()} {quota.unit}</td>
                            <td className="px-3 py-4">{disbursedQuantity.toLocaleString()} {quota.unit}</td>
                            <td className="px-3 py-4">{remainingQuantity.toLocaleString()} {quota.unit}</td>
                            <td className="px-3 py-4 capitalize">{quota.status.replaceAll('_', ' ')}</td>
                        </tr>;
                    })}
                </tbody>
            </table>
            {!quotas.length && <Empty text="Your allocations will appear here after approval." />}
        </div>
    </Panel>;
}
function Metric({ icon: Icon, label, value }: { icon: typeof Package; label: string; value: string }) { return <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><Icon className="size-5 text-emerald-700" /><p className="mt-4 text-sm text-slate-500">{label}</p><p className="mt-1 text-2xl font-semibold text-slate-900">{value}</p></div>; }
function Panel({ title, icon: Icon, children }: { title: string; icon: typeof Package; children: React.ReactNode }) { return <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"><h2 className="flex items-center gap-2 text-lg font-semibold text-slate-900"><Icon className="size-5 text-emerald-700" />{title}</h2><div className="mt-5">{children}</div></section>; }
function Status({ label, value }: { label: string; value: string }) { return <div className="flex items-center justify-between gap-4 border-b border-slate-100 pb-3 text-sm last:border-0 last:pb-0"><span className="text-slate-500">{label}</span><span className="flex items-center gap-1 font-medium capitalize text-slate-800"><Clock3 className="size-3.5 text-emerald-700" />{value}</span></div>; }
function toKilograms(quantity: number, unit: string): number { return unit.toLowerCase().startsWith('gram') || unit.toLowerCase() === 'g' ? quantity / 1000 : quantity; }
function Empty({ text }: { text: string }) { return <p className="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-sm text-slate-500">{text}</p>; }
