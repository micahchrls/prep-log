import {
    CalendarCheck,
    ChartLine,
    Dumbbell,
    MessageCircle,
    Ruler,
} from 'lucide-react';
import { body, coach, dashboard, lifts, trends } from '@/routes';
import type { NavItem } from '@/types';

/** The five main screens, in the order both navigations show them. */
export const mainNavItems: NavItem[] = [
    { title: 'Today', href: dashboard(), icon: CalendarCheck },
    { title: 'Trends', href: trends(), icon: ChartLine },
    { title: 'Lifts', href: lifts(), icon: Dumbbell },
    { title: 'Body', href: body(), icon: Ruler },
    { title: 'Coach', href: coach(), icon: MessageCircle },
];
