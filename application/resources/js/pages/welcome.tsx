import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, Globe, ShieldCheck } from 'lucide-react';
export default function Welcome() {
    const { auth } = usePage().props;
    return (
        <>
            <Head title="Website management" />
            <main className="grid min-h-svh bg-background lg:grid-cols-[1fr_0.8fr]">
                <section className="flex flex-col justify-center gap-8 px-6 py-14 lg:px-20">
                    <div className="flex items-center gap-3 text-xl font-semibold">
                        <span className="rounded-lg bg-primary p-2 text-primary-foreground">
                            <ShieldCheck className="size-6" />
                        </span>{' '}
                        JH Site Manager
                    </div>
                    <div className="max-w-xl">
                        <h1 className="text-4xl leading-tight font-semibold tracking-tight md:text-5xl">
                            Website maintenance, organized.
                        </h1>
                        <p className="mt-4 max-w-lg text-lg leading-relaxed text-muted-foreground">
                            A private workspace for managing clients, website
                            health and maintenance.
                        </p>
                    </div>
                    <Link
                        href={auth.user ? '/dashboard' : '/login'}
                        className="inline-flex w-fit items-center gap-2 rounded-lg bg-primary px-5 py-3 text-sm font-medium text-primary-foreground"
                    >
                        {auth.user ? 'Open dashboard' : 'Sign in'}{' '}
                        <ArrowRight className="size-4" />
                    </Link>
                </section>
                <section className="hidden items-center justify-center bg-[#064e3b] p-16 text-emerald-100 lg:flex">
                    <div className="space-y-6">
                        <Globe
                            className="size-28 text-emerald-300"
                            strokeWidth={1}
                        />
                        <p className="max-w-sm text-2xl leading-relaxed font-medium">
                            Your websites. Your clients. Your data.
                        </p>
                    </div>
                </section>
            </main>
        </>
    );
}
