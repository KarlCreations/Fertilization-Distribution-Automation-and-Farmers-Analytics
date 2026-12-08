import { Head } from '@inertiajs/react';

import EmployeeRequestPanel from '@/components/employee-request-panel';
import WorkspaceHeader from '@/components/workspace-header';
import WorkspaceSidebar, { WorkspaceMobileNavigation } from '@/components/workspace-sidebar';

export default function EmployeeRequests() {
    return <><Head title="My requests" /><div className="min-h-screen bg-[#f6f8fb] text-[#101828]"><WorkspaceHeader /><div className="flex"><WorkspaceSidebar /><main className="min-w-0 flex-1 p-4 sm:p-6 lg:p-8"><WorkspaceMobileNavigation /><div className="mx-auto max-w-3xl"><p className="text-sm font-semibold text-[#175cd3]">Employee self-service</p><h1 className="mt-1 text-3xl font-semibold tracking-tight">My requests</h1><p className="mt-2 text-sm leading-6 text-[#667085]">Submit and track requests that need HR or supervisor review.</p><EmployeeRequestPanel /></div></main></div></div></>;
}
