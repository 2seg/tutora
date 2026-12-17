<script lang="ts" setup>
import { ArrowRight, CirclePlay, UserRound } from '@lucide/vue';
import { trans } from 'laravel-vue-i18n';
import { ref } from 'vue';
import BackgroundBlobs from '@/components/public/BackgroundBlobs.vue';
import GlowingButton from '@/components/public/GlowingButton.vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    firstName: string;
    lastName: string;
}>();

const photoUrl = '/media/naelle-furlan.webp';
const isPhotoMissing = ref(false);

const greetings = [
    { text: 'Bonjour !', speaker: 'student', position: 'top-[6%] -left-[6%] sm:-left-[18%]' },
    {
        text: 'Hello there!',
        speaker: 'teacher',
        position: 'top-[40%] -right-[6%] sm:-right-[20%] lg:-right-[4%] xl:-right-[16%]',
    },
    { text: '¡Hola!', speaker: 'student', position: 'bottom-[8%] -left-[2%] sm:-left-[10%]' },
] as const;

const photoAlt = trans('teacher.hero.photo_alt', { name: `${props.firstName} ${props.lastName}` });
</script>

<template>
    <section class="relative isolate grid items-center gap-12 py-8 lg:grid-cols-[3fr_2fr] lg:py-16">
        <BackgroundBlobs />

        <div class="flex flex-col items-center gap-6 text-center lg:items-start lg:text-left">
            <h1 class="hero-rise text-[2.75rem] leading-tight sm:text-6xl lg:text-7xl" style="--rise-index: 0">
                <span class="greeting inline-block text-primary">{{ $t('teacher.hero.hi') }}</span>
                {{ $t('teacher.hero.i_am') }}
                <span class="first-name relative inline-block whitespace-nowrap">{{ firstName }}</span>
            </h1>
            <p class="hero-rise text-muted-foreground" style="--rise-index: 1">{{ firstName }} {{ lastName }}</p>
            <p class="hero-rise max-w-xl text-lg text-primary sm:text-xl" style="--rise-index: 2">
                {{ $t('teacher.hero.tagline') }}
            </p>
            <div class="hero-rise flex flex-wrap justify-center gap-4 lg:justify-start" style="--rise-index: 3">
                <GlowingButton>
                    <Button as-child class="h-11 rounded-full px-7 text-base" size="lg">
                        <a href="#contact">
                            {{ $t('teacher.hero.learn_together') }}
                            <ArrowRight />
                        </a>
                    </Button>
                </GlowingButton>
                <Button
                    as-child
                    class="h-11 rounded-full bg-[#C6BAEA]/40 px-7 text-base text-primary hover:bg-[#C6BAEA]/65"
                    size="lg"
                    variant="ghost"
                >
                    <a href="#video">
                        <CirclePlay />
                        {{ $t('teacher.hero.watch_intro') }}
                    </a>
                </Button>
            </div>
        </div>

        <div class="hero-rise relative mx-auto aspect-4/5 w-[min(22rem,80vw)]" style="--rise-index: 2">
            <div
                aria-hidden="true"
                class="photo-ring absolute -inset-4 rounded-full border-2 border-dashed border-primary/25"
            />
            <div class="photo absolute inset-0 grid place-items-center overflow-hidden">
                <img
                    v-if="!isPhotoMissing"
                    :alt="photoAlt"
                    :src="photoUrl"
                    class="size-full object-cover"
                    @error="isPhotoMissing = true"
                />
                <div v-else class="flex flex-col items-center gap-2 text-sm font-medium text-white/90">
                    <UserRound class="size-20 opacity-85" :stroke-width="1.2" />
                    {{ $t('teacher.hero.photo_coming_soon') }}
                </div>
            </div>
            <span
                v-for="(greeting, index) in greetings"
                :key="greeting.text"
                :class="[`greeting-bubble--${greeting.speaker}`, greeting.position]"
                :style="{ '--bubble-index': index }"
                aria-hidden="true"
                class="greeting-bubble absolute"
            >
                {{ greeting.text }}
            </span>
        </div>
    </section>
</template>

<style scoped src="../../../../css/public/teacher-hero.css"></style>
