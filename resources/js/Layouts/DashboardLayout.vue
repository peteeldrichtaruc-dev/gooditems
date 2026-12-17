<script setup lang="ts">
import DemoBanner from '@/Components/DemoBanner.vue';
import LoadingOverlay from '@/Components/LoadingOverlay.vue';
import Toaster from '@/Components/Toaster.vue';
import Wordmark from '@/Components/Wordmark.vue';
import { provideRegister } from '@/Components/register';
import { logOut, signingOut } from '@/logout';
import type { Abilities } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Banknote,
    History,
    LayoutDashboard,
    LogOut,
    Menu,
    MessageSquareText,
    MessageSquareWarning,
    Package,
    ReceiptText,
    Settings,
    Store,
    Tags,
    Users,
    Wallet,
    X,
    type LucideIcon,
} from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';

/*
 * Dashboard shell for /admin and /vendor (product register):
 * ink sidebar on desktop, ink top bar with a menu disclosure on mobile, and a
 * plain board work area. No awning, scallops or entrance motion.
 *
 * Navigation items are filtered by the shared `auth.can` abilities, so each
 * role only sees what it can open. Add an item with `ability` when its chunk
 * ships; never filter by role.
 */
type Area = 'admin' | 'vendor';

interface NavItem {
    label: string;
    route: string;
    icon: LucideIcon;
    ability?: keyof Abilities;
    /** Route pattern that marks the item current (defaults to `route`). */
    current?: string;
    /** A shared adminCounts or vendorCounts key shown as a count beside the label. */
    count?:
        | 'pendingStores'
        | 'pendingPayouts'
        | 'escalatedProblems'
        | 'newOrders'
        | 'openProblems'
        | 'unrepliedReviews';
}

const props = defineProps<{
    area: Area;
    title: string;
}>();

const areas: Record<Area, { label: string; home: string; items: NavItem[] }> = {
    admin: {
        label: 'Admin',
        home: 'admin.overview',
        items: [
            {
                label: 'Overview',
                route: 'admin.overview',
                icon: LayoutDashboard,
            },
            {
                label: 'Stores',
                route: 'admin.stores.index',
                current: 'admin.stores.*',
                icon: Store,
                ability: 'reviewStores',
                count: 'pendingStores',
            },
            {
                label: 'Orders',
                route: 'admin.orders.index',
                current: 'admin.orders.*',
                icon: ReceiptText,
                ability: 'viewOrders',
            },
            {
                label: 'Problems',
                route: 'admin.problems.index',
                current: 'admin.problems.*',
                icon: MessageSquareWarning,
                count: 'escalatedProblems',
            },
            {
                label: 'Products',
                route: 'admin.products.index',
                current: 'admin.products.*',
                icon: Package,
            },
            {
                label: 'Reviews',
                route: 'admin.reviews.index',
                current: 'admin.reviews.*',
                icon: MessageSquareText,
            },
            {
                label: 'Moderation log',
                route: 'admin.log',
                icon: History,
            },
            {
                label: 'Users',
                route: 'admin.users.index',
                current: 'admin.users.*',
                icon: Users,
                ability: 'managePlatform',
            },
            {
                label: 'Categories',
                route: 'admin.categories.index',
                current: 'admin.categories.*',
                icon: Tags,
                ability: 'managePlatform',
            },
            {
                label: 'Payouts',
                route: 'admin.payouts.index',
                current: 'admin.payouts.*',
                icon: Banknote,
                ability: 'managePlatform',
                count: 'pendingPayouts',
            },
            {
                label: 'Settings',
                route: 'admin.settings.edit',
                current: 'admin.settings.*',
                icon: Settings,
                ability: 'managePlatform',
            },
        ],
    },
    vendor: {
        label: 'Seller',
        home: 'vendor.dashboard',
        items: [
            {
                label: 'Dashboard',
                route: 'vendor.dashboard',
                ability: 'accessVendor',
                icon: LayoutDashboard,
            },
            {
                label: 'Orders',
                route: 'vendor.orders.index',
                ability: 'fulfilOrders',
                current: 'vendor.orders.*',
                icon: ReceiptText,
                count: 'newOrders',
            },
            {
                label: 'Problems',
                route: 'vendor.problems.index',
                ability: 'fulfilOrders',
                current: 'vendor.problems.*',
                icon: MessageSquareWarning,
                count: 'openProblems',
            },
            {
                label: 'Products',
                route: 'vendor.products.index',
                ability: 'accessVendor',
                current: 'vendor.products.*',
                icon: Package,
            },
            {
                label: 'Reviews',
                route: 'vendor.reviews.index',
                ability: 'accessVendor',
                current: 'vendor.reviews.*',
                icon: MessageSquareText,
                count: 'unrepliedReviews',
            },
            {
                label: 'Earnings',
                route: 'vendor.earnings.index',
                ability: 'accessVendor',
                current: 'vendor.earnings.*',
                icon: Wallet,
            },
            {
                label: 'Store profile',
                route: 'vendor.store.edit',
                ability: 'accessVendor',
                icon: Store,
            },
        ],
    },
};

