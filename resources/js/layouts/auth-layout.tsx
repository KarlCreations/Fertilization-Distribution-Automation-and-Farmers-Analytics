export default function AuthLayout({
    children,
    loginType = 'staff',
    animateLoginTypeChange = false,
}: {
    children: React.ReactNode;
    title?: string;
    description?: string;
    loginType?: 'staff' | 'farmer';
    animateLoginTypeChange?: boolean;
}) {
    const systemName = import.meta.env.VITE_APP_NAME || 'Davao Sugar Central Co.';
    const transitionClass = animateLoginTypeChange ? 'transition-[translate,background-color] duration-700 ease-in-out' : 'transition-none';

    return (
        <main className="grid min-h-screen overflow-hidden bg-[#f8fafc] lg:grid-cols-[1.05fr_0.95fr]">
            <section className={`relative z-10 flex items-center justify-center px-5 py-12 ${transitionClass} sm:px-8 lg:px-16 motion-reduce:transition-none ${loginType === 'farmer' ? 'lg:translate-x-[90%]' : 'lg:translate-x-0'}`}>
                <div className="w-full max-w-md">{children}</div>
            </section>
            <aside className={`relative hidden overflow-hidden p-14 text-white ${transitionClass} lg:flex lg:flex-col lg:justify-between motion-reduce:transition-none ${loginType === 'farmer' ? 'bg-[#175cd3] lg:-translate-x-[110%]' : 'bg-[#0a4f3d] lg:translate-x-0'}`}>
                <div
                    className="absolute inset-0 opacity-20"
                    style={{
                        backgroundImage:
                            'linear-gradient(rgba(255,255,255,.12) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.12) 1px, transparent 1px)',
                        backgroundSize: '52px 52px',
                    }}
                />
                <div className="relative flex items-center gap-3">
                    <img
                        src="/images/davao-sugar-logo.jpg"
                        alt="Davao Sugar Central Co. logo"
                        className="size-10 rounded-full object-cover ring-2 ring-white/30"
                    />
                    <span className="text-lg font-semibold">{systemName}</span>
                </div>
                <div className="relative max-w-lg">
                    <p className={`text-sm font-semibold tracking-[0.16em] uppercase ${loginType === 'farmer' ? 'text-[#dbeafe]' : 'text-[#b7ead3]'}`}>
                        {loginType === 'farmer' ? 'Farmer services' : 'Connected operations'}
                    </p>
                    <h2 className="mt-4 text-4xl leading-tight font-semibold">
                        {loginType === 'farmer' ? 'More support for every growing season.' : 'A clearer view of your agricultural enterprise.'}
                    </h2>
                    <p className={`mt-5 max-w-md text-base leading-7 ${loginType === 'farmer' ? 'text-[#eff6ff]' : 'text-[#d5f2e4]'}`}>
                        {loginType === 'farmer' ? 'Track your offerings, requests, and fertilizer allocations with confidence.' : 'Bring field, inventory, and finance operations into one ready workspace.'}
                    </p>
                </div>
                <div className={`relative flex items-center gap-3 text-sm ${loginType === 'farmer' ? 'text-[#eff6ff]' : 'text-[#d5f2e4]'}`}>
                    <span className={`size-2 rounded-full ${loginType === 'farmer' ? 'bg-[#bfdbfe]' : 'bg-[#72e0ad]'}`} />
                    {loginType === 'farmer' ? 'Secure access for farmers' : 'Secure access for your team'}
                </div>
            </aside>
        </main>
    );
}
