import type { CategoryIcon } from '@/types/storefront';
import {
    Bath,
    Coffee,
    Cookie,
    Lamp,
    ShoppingBag,
    Store,
    UtensilsCrossed,
} from 'lucide-vue-next';
import type { Component } from 'vue';

/* Lucide icon for each category icon key; unknown or missing keys fall back to a stall. */
const icons: Record<CategoryIcon, Component> = {
    coffee: Coffee,
    kitchen: UtensilsCrossed,
    bag: ShoppingBag,
    bath: Bath,
    lamp: Lamp,
    snack: Cookie,
};

export const categoryIcon = (key: CategoryIcon | null | undefined): Component =>
    (key && icons[key]) || Store;
