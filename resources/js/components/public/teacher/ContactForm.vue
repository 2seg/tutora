<script lang="ts" setup>
import { Form } from '@inertiajs/vue3';
import { Send } from '@lucide/vue';
import GlowingButton from '@/components/public/GlowingButton.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

defineProps<{
    teacherFirstName: string;
}>();
</script>

<template>
    <Form
        #default="{ errors }"
        class="grid gap-5 rounded-3xl bg-card p-6 shadow-[0_30px_60px_-40px_rgb(106_80_177/0.5)] ring-1 ring-primary/10 sm:grid-cols-2 sm:p-8"
        method="post"
    >
        <div class="flex flex-col gap-1">
            <Label for="contact-name">{{ $t('teacher.contact.name') }}</Label>
            <Input id="contact-name" :aria-invalid="!!errors.name" autocomplete="name" name="name" type="text" />
            <p v-if="errors.name" class="text-sm text-destructive">{{ errors.name }}</p>
        </div>
        <div class="flex flex-col gap-1">
            <Label for="contact-email">{{ $t('teacher.contact.email') }}</Label>
            <Input id="contact-email" :aria-invalid="!!errors.email" autocomplete="email" name="email" type="email" />
            <p v-if="errors.email" class="text-sm text-destructive">{{ errors.email }}</p>
        </div>
        <div class="flex flex-col gap-1 sm:col-span-2">
            <Label for="contact-message">{{ $t('teacher.contact.message') }}</Label>
            <Textarea
                id="contact-message"
                :aria-invalid="!!errors.message"
                :placeholder="$t('teacher.contact.message_placeholder', { name: teacherFirstName })"
                class="min-h-36"
                name="message"
            />
            <p v-if="errors.message" class="text-sm text-destructive">{{ errors.message }}</p>
        </div>
        <div class="flex justify-end sm:col-span-2">
            <GlowingButton>
                <Button class="h-11 rounded-full px-7 text-base" disabled size="lg">
                    {{ $t('teacher.contact.submit') }}
                    <Send />
                </Button>
            </GlowingButton>
        </div>
    </Form>
</template>
