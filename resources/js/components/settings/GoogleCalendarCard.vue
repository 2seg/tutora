<script lang="ts" setup>
import { usePage } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { connect } from '@/routes/google';

defineProps<{
    isConnected: boolean;
}>();

const page = usePage();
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

            <Button v-else as-child>
                <a :href="connect.url()">{{ $t('settings.google.reconnect') }}</a>
            </Button>
        </CardContent>
    </Card>
</template>
