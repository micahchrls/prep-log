import { usePage } from '@inertiajs/react';
import { AppContent } from '@/components/app-content';
import { AppBottomNav } from '@/components/app-bottom-nav';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { SetupPrompt } from '@/components/setup-prompt';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    // Sent by the RequireSetup middleware in place of a main screen's own data.
    const { needsSetup } = usePage().props;

    return (
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent
                variant="sidebar"
                className="min-w-0 overflow-x-clip pb-[calc(4rem+env(safe-area-inset-bottom))] md:pb-0"
            >
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                {needsSetup === true ? <SetupPrompt /> : children}
            </AppContent>
            <AppBottomNav />
        </AppShell>
    );
}
