<script lang="ts" setup>
import { Deferred, router, usePage } from '@inertiajs/vue3';
import { trans } from 'laravel-vue-i18n';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { connect, disconnect } from '@/routes/google';
import { update as updateCalendar } from '@/routes/google/calendar';
import type { GoogleCalendar } from '@/types/google';

defineProps<{
    isConnected: boolean;
    selectedCalendarId?: string | null;
    calendars?: GoogleCalendar[];
}>();

const page = usePage();
const isSavingCalendar = ref(false);

function chooseCalendar(calendarId: string) {
    router.visit(updateCalendar(), {
        data: { calendar_id: calendarId },
        preserveScroll: true,
        onStart: () => (isSavingCalendar.value = true),
        onSuccess: () => toast.success(trans('settings.google.toast.calendar_updated')),
        onFinish: () => (isSavingCalendar.value = false),
    });
}
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle>{{ $t('settings.google.title') }}</CardTitle>
            <CardDescription>{{ $t('settings.google.description') }}</CardDescription>
        </CardHeader>

        <CardContent class="flex flex-col items-start gap-4">
            <p v-if="page.props.errors.google" class="text-sm text-destructive" role="alert">
                {{ page.props.errors.google }}
            </p>

            <Button v-if="!isConnected" as-child>
                <a :href="connect.url()">{{ $t('settings.google.connect') }}</a>
            </Button>

            <template v-else>
                <Deferred data="calendars">
                    <template #fallback>
                        <p class="text-sm text-muted-foreground">{{ $t('settings.google.calendar.loading') }}</p>
                    </template>

                    <template #rescue>
                        <p class="text-sm text-destructive" role="alert">{{ $t('settings.google.connection_lost') }}</p>
                        <Button as-child>
                            <a :href="connect.url()">{{ $t('settings.google.reconnect') }}</a>
                        </Button>
                    </template>

                    <div class="flex w-full max-w-sm flex-col gap-2">
                        <Label for="google-calendar">{{ $t('settings.google.calendar.label') }}</Label>
                        <Select
                            :disabled="isSavingCalendar"
                            :model-value="selectedCalendarId"
                            @update:model-value="chooseCalendar(String($event))"
                        >
                            <SelectTrigger id="google-calendar" class="w-full">
                                <SelectValue :placeholder="$t('settings.google.calendar.placeholder')" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem v-for="calendar in calendars" :key="calendar.id" :value="calendar.id">
                                        {{ calendar.name }}
                                    </SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                </Deferred>

                <ConfirmDialog
                    :action="disconnect()"
                    :title="$t('settings.google.disconnect_confirmation')"
                    destructive
                    @success="toast.success(trans('settings.google.toast.disconnected'))"
                >
                    <Button variant="outline">{{ $t('settings.google.disconnect') }}</Button>
                </ConfirmDialog>
            </template>
        </CardContent>
    </Card>
</template>
