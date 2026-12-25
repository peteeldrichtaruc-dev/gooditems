<script setup lang="ts">
import DemoBanner from '@/Components/DemoBanner.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import LoadingOverlay from '@/Components/LoadingOverlay.vue';
import SearchForm from '@/Components/SearchForm.vue';
import StorefrontMenu, { type MainLink } from '@/Components/StorefrontMenu.vue';
import Toaster from '@/Components/Toaster.vue';
import Wordmark from '@/Components/Wordmark.vue';
import { logOut, signingOut } from '@/logout';
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronDown, ShoppingBasket, UserRound } from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';

/*
 * Storefront shell: slim green top bar, white header with search, cart and account;
 * aisle (category) links; page; green footer.
 * Pages that carry their own large search (the home hero) pass :header-search="false"
 * to drop the mobile header search row.
 */
withDefaults(
    defineProps<{
        headerSearch?: boolean;
        aisleNav?: boolean;
        flushFooter?: boolean;
    }>(),
    {
        headerSearch: true,
        flushFooter: false,
        aisleNav: true,
    },
);

const page = usePage();
const user = computed(() => page.props.auth.user);
const can = computed(() => page.props.auth.can);
const categories = computed(() => page.props.navCategories);

// Main links, as route names: route() is only reachable from templates during
// server rendering. "Sell" hides once the person has a store (in any state);
// the account menu then links to their seller pages or application.
const mainLinks = computed<MainLink[]>(() => [
    {
        label: 'Shop all',
        route: 'products.index',
        current: ['products.index', 'categories.show'],
    },
    { label: 'Stalls', route: 'stores.index', current: ['stores.*'] },
    ...(page.props.auth.store
        ? []
        : [
              {
                  label: `Sell on ${page.props.appName}`,
                  route: 'sell',
                  current: ['sell'],
              },
          ]),
]);

// Header basket count. It bumps once when it goes up (DESIGN.md › Motion: .bump).
const basketCount = computed(() => page.props.basket.count);
// The aisle the page is in (a subcategory counts as its aisle), for the strip.
const currentAisle = computed(
    () => (page.props as { aisle?: { slug: string } | null }).aisle?.slug,
);
const bumping = ref(false);
watch(basketCount, async (now, before) => {
    if (now <= before) return;
    bumping.value = false;
    await nextTick();
    bumping.value = true;
});
</script>

