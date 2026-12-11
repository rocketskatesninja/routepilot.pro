<script setup lang="ts">
import NotificationSettings from '@/components/NotificationSettings.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';

const props = defineProps<{
    types: Record<string, [string, string]>;
    preferences: Record<string, boolean>;
    pushKey: string | null;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Notification settings', href: '/settings/notifications' }];
</script>

<template>
    <Head title="Notification settings" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <SettingsLayout>
            <NotificationSettings :types="props.types" :preferences="props.preferences" :push-key="props.pushKey" />
        </SettingsLayout>
    </AppLayout>
</template>
