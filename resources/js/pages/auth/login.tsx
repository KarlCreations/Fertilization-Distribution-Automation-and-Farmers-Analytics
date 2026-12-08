import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowRight, Eye, Leaf, LoaderCircle, LockKeyhole, Mail, Sprout, Users } from 'lucide-react';
import { FormEventHandler, useEffect, useState } from 'react';

import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/auth-layout';

interface LoginForm extends Record<string, string | boolean> {
    email: string;
    password: string;
    remember: boolean;
    [key: string]: string | boolean;
}

interface DemoAccount {
    label: string;
    email: string;
    password: string;
    role: string;
    key?: string;
}

interface LoginProps {
    status?: string;
    canResetPassword: boolean;
    demoAccounts?: DemoAccount[];
}

export default function Login({ status, canResetPassword, demoAccounts = [] }: LoginProps) {
    const [loginType, setLoginType] = useState<'staff' | 'farmer'>('staff');
    useEffect(() => {
        const savedLoginType = window.localStorage.getItem('login-type');
        if (savedLoginType === 'staff' || savedLoginType === 'farmer') setLoginType(savedLoginType);
    }, []);

    const selectLoginType = (type: 'staff' | 'farmer') => {
        setLoginType(type);
        window.localStorage.setItem('login-type', type);
    };
    const { data, setData, post, processing, errors, reset } = useForm<LoginForm>({
        email: '',
        password: '',
        remember: false,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();

        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    const signInAs = (account: DemoAccount) => {
        if (account.role === 'farmer') {
            router.post(route('login.development'), { account: 'farmer' });
            return;
        }

        router.post(
            route('login'),
            {
                email: account.email,
                password: account.password,
                remember: false,
            },
            {
                onStart: () => setData({ email: account.email, password: account.password, remember: false }),
            },
        );
    };

    return (
        <AuthLayout loginType={loginType}>
            <Head title="Sign in" />

            <div className="mb-8">
                <div className="mb-5 flex size-11 items-center justify-center rounded-lg bg-[#0b6b4f] text-white shadow-sm">
                    <Leaf className="size-5" aria-hidden="true" />
                </div>

                <p className="text-xs font-semibold tracking-[0.16em] text-[#0b6b4f] uppercase">
                    {loginType === 'farmer' ? 'Farmer portal' : 'Operations portal'}
                </p>

                <h1 className="mt-3 text-3xl font-semibold tracking-normal text-[#101828]">
                    {loginType === 'farmer' ? 'Welcome, farmer' : 'Welcome back'}
                </h1>

                <p className="mt-2 text-sm leading-6 text-[#667085]">
                    {loginType === 'farmer'
                        ? 'Sign in to manage your farm requests and allocations.'
                        : 'Sign in to access your operations workspace.'}
                </p>
            </div>

            <div className="mb-5 rounded-xl border border-[#eaecf0] bg-[#f9fafb] p-1.5 shadow-xs">
                <div className="grid grid-cols-2 gap-1" role="tablist" aria-label="Account type">
                    {([
                        { value: 'staff' as const, label: 'Staff', icon: Users },
                        { value: 'farmer' as const, label: 'Farmer', icon: Sprout },
                    ]).map(({ value, label, icon: Icon }) => (
                        <button
                            key={value}
                            type="button"
                            role="tab"
                            aria-selected={loginType === value}
                            onClick={() => selectLoginType(value)}
                            className={`flex h-10 items-center justify-center gap-2 rounded-lg text-sm font-semibold transition-all duration-300 ease-out ${loginType === value ? 'bg-white text-[#0b6b4f] shadow-sm ring-1 ring-[#d0d5dd]' : 'text-[#667085] hover:text-[#344054]'}`}
                        >
                            <Icon className="size-4" aria-hidden="true" />
                            {label}
                        </button>
                    ))}
                </div>
            </div>

            <form className="flex flex-col gap-5" onSubmit={submit}>
                <div className="grid gap-5">
                    <div className="grid gap-2">
                        <Label
                            htmlFor="email"
                            className="text-sm font-medium text-[#344054]"
                        >
                            Email address
                        </Label>

                        <div className="relative">
                            <Mail
                                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-[#98a2b3]"
                                aria-hidden="true"
                            />

                            <Input
                                id="email"
                                type="email"
                                required
                                autoFocus
                                tabIndex={1}
                                autoComplete="email"
                                value={data.email}
                                onChange={(e) =>
                                    setData('email', e.target.value)
                                }
                                placeholder={loginType === 'farmer' ? 'you@example.com' : 'you@organization.com'}
                                className="h-11 rounded-md border-[#d0d5dd] bg-white pl-10 text-[#101828] shadow-xs focus-visible:border-[#175cd3] focus-visible:ring-[#175cd3]/20"
                            />
                        </div>

                        <InputError message={errors.email} />
                    </div>

                    <div className="grid gap-2">
                        <div className="flex items-center gap-4">
                            <Label
                                htmlFor="password"
                                className="text-sm font-medium text-[#344054]"
                            >
                                Password
                            </Label>

                            {canResetPassword && (
                                <TextLink
                                    href={route('password.request')}
                                    className="ml-auto text-sm font-medium text-[#175cd3]"
                                    tabIndex={5}
                                >
                                    Forgot password?
                                </TextLink>
                            )}
                        </div>

                        <div className="relative">
                            <LockKeyhole
                                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-[#98a2b3]"
                                aria-hidden="true"
                            />

                            <Input
                                id="password"
                                type="password"
                                required
                                tabIndex={2}
                                autoComplete="current-password"
                                value={data.password}
                                onChange={(e) =>
                                    setData('password', e.target.value)
                                }
                                placeholder="Enter your password"
                                className="h-11 rounded-md border-[#d0d5dd] bg-white pl-10 text-[#101828] shadow-xs focus-visible:border-[#175cd3] focus-visible:ring-[#175cd3]/20"
                            />

                            <Eye
                                className="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-[#98a2b3]"
                                aria-hidden="true"
                            />
                        </div>

                        <InputError message={errors.password} />
                    </div>

                    <div className="flex items-center gap-3">
                        <Checkbox
                            id="remember"
                            name="remember"
                            tabIndex={3}
                            checked={data.remember}
                            onCheckedChange={(checked) =>
                                setData('remember', checked === true)
                            }
                            className="border-[#98a2b3] data-[state=checked]:border-[#0b6b4f] data-[state=checked]:bg-[#0b6b4f]"
                        />

                        <Label
                            htmlFor="remember"
                            className="text-sm text-[#475467]"
                        >
                            Keep me signed in
                        </Label>
                    </div>

                    <Button
                        type="submit"
                        className="mt-2 h-11 w-full rounded-md bg-[#101828] text-sm font-semibold text-white hover:bg-[#344054]"
                        tabIndex={4}
                        disabled={processing}
                    >
                        {processing && (
                            <LoaderCircle className="h-4 w-4 animate-spin" />
                        )}

                            {loginType === 'farmer' ? 'Sign in as farmer' : 'Sign in as staff'}

                        {!processing && (
                            <ArrowRight
                                className="size-4"
                                aria-hidden="true"
                            />
                        )}
                    </Button>
                </div>
            </form>

            {loginType === 'farmer' && (
                <p className="mt-5 text-center text-sm text-[#667085]">
                    New farmer? <Link href={route('farmer-register')} className="font-semibold text-[#175cd3] hover:underline">Create an account</Link>
                </p>
            )}

            {demoAccounts.filter((account) => loginType === 'farmer' ? account.role === 'farmer' : account.role !== 'farmer').length > 0 && (
                <div className="mt-7 border-t border-[#eaecf0] pt-5">
                    <p className="text-xs font-semibold tracking-[0.12em] text-[#98a2b3] uppercase">Development quick access</p>
                    <div className="mt-3 grid gap-2 sm:grid-cols-2">
                        {demoAccounts.filter((account) => loginType === 'farmer' ? account.role === 'farmer' : account.role !== 'farmer').map((account) => (
                            <button
                                key={account.email}
                                type="button"
                                disabled={processing}
                                onClick={() => signInAs(account)}
                                className="flex h-9 items-center justify-between rounded-md border border-[#d0d5dd] bg-white px-3 text-left text-xs font-medium text-[#475467] hover:border-[#175cd3] hover:text-[#175cd3] disabled:opacity-50"
                            >
                                {account.label}
                                <ArrowRight className="size-3.5" />
                            </button>
                        ))}
                    </div>
                </div>
            )}

            {status && (
                <div className="mt-5 text-center text-sm font-medium text-[#0b6b4f]">
                    {status}
                </div>
            )}
        </AuthLayout>
    );
}