// Everything inside a dashboard uses the product register (DESIGN.md).
provideRegister('product');

const page = usePage();
const user = computed(() => page.props.auth.user);
const area = computed(() => areas[props.area]);
// A suspended store keeps only its orders: the home link goes there.
const home = computed(() =>
    props.area === 'vendor' && !page.props.auth.can.accessVendor
        ? 'vendor.orders.index'
        : area.value.home,
);
const suspended = computed(
    () => props.area === 'vendor' && !page.props.auth.can.accessVendor,
);
const navItems = computed(() =>
    area.value.items.filter(
        (item) => !item.ability || page.props.auth.can[item.ability],
    ),
);

const countFor = (item: NavItem) => {
    if (item.count === 'pendingStores')
        return page.props.adminCounts?.pendingStores ?? 0;
    if (item.count === 'pendingPayouts')
        return page.props.adminCounts?.pendingPayouts ?? 0;
    if (item.count === 'escalatedProblems')
        return page.props.adminCounts?.escalatedProblems ?? 0;
    if (item.count === 'newOrders')
        return page.props.vendorCounts?.newOrders ?? 0;
    if (item.count === 'openProblems')
        return page.props.vendorCounts?.openProblems ?? 0;
    if (item.count === 'unrepliedReviews')
        return page.props.vendorCounts?.unrepliedReviews ?? 0;
    return 0;
};

const menuOpen = ref(false);
const menuButton = ref<HTMLButtonElement | null>(null);

function closeMenu(returnFocus = false) {
    if (!menuOpen.value) return;
    menuOpen.value = false;
    if (returnFocus) nextTick(() => menuButton.value?.focus());
}

function onKeydown(event: KeyboardEvent) {
    if (event.key === 'Escape') closeMenu(true);
}

let stopNavigateListener: (() => void) | undefined;

onMounted(() => {
    document.addEventListener('keydown', onKeydown);
    stopNavigateListener = router.on('navigate', () => closeMenu());
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKeydown);
    stopNavigateListener?.();
});
</script>