<template>
    <div class="flex min-h-screen flex-col bg-surface text-ink">
        <a
            href="#content"
            class="heading sr-only z-50 bg-brand px-4 py-3 text-xl text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4"
        >
            Skip to content
        </a>

        <DemoBanner :text="$page.props.demoBanner" />

        <div class="on-brand bg-brand py-2 text-white">
            <div
                class="mx-auto flex max-w-page items-center justify-between px-4 md:px-6"
            >
                <div class="flex items-center gap-6 text-sm font-medium">
                    <span class="hidden sm:inline"
                        >Ships within the Philippines</span
                    >
                </div>
                <nav
                    aria-label="Utility"
                    class="flex items-center gap-6 text-sm font-medium"
                >
                    <Link :href="route('sell')" class="hover:opacity-80"
                        >Sell on {{ $page.props.appName }}</Link
                    >
                    <Link
                        v-if="!user"
                        :href="route('login')"
                        class="hover:opacity-80"
                        >Log in</Link
                    >
                    <Link
                        v-if="!user"
                        :href="route('register')"
                        class="hover:opacity-80"
                        >Sign up</Link
                    >
                </nav>
            </div>
        </div>

        <header class="border-b border-line bg-surface text-ink">
            <div
                class="mx-auto flex h-20 max-w-page items-center gap-4 px-4 md:gap-8 md:px-6"
            >
                <Link
                    :href="route('home')"
                    class="shrink-0"
                    :aria-label="`${$page.props.appName} home`"
                >
                    <Wordmark />
                </Link>

                <nav aria-label="Main" class="hidden lg:block">
                    <ul class="flex items-center gap-4">
                        <li v-for="link in mainLinks" :key="link.route">
                            <Link
                                :href="route(link.route)"
                                class="flex h-11 items-center whitespace-nowrap px-2 font-semibold text-ink transition-colors hover:text-brand"
                                :class="{
                                    'text-brand': link.current.some((n) =>
                                        route().current(n),
                                    ),
                                }"
                                :aria-current="
                                    link.current.some((n) => route().current(n))
                                        ? 'page'
                                        : undefined
                                "
                                >{{ link.label }}</Link
                            >
                        </li>
                    </ul>
                </nav>

                <div v-if="headerSearch" class="hidden min-w-0 flex-1 md:block">
                    <SearchForm />
                </div>

                <nav
                    aria-label="Account and basket"
                    class="ml-auto flex shrink-0 items-center gap-2"
                    :class="{ 'md:ml-0': headerSearch }"
                >
                    <StorefrontMenu :links="mainLinks" :aisles="categories" />

                    <template v-if="user">
                        <Dropdown align="right">
                            <template #trigger>
                                <button
                                    type="button"
                                    class="flex h-11 items-center gap-2 px-2 font-semibold transition-colors hover:text-brand"
                                >
                                    <UserRound
                                        class="h-6 w-6"
                                        aria-hidden="true"
                                    />
                                    <span
                                        class="hidden max-w-40 truncate xl:inline"
                                        >{{ user.name }}</span
                                    >
                                    <span class="sr-only xl:hidden"
                                        >Account menu for {{ user.name }}</span
                                    >
                                    <ChevronDown
                                        class="hidden h-4 w-4 xl:block"
                                        aria-hidden="true"
                                    />
                                </button>
                            </template>
                            <template #content>
                                <DropdownLink
                                    v-if="can.accessAdmin"
                                    :href="route('admin.overview')"
                                    >Admin</DropdownLink
                                >
                                <DropdownLink
                                    v-if="can.accessVendor"
                                    :href="route('vendor.dashboard')"
                                    >Seller dashboard</DropdownLink
                                >
                                <DropdownLink
                                    v-else-if="can.fulfilOrders"
                                    :href="route('vendor.orders.index')"
                                    >Seller orders</DropdownLink
                                >
                                <DropdownLink
                                    v-if="
                                        !can.accessVendor &&
                                        $page.props.auth.store
                                    "
                                    :href="route('sell.application')"
                                    >Your application</DropdownLink
                                >
                                <DropdownLink :href="route('profile.edit')"
                                    >Your profile</DropdownLink
                                >
                                <DropdownLink
                                    :href="route('account.orders.index')"
                                    >Your orders</DropdownLink
                                >
                                <DropdownLink
                                    :href="route('account.addresses.index')"
                                    >Your addresses</DropdownLink
                                >
                                <DropdownLink
                                    :href="route('account.devices.index')"
                                    >Signed-in devices</DropdownLink
                                >
                                <DropdownLink
                                    :href="route('account.security.show')"
                                    >Security</DropdownLink
                                >
                                <DropdownLink
                                    :href="route('account.reviews.index')"
                                    >Your reviews</DropdownLink
                                >
                                <DropdownLink
                                    :href="route('account.problems.index')"
                                    >Problem reports</DropdownLink
                                >
                                <button
                                    type="button"
                                    class="block w-full px-4 py-2.5 text-start text-base leading-5 text-ink transition-colors hover:bg-brand-soft focus:outline-none focus-visible:bg-brand-soft"
                                    @click="logOut"
                                >
                                    Log out
                                </button>
                            </template>
                        </Dropdown>
                    </template>

                    <Link
                        :href="route('basket')"
                        class="relative flex h-11 items-center gap-2 px-2 font-semibold transition-colors hover:text-brand"
                    >
                        <ShoppingBasket class="h-6 w-6" aria-hidden="true" />
                        <span class="hidden xl:inline">Cart</span>
                        <span class="sr-only xl:hidden">Cart</span>
                        <span
                            v-if="basketCount > 0"
                            class="tnum absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-brand px-1 text-center text-[10px] font-bold text-white shadow-sm"
                            :class="{ bump: bumping }"
                            @animationend="bumping = false"
                        >
                            {{ basketCount }}<span class="sr-only"> items</span>
                        </span>
                    </Link>
                </nav>
            </div>

            <div v-if="headerSearch" class="px-4 pb-4 md:hidden">
                <SearchForm />
            </div>
        </header>

        <nav
            v-if="aisleNav && categories.length"
            aria-label="Aisles"
            class="border-b border-line bg-surface"
        >
            <ul
                class="scroll-cue mx-auto flex max-w-page overflow-x-auto px-2 md:px-4"
            >
                <li
                    v-for="category in categories"
                    :key="category.slug"
                    class="shrink-0"
                >
                    <Link
                        :href="route('categories.show', category.slug)"
                        :aria-current="
                            currentAisle === category.slug ? 'page' : undefined
                        "
                        class="block px-4 py-3 text-sm font-semibold text-ink transition-colors hover:text-brand"
                        :class="
                            currentAisle === category.slug
                                ? 'border-b-2 border-brand text-brand'
                                : ''
                        "
                    >
                        {{ category.name }}
                    </Link>
                </li>
            </ul>
        </nav>

        <main id="content" class="flex-1">
            <slot />
        </main>

        <footer
            class="on-brand bg-brand text-white"
            :class="flushFooter ? 'border-t border-brand-deep' : 'mt-16'"
        >
            <div
                class="mx-auto grid max-w-page gap-10 px-4 py-12 md:grid-cols-3 md:px-6"
            >
                <div class="space-y-3">
                    <Link
                        :href="route('home')"
                        class="inline-block"
                        :aria-label="`${$page.props.appName} home`"
                        ><Wordmark variant="sign"
                    /></Link>
                    <p class="max-w-sm leading-relaxed text-brand-mist">
                        Independent stores from around the Philippines, each
                        checked by our team before it opens. Every stall ships
                        its own orders.
                    </p>
                </div>
                <nav aria-label="Shop" class="space-y-3">
                    <h2 class="heading text-xl text-white">Shop</h2>
                    <ul class="space-y-2">
                        <li>
                            <Link
                                :href="route('products.index')"
                                class="underline-offset-4 hover:underline"
                                >Shop all</Link
                            >
                        </li>
                        <li>
                            <Link
                                :href="route('stores.index')"
                                class="underline-offset-4 hover:underline"
                                >Stalls</Link
                            >
                        </li>
                        <li v-for="category in categories" :key="category.slug">
                            <Link
                                :href="route('categories.show', category.slug)"
                                class="underline-offset-4 hover:underline"
                            >
                                {{ category.name }}
                            </Link>
                        </li>
                    </ul>
                </nav>
                <nav aria-label="Sell and account" class="space-y-3">
                    <h2 class="heading text-xl text-white">
                        Sell &amp; account
                    </h2>
                    <ul class="space-y-2">
                        <li>
                            <Link
                                :href="route('sell')"
                                class="underline-offset-4 hover:underline"
                                >Sell on {{ $page.props.appName }}</Link
                            >
                        </li>
                        <template v-if="user">
                            <li>
                                <Link
                                    :href="route('profile.edit')"
                                    class="underline-offset-4 hover:underline"
                                    >Your profile</Link
                                >
                            </li>
                            <li>
                                <Link
                                    :href="route('account.orders.index')"
                                    class="underline-offset-4 hover:underline"
                                    >Your orders</Link
                                >
                            </li>
                            <li>
                                <Link
                                    :href="route('account.addresses.index')"
                                    class="underline-offset-4 hover:underline"
                                    >Your addresses</Link
                                >
                            </li>
                            <li>
                                <Link
                                    :href="route('account.devices.index')"
                                    class="underline-offset-4 hover:underline"
                                    >Signed-in devices</Link
                                >
                            </li>
                            <li>
                                <Link
                                    :href="route('account.security.show')"
                                    class="underline-offset-4 hover:underline"
                                    >Security</Link
                                >
                            </li>
                            <li>
                                <Link
                                    :href="route('account.reviews.index')"
                                    class="underline-offset-4 hover:underline"
                                    >Your reviews</Link
                                >
                            </li>
                        </template>
                        <template v-else>
                            <li>
                                <Link
                                    :href="route('login')"
                                    class="underline-offset-4 hover:underline"
                                    >Log in</Link
                                >
                            </li>
                            <li>
                                <Link
                                    :href="route('register')"
                                    class="underline-offset-4 hover:underline"
                                    >Create an account</Link
                                >
                            </li>
                        </template>
                    </ul>
                </nav>
            </div>
            <div class="border-t border-brand-deep">
                <div
                    class="mx-auto flex max-w-page flex-col gap-3 px-4 py-4 text-sm text-brand-mist md:flex-row md:items-center md:justify-between md:px-6"
                >
                    <div class="space-y-1">
                        <p>
                            © {{ $page.props.footer.year }}
                            {{ $page.props.appName }}. All rights reserved. ·
                            Ships within the Philippines
                        </p>
                        <p v-if="$page.props.footer.credit">
                            Designed and built by
                            <a
                                v-if="$page.props.footer.credit.url"
                                :href="$page.props.footer.credit.url"
                                target="_blank"
                                rel="author noopener"
                                class="text-white underline underline-offset-4 hover:opacity-80"
                                >{{ $page.props.footer.credit.name
                                }}<span class="sr-only">
                                    (opens in a new tab)</span
                                ></a
                            >
                            <template v-else>{{
                                $page.props.footer.credit.name
                            }}</template>
                        </p>
                    </div>
                    <nav aria-label="Policies and help">
                        <ul class="flex flex-wrap gap-x-5 gap-y-2">
                            <li>
                                <Link
                                    :href="route('legal.terms')"
                                    class="underline-offset-4 hover:text-white hover:underline"
                                    >Terms</Link
                                >
                            </li>
                            <li>
                                <Link
                                    :href="route('legal.seller-terms')"
                                    class="underline-offset-4 hover:text-white hover:underline"
                                    >Seller agreement</Link
                                >
                            </li>
                            <li>
                                <Link
                                    :href="route('legal.privacy')"
                                    class="underline-offset-4 hover:text-white hover:underline"
                                    >Privacy</Link
                                >
                            </li>
                            <li>
                                <Link
                                    :href="route('legal.refunds')"
                                    class="underline-offset-4 hover:text-white hover:underline"
                                    >Returns &amp; refunds</Link
                                >
                            </li>
                            <li>
                                <a
                                    :href="`mailto:${$page.props.contact.support_email}`"
                                    class="underline-offset-4 hover:text-white hover:underline"
                                    >Help:
                                    {{ $page.props.contact.support_email }}</a
                                >
                            </li>
                        </ul>
                    </nav>
                </div>
            </div>
        </footer>

        <Toaster />
        <LoadingOverlay :show="signingOut" message="Signing you out…" />
    </div>
</template>
