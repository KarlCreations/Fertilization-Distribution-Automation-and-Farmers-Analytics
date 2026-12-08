export default function AppLogo() {
    return (
        <>
            <div className="bg-sidebar-primary flex aspect-square size-8 items-center justify-center overflow-hidden rounded-full">
                <img src="/images/davao-sugar-logo.jpg" alt="Davao Sugar Central Co. logo" className="size-full object-cover" />
            </div>
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="mb-0.5 truncate leading-none font-semibold">Davao Sugar Central Co.</span>
            </div>
        </>
    );
}
