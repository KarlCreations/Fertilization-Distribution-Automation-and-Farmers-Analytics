type ListPaginationProps = {
    total: number;
    page: number;
    pageSize?: number;
    onPageChange: (page: number) => void;
};

export const DEFAULT_PAGE_SIZE = 20;

export default function ListPagination({ total, page, pageSize = DEFAULT_PAGE_SIZE, onPageChange }: ListPaginationProps) {
    const totalPages = Math.max(1, Math.ceil(total / pageSize));

    if (totalPages <= 1) {
        return null;
    }

    return <div className="mt-4 flex items-center justify-between border-t border-slate-200 pt-3 text-xs text-slate-500">
        <span>Page {page} of {totalPages}</span>
        <div className="flex gap-2">
            <button type="button" onClick={() => onPageChange(Math.max(1, page - 1))} disabled={page === 1} className="rounded-md border border-slate-300 px-3 py-1.5 font-medium disabled:cursor-not-allowed disabled:opacity-40">Previous</button>
            <button type="button" onClick={() => onPageChange(Math.min(totalPages, page + 1))} disabled={page === totalPages} className="rounded-md border border-slate-300 px-3 py-1.5 font-medium disabled:cursor-not-allowed disabled:opacity-40">Next</button>
        </div>
    </div>;
}
