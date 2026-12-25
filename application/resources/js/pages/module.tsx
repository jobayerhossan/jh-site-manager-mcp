import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Construction } from 'lucide-react';
export default function Module({
    module,
}: {
    module: { key: string; title: string };
}) {
    return (
        <>
            <Head title={module.title} />
            <main className="mx-auto w-full max-w-7xl space-y-6 p-4 md:p-8">
                <div>
                    <h1 className="text-3xl font-semibold tracking-tight">
                        {module.title}
                    </h1>
                </div>
                <section className="rounded-xl border bg-card p-8 text-center md:p-14">
                    <Construction className="mx-auto size-10 text-primary" />
                    <h2 className="mt-4 text-xl font-semibold">
                        This module is not available yet
                    </h2>
                    <p className="mx-auto mt-2 max-w-lg text-sm text-muted-foreground">
                        This section will be implemented and connected to real
                        workspace data in a later development phase.
                    </p>
                    <Link
                        href="/dashboard"
                        className="mt-6 inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground"
                    >
                        <ArrowLeft className="size-4" /> Back to overview
                    </Link>
                </section>
            </main>
        </>
    );
}
