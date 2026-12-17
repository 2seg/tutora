<script lang="ts" setup>
import { Send, ShieldCheck } from '@lucide/vue';
import { trans } from 'laravel-vue-i18n';
import { computed, reactive, ref } from 'vue';
import GlowingButton from '@/components/public/GlowingButton.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

defineProps<{
    teacherFirstName: string;
}>();

type Field = 'name' | 'email' | 'message';

const messageMinLength = 10;

const values = reactive<Record<Field, string>>({ name: '', email: '', message: '' });
const errors = reactive<Partial<Record<Field, string>>>({});
const isUnavailableNoticeVisible = ref(false);

const validators: Record<Field, (value: string) => boolean> = {
    name: (value) => value.trim().length > 0,
    email: (value) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value.trim()),
    message: (value) => value.trim().length >= messageMinLength,
};

const errorMessages = computed<Record<Field, string>>(() => ({
    name: trans('teacher.contact.errors.name'),
    email: trans('teacher.contact.errors.email'),
    message: trans('teacher.contact.errors.message', { min: String(messageMinLength) }),
}));

function validate(field: Field): boolean {
    const isValid = validators[field](values[field]);
    errors[field] = isValid ? undefined : errorMessages.value[field];

    return isValid;
}

function submit(): void {
    const fields: Field[] = ['name', 'email', 'message'];
    const areAllValid = fields.map(validate).every(Boolean);
    isUnavailableNoticeVisible.value = areAllValid;
}
</script>

<template>
    <form
        class="contact-form grid gap-5 rounded-3xl bg-card p-6 ring-1 ring-primary/10 sm:grid-cols-2 sm:p-8"
        novalidate
        @submit.prevent="submit"
    >
        <div class="flex flex-col gap-2">
            <Label for="contact-name">{{ $t('teacher.contact.name') }}</Label>
            <Input
                id="contact-name"
                v-model="values.name"
                :aria-invalid="!!errors.name"
                autocomplete="name"
                class="h-11 rounded-xl bg-background"
                @blur="validate('name')"
            />
            <p class="min-h-4 text-xs text-destructive">{{ errors.name }}</p>
        </div>
        <div class="flex flex-col gap-2">
            <Label for="contact-email">{{ $t('teacher.contact.email') }}</Label>
            <Input
                id="contact-email"
                v-model="values.email"
                :aria-invalid="!!errors.email"
                autocomplete="email"
                class="h-11 rounded-xl bg-background"
                type="email"
                @blur="validate('email')"
            />
            <p class="min-h-4 text-xs text-destructive">{{ errors.email }}</p>
        </div>
        <div class="flex flex-col gap-2 sm:col-span-2">
            <Label for="contact-message">{{ $t('teacher.contact.message') }}</Label>
            <Textarea
                id="contact-message"
                v-model="values.message"
                :aria-invalid="!!errors.message"
                :placeholder="$t('teacher.contact.message_placeholder', { name: teacherFirstName })"
                class="min-h-36 rounded-xl bg-background"
                @blur="validate('message')"
            />
            <p class="min-h-4 text-xs text-destructive">{{ errors.message }}</p>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-4 sm:col-span-2">
            <span class="inline-flex items-center gap-1.5 text-xs text-muted-foreground">
                <ShieldCheck class="size-4 text-primary" />
                {{ $t('teacher.contact.protected') }}
            </span>
            <GlowingButton>
                <Button class="h-11 rounded-full px-7 text-base" size="lg" type="submit">
                    {{ $t('teacher.contact.submit') }}
                    <Send />
                </Button>
            </GlowingButton>
        </div>
        <Transition name="notice">
            <p
                v-if="isUnavailableNoticeVisible"
                aria-live="polite"
                class="rounded-xl bg-secondary px-4 py-3 text-sm text-secondary-foreground sm:col-span-2"
            >
                {{ $t('teacher.contact.unavailable') }}
            </p>
        </Transition>
    </form>
</template>

<style scoped>
.contact-form {
    box-shadow: 0 30px 60px -40px rgb(106 80 177 / 0.5);
}

.notice-enter-active {
    transition:
        opacity 0.3s ease,
        transform 0.3s ease;
}

.notice-enter-from {
    opacity: 0;
    transform: translateY(0.5rem);
}

@media (prefers-reduced-motion: reduce) {
    .notice-enter-active {
        transition: none;
    }
}
</style>
