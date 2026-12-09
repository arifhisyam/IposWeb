import { BrandLogo, Button, FormField, PasswordInput, TextInput } from '@/components/common';
import { applyAppearance } from '@/lib/theme';
import { type SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { BarChart3, Boxes, Monitor, ReceiptText } from 'lucide-react';
import { useEffect, type FormEvent } from 'react';

interface LoginProps {
    status?: string;
}

const FEATURES = [
    {
        icon: Monitor,
        text: 'Kasir dengan scan barcode dan banyak metode bayar',
    },
    {
        icon: Boxes,
        text: 'Persediaan multi gudang, satuan, dan serial',
    },
    {
        icon: ReceiptText,
        text: 'Pembelian dan penjualan dengan hutang piutang',
    },
    {
        icon: BarChart3,
        text: 'Akuntansi dan laporan keuangan',
    },
];

export default function Login({ status }: LoginProps) {
    const { appearance, company } = usePage<SharedData>().props;

    useEffect(() => {
        applyAppearance(appearance);
    }, [appearance]);

    const { data, setData, post, processing, errors, reset } = useForm({
        username: '',
        password: '',
        remember: false,
    });

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        post('/login', {
            onFinish: () => reset('password'),
        });
    };

    return (
        <>
            <Head title="Masuk" />

            <div className="flex min-h-screen flex-col lg:flex-row">
                {/* Left Brand Panel */}
                <div className="hidden flex-col justify-between bg-[#0B1324] px-12 py-10 text-white lg:flex lg:w-[46%] xl:w-[44%]">
                    <div>
                        <BrandLogo />
                    </div>

                    <div className="my-auto max-w-md space-y-5 py-12">
                        {FEATURES.map((feature) => {
                            const Icon = feature.icon;
                            return (
                                <div key={feature.text} className="flex items-center gap-3.5 text-slate-300">
                                    <Icon className="h-[18px] w-[18px] shrink-0 text-slate-400" />
                                    <span className="text-[15px] leading-snug">{feature.text}</span>
                                </div>
                            );
                        })}
                    </div>

                    <div className="text-xs text-slate-400">
                        {company?.address || company?.phone ? (
                            <p className="mb-1 text-slate-300">
                                {[company?.address, company?.phone].filter(Boolean).join(' · ')}
                            </p>
                        ) : null}
                        <span className="text-slate-500">Versi 4.0</span>
                    </div>
                </div>

                {/* Right Login Form Panel */}
                <div
                    className="relative flex flex-1 flex-col justify-center bg-[#EEF2F6] bg-cover bg-center px-6 py-12 sm:px-12 dark:bg-[#090F1D]"
                    style={
                        appearance?.background_url
                            ? { backgroundImage: `url("${appearance.background_url}")` }
                            : undefined
                    }
                >
                    {appearance?.background_url ? (
                        <div
                            aria-hidden="true"
                            className="pointer-events-none absolute inset-0 bg-[#EEF2F6]/80 backdrop-blur-[1px] dark:bg-[#090F1D]/85"
                        />
                    ) : null}

                    <div className="relative z-10 mx-auto w-full max-w-[380px] rounded-2xl border border-slate-200/70 bg-white/90 p-6 shadow-xs backdrop-blur-xs sm:p-7 dark:border-slate-800 dark:bg-slate-900/90">
                        <div className="mb-8 flex justify-center lg:hidden">
                            <div className="rounded-xl bg-[#0B1324] px-4 py-2.5">
                                <BrandLogo />
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <h1 className="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Masuk</h1>
                            <p className="text-sm text-slate-500 dark:text-slate-400">
                                Gunakan akun dari administrator. Pendaftaran tidak tersedia.
                            </p>
                        </div>

                        {status ? (
                            <div className="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm text-emerald-700 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-300">
                                {status}
                            </div>
                        ) : null}

                        <form onSubmit={handleSubmit} className="mt-7 space-y-4">
                            <FormField label="Username" htmlFor="username" error={errors.username}>
                                <TextInput
                                    id="username"
                                    name="username"
                                    type="text"
                                    autoComplete="username"
                                    autoFocus
                                    placeholder="Username"
                                    value={data.username}
                                    hasError={Boolean(errors.username)}
                                    onChange={(e) => setData('username', e.target.value)}
                                />
                            </FormField>

                            <FormField label="Password" htmlFor="password" error={errors.password}>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    autoComplete="current-password"
                                    placeholder="Password"
                                    value={data.password}
                                    hasError={Boolean(errors.password)}
                                    onChange={(e) => setData('password', e.target.value)}
                                />
                            </FormField>

                            <div className="pt-2">
                                <Button type="submit" size="lg" className="w-full" loading={processing}>
                                    Masuk
                                </Button>
                            </div>
                        </form>

                        <p className="mt-5 text-xs text-slate-500 dark:text-slate-400">
                            Lupa password? Hubungi administrator atau super admin.
                        </p>
                    </div>
                </div>
            </div>
        </>
    );
}