<template>
    <div class="min-h-screen bg-board text-ink">
        <a
            href="#content"
            class="sr-only z-50 bg-sun px-4 py-3 font-semibold text-ink focus:not-sr-only focus:fixed focus:left-4 focus:top-4"
        >
            Skip to content
        </a>

        <DemoBanner :text="page.props.demoBanner" />

        <div class="lg:flex">
            <!-- Mobile and tablet bar -->
            <div
                class="on-ink flex h-14 items-center gap-3 bg-ink px-4 text-board lg:hidden"
            >
                <Link
                    :href="route(home)"
                    class="flex items-center gap-2"
                    :aria-label="`${$page.props.appName} ${area.label} home`"
                >
                    <Wordmark variant="compact" />
                    <span class="font-semibold">{{ area.label }}</span>
                </Link>
                <button
                    ref="menuButton"
                    type="button"
                    class="-mr-2 ml-auto flex h-11 items-center gap-2 px-2 font-semibold hover:text-sun"
                    aria-controls="dashboard-nav"
                    :aria-expanded="menuOpen"
                    @click="menuOpen = !menuOpen"
                >
                    <X v-if="menuOpen" class="h-6 w-6" aria-hidden="true" />
                    <Menu v-else class="h-6 w-6" aria-hidden="true" />
                    <span>Menu</span>
                </button>
            </div>

            <aside
                id="dashboard-nav"
                class="on-ink flex-col bg-ink text-board lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-64 lg:shrink-0"
                :class="menuOpen ? 'flex' : 'hidden'"
            >
                <Link
                    :href="route(home)"
                    class="hidden items-center gap-2 px-6 pb-6 pt-6 lg:flex"
                    :aria-label="`${$page.props.appName} ${area.label} home`"
                >
                    <Wordmark variant="compact" />
                    <span class="font-semibold">{{ area.label }}</span>
                </Link>

                <nav
                    :aria-label="area.label"
                    class="flex-1 overflow-y-auto px-3 py-3 lg:py-0"
                >
                    <ul class="space-y-1">
                        <li v-for="item in navItems" :key="item.route">
                            <Link
                                :href="route(item.route)"
                                class="flex h-11 items-center gap-3 px-3 font-semibold transition-colors duration-feedback ease-market"
                                :class="
                                    route().current(item.current ?? item.route)
                                        ? 'bg-board text-ink'
                                        : 'text-board hover:bg-tarp'
                                "
                                :aria-current="
                                    route().current(item.current ?? item.route)
                                        ? 'page'
                                        : undefined
                                "
                            >
                                <component
                                    :is="item.icon"
                                    class="h-5 w-5 shrink-0"
                                    aria-hidden="true"
                                />
                                {{ item.label }}
                                <span
                                    v-if="countFor(item) > 0"
                                    class="tnum ml-auto min-w-6 bg-sun px-1.5 text-center text-sm text-ink"
                                >
                                    {{ countFor(item)
                                    }}<span class="sr-only"> waiting</span>
                                </span>
                            </Link>
                        </li>
                    </ul>
                </nav>

                <!-- Sticks to the bottom of the screen while the demo notice pushes the
                 sidebar down, so Log out is always in view. -->
                <div
                    class="space-y-1 border-t border-board/20 bg-ink px-3 py-4 lg:sticky lg:bottom-0"
                >
                    <p v-if="user" class="px-3 pb-2 leading-snug">
                        <span class="block truncate font-semibold">{{
                            user.name
                        }}</span>
                        <span class="block truncate text-sm text-board/70">{{
                            props.area === 'vendor'
                                ? (page.props.auth.store?.name ?? '')
                                : user.role_label
                        }}</span>
                    </p>
                    <Link
                        :href="route('home')"
                        class="flex h-11 items-center gap-3 px-3 font-semibold transition-colors duration-feedback ease-market hover:bg-tarp"
                    >
                        <ArrowLeft
                            class="h-5 w-5 shrink-0"
                            aria-hidden="true"
                        />
                        Back to the shop
                    </Link>
                    <button
                        type="button"
                        class="flex h-11 w-full items-center gap-3 px-3 text-left font-semibold transition-colors duration-feedback ease-market hover:bg-tarp"
                        @click="logOut"
                    >
                        <LogOut class="h-5 w-5 shrink-0" aria-hidden="true" />
                        Log out
                    </button>
                </div>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col">
                <header
                    class="flex min-h-16 flex-wrap items-center gap-3 border-b border-board-line px-4 py-4 md:px-8"
                >
                    <h1 class="sign text-2xl">{{ title }}</h1>
                    <div v-if="$slots.actions" class="ml-auto flex gap-2">
                        <slot name="actions" />
                    </div>
                </header>

                <main id="content" class="flex-1 px-4 py-6 md:px-8 md:py-8">
                    <div
                        v-if="suspended"
                        class="mb-6 max-w-3xl border-l-4 border-ink bg-board-line/50 px-4 py-3"
                        role="note"
                    >
                        <p class="font-semibold">Your store is suspended</p>
                        <p class="text-board-muted">
                            Shoppers can’t see your products and no new orders
                            come in. You can still pack, ship or cancel the
                            orders below.
                            <Link
                                :href="route('sell.application')"
                                class="font-semibold text-ink underline underline-offset-4"
                                >Why it was suspended</Link
                            >
                        </p>
                    </div>
                    <slot />
                </main>
            </div>
        </div>

        <Toaster />
        <LoadingOverlay :show="signingOut" message="Signing you out…" />
    </div>
</template>
