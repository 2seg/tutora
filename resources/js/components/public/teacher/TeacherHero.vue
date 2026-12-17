<script lang="ts" setup>
import { ArrowRight, CirclePlay, UserRound } from '@lucide/vue';
import { trans } from 'laravel-vue-i18n';
import BackgroundBlobs from '@/components/public/BackgroundBlobs.vue';
import GlowingButton from '@/components/public/GlowingButton.vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    firstName: string;
    lastName: string;
    photoUrl: string | null;
}>();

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
                <img v-if="photoUrl" :alt="photoAlt" :src="photoUrl" class="size-full object-cover" />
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

<style scoped>
.hero-rise {
    animation: hero-rise 0.7s cubic-bezier(0.22, 1, 0.36, 1) backwards;
    animation-delay: calc(var(--rise-index) * 120ms);
}

.greeting {
    transform-origin: 70% 80%;
    animation: greeting-wave 2.4s 1.2s ease-in-out 2;
}

.first-name::after {
    content: '';
    position: absolute;
    right: 0;
    bottom: 0.04em;
    left: 0;
    z-index: -1;
    height: 0.18em;
    border-radius: 9999px;
    background: #c6baea;
    opacity: 0.7;
    transform: scaleX(0);
    transform-origin: left;
    animation: underline-grow 0.9s 0.9s cubic-bezier(0.22, 1, 0.36, 1) forwards;
}

.photo {
    border-radius: 42% 58% 55% 45% / 48% 42% 58% 52%;
    background: linear-gradient(160deg, #ddd3f5, #c6baea 55%, #a993e0);
    box-shadow: 0 30px 60px -25px rgb(106 80 177 / 0.55);
    animation: photo-morph 14s ease-in-out infinite alternate;
}

.photo-ring {
    animation: ring-spin 40s linear infinite;
}

.greeting-bubble {
    padding: 0.55rem 0.95rem;
    border-radius: 1rem;
    font-size: 0.95rem;
    line-height: 1.3;
    white-space: nowrap;
    box-shadow: 0 10px 25px -12px rgb(106 80 177 / 0.45);
    animation:
        bubble-pop 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) backwards,
        bubble-float 5s ease-in-out infinite alternate;
    animation-delay: calc(1.4s + var(--bubble-index) * 0.5s), calc(var(--bubble-index) * -2s);
}

.greeting-bubble::after {
    content: '';
    position: absolute;
    bottom: -0.55rem;
    width: 0.85rem;
    height: 0.85rem;
    background: inherit;
}

.greeting-bubble--teacher {
    background: #6a50b1;
    color: #fff;
}

.greeting-bubble--teacher::after {
    left: 1.1rem;
    clip-path: polygon(0 0, 100% 0, 0 100%);
}

.greeting-bubble--student {
    background: #c6baea;
    color: #2e2160;
}

.greeting-bubble--student::after {
    right: 1.1rem;
    clip-path: polygon(0 0, 100% 0, 100% 100%);
}

@keyframes hero-rise {
    from {
        opacity: 0;
        transform: translateY(1.25rem) scale(0.97);
    }
}

@keyframes greeting-wave {
    0%,
    60%,
    100% {
        transform: rotate(0);
    }
    10%,
    30% {
        transform: rotate(10deg);
    }
    20%,
    40% {
        transform: rotate(-6deg);
    }
    50% {
        transform: rotate(6deg);
    }
}

@keyframes underline-grow {
    to {
        transform: scaleX(1);
    }
}

@keyframes photo-morph {
    to {
        border-radius: 55% 45% 40% 60% / 55% 58% 42% 45%;
    }
}

@keyframes ring-spin {
    to {
        transform: rotate(360deg);
    }
}

@keyframes bubble-pop {
    from {
        opacity: 0;
        filter: blur(8px);
        transform: translateY(0.75rem) scale(0.8);
    }
}

@keyframes bubble-float {
    to {
        translate: 0 -0.6rem;
    }
}

@media (prefers-reduced-motion: reduce) {
    .hero-rise,
    .greeting,
    .photo,
    .photo-ring,
    .greeting-bubble {
        animation: none;
    }

    .first-name::after {
        animation: none;
        transform: none;
    }
}
</style>
