/*
 * Static, fictional sample content for the home page design shell.
 * Every store and product here is invented and is labelled as a sample in the UI.
 * Replace with Inertia props from API Resources when chunks 1–3 ship.
 */
import {
    Bath,
    Coffee,
    Cookie,
    Lamp,
    ShoppingBag,
    UtensilsCrossed,
} from 'lucide-vue-next';
import type { Component } from 'vue';

export interface SampleCategory {
    slug: string;
    name: string;
    blurb: string;
    icon: Component;
}

export interface SampleStore {
    slug: string;
    name: string;
    stall: number;
    town: string;
    sells: string;
}

export interface SampleProduct {
    slug: string;
    name: string;
    priceCents: number;
    stock: number;
    store: Pick<SampleStore, 'slug' | 'name' | 'stall'>;
    icon: Component;
    tone: 'sun' | 'tarp' | 'kraft' | 'price';
}

export const categories: SampleCategory[] = [
    {
        slug: 'coffee-pantry',
        name: 'Coffee & pantry',
        blurb: 'Beans, tablea, jams',
        icon: Coffee,
    },
    {
        slug: 'kitchen-table',
        name: 'Kitchen & table',
        blurb: 'Stoneware, wood, linen',
        icon: UtensilsCrossed,
    },
    {
        slug: 'bags-woven',
        name: 'Bags & woven goods',
        blurb: 'Bayong, totes, banig',
        icon: ShoppingBag,
    },
    {
        slug: 'bath-body',
        name: 'Bath & body',
        blurb: 'Soap, oils, balms',
        icon: Bath,
    },
    {
        slug: 'home-decor',
        name: 'Home & decor',
        blurb: 'Lamps, candles, prints',
        icon: Lamp,
    },
    {
        slug: 'snacks-pasalubong',
        name: 'Snacks & pasalubong',
        blurb: 'Pili, otap, dried mango',
        icon: Cookie,
    },
];

export const stores: SampleStore[] = [
    {
        slug: 'kape-bukid',
        name: 'Kape Bukid',
        stall: 12,
        town: 'La Trinidad, Benguet',
        sells: 'Small-lot arabica roasted every Monday',
    },
    {
        slug: 'luwad-studio',
        name: 'Luwad Studio',
        stall: 7,
        town: 'Marikina City',
        sells: 'Wheel-thrown stoneware for everyday use',
    },
    {
        slug: 'habi-lane',
        name: 'Habi Lane',
        stall: 21,
        town: 'Paoay, Ilocos Norte',
        sells: 'Inabel throws, runners and pouches',
    },
    {
        slug: 'sabon-ni-lola',
        name: 'Sabon ni Lola',
        stall: 3,
        town: 'Lipa, Batangas',
        sells: 'Cold-process soap with coconut and calamansi',
    },
];

const [kape, luwad, habi, sabon] = stores;

export const products: SampleProduct[] = [
    {
        slug: 'benguet-arabica-250g',
        name: 'Benguet arabica, medium roast, 250 g',
        priceCents: 42000,
        stock: 18,
        store: kape,
        icon: Coffee,
        tone: 'kraft',
    },
    {
        slug: 'ash-glaze-mug',
        name: 'Stoneware mug, ash glaze, 350 ml',
        priceCents: 65000,
        stock: 2,
        store: luwad,
        icon: UtensilsCrossed,
        tone: 'tarp',
    },
    {
        slug: 'inabel-table-runner',
        name: 'Inabel table runner, binakol weave',
        priceCents: 129900,
        stock: 6,
        store: habi,
        icon: ShoppingBag,
        tone: 'sun',
    },
    {
        slug: 'calamansi-soap-bar',
        name: 'Calamansi and coconut soap bar',
        priceCents: 18500,
        stock: 40,
        store: sabon,
        icon: Bath,
        tone: 'price',
    },
    {
        slug: 'tablea-pack',
        name: 'Tablea tsokolate, 10 pieces',
        priceCents: 26000,
        stock: 0,
        store: kape,
        icon: Cookie,
        tone: 'kraft',
    },
    {
        slug: 'serving-bowl-large',
        name: 'Serving bowl, speckled white, 24 cm',
        priceCents: 148000,
        stock: 4,
        store: luwad,
        icon: UtensilsCrossed,
        tone: 'tarp',
    },
    {
        slug: 'inabel-coin-pouch',
        name: 'Inabel coin pouch with zip',
        priceCents: 32000,
        stock: 25,
        store: habi,
        icon: ShoppingBag,
        tone: 'sun',
    },
    {
        slug: 'tanglad-body-oil',
        name: 'Tanglad body oil, 100 ml',
        priceCents: 39500,
        stock: 9,
        store: sabon,
        icon: Bath,
        tone: 'price',
    },
];

/* A sample basket that shows one checkout across two stores. */
export const sampleBasket = {
    groups: [
        {
            store: kape,
            items: [
                { name: 'Benguet arabica, 250 g', qty: 2, priceCents: 42000 },
            ],
            shippingCents: 12000,
        },
        {
            store: luwad,
            items: [
                { name: 'Stoneware mug, ash glaze', qty: 1, priceCents: 65000 },
            ],
            shippingCents: 15000,
        },
    ],
};
