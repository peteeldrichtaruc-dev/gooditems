import { inject, provide, type InjectionKey } from 'vue';

/**
 * Design register (DESIGN.md): storefront pages are "brand", vendor and admin
 * dashboards are "product". DashboardLayout provides "product"; everything
 * else defaults to "brand". Components read it to pick their type treatment
 * (painted signs on the storefront, plain Barlow in dashboards).
 */
export type Register = 'brand' | 'product';

const registerKey: InjectionKey<Register> = Symbol('register');

export function provideRegister(register: Register): void {
    provide(registerKey, register);
}

export function useRegister(): Register {
    return inject(registerKey, 'brand');
}
