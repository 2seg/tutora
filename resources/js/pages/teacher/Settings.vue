<script lang="ts" setup>
import { Head } from '@inertiajs/vue3';
import GoogleCalendarCard from '@/components/settings/GoogleCalendarCard.vue';
import MainHeader from '@/components/shared/MainHeader.vue';
import type { GoogleCalendar } from '@/types/google';

defineProps<{
    isGoogleConnected: boolean;
    selectedCalendarId?: string | null;
    calendars?: GoogleCalendar[];
}>();
</script>

<template>
    <Head :title="$t('navigation.settings.label')" />
    <div class="flex flex-col gap-4">
        <MainHeader
            :description="$t('navigation.settings.subtitle')"
            :title="$t('navigation.settings.title')"
            class="-mx-2 sm:-mx-4"
        />
        <div class="grid grid-cols-1 content-start gap-4 lg:grid-cols-2 lg:gap-6">
            <GoogleCalendarCard
                :calendars="calendars"
                :is-connected="isGoogleConnected"
                :selected-calendar-id="selectedCalendarId"
            />
        </div>
    </div>
</template>
