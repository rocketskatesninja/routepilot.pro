<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * The one settings area: every settings page sits beside the same list of
 * links. A company admin gets the company's settings first, then their own;
 * everyone else just their own.
 */

// SSR-safe + reactive: Inertia provides the current URL in the page object
// (window is undefined during server render).
const page = usePage<SharedData>();
const currentPath = computed(() => page.url.split('?')[0]);
const role = computed(() => (page.props.auth?.role as string) ?? '');

const groups = computed<{ label?: string; items: NavItem[] }[]>(() => {
    const own: NavItem[] = [
        { title: 'Your profile', href: '/settings/profile' },
        { title: 'Password', href: '/settings/password' },
        // 2FA enrollment is staff-only (super_admin / tenant_admin / agent).
        ...(role.value !== 'customer' ? [{ title: 'Two-factor', href: '/settings/two-factor' }] : []),
        { title: 'Appearance', href: '/settings/appearance' },
        { title: 'Notifications', href: '/settings/notifications' },
        // Customers choose which optional emails they get.
        ...(role.value === 'customer' ? [{ title: 'Emails', href: '/settings/emails' }] : []),
    ];
    return role.value === 'tenant_admin'
        ? [
              {
                  label: 'Company',
                  items: [
                      { title: 'Company', href: '/company' },
                      { title: 'Subscription', href: '/billing' },
                  ],
              },
              { label: 'You', items: own },
          ]
        : [{ items: own }];
});
</script>

<template>
    <div class="px-4 py-6">
        <div class="flex flex-col lg:flex-row lg:space-x-12">
            <aside class="w-full max-w-xl lg:w-48">
                <!-- A row of links while the settings sit below them (wrapping on a phone), a list on the left once there's room. -->
                <nav class="flex flex-wrap gap-1 lg:flex-col">
                    <template v-for="group in groups" :key="group.label ?? 'own'">
                        <p v-if="group.label" class="text-muted-foreground hidden px-3 pt-3 pb-1 text-xs font-medium first:pt-0 lg:block">
                            {{ group.label }}
                        </p>
                        <Button
                            v-for="item in group.items"
                            :key="item.href"
                            variant="ghost"
                            :class="['lg:w-full lg:justify-start', { 'bg-muted': currentPath === item.href }]"
                            as-child
                        >
                            <Link :href="item.href">
                                {{ item.title }}
                            </Link>
                        </Button>
                    </template>
                </nav>
            </aside>

            <Separator class="my-6 lg:hidden" />

            <div class="flex-1 md:max-w-2xl">
                <section class="space-y-12">
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>
