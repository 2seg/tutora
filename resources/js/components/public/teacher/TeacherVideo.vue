<script lang="ts" setup>
import { Play } from '@lucide/vue';
import { onBeforeUnmount, ref, useTemplateRef } from 'vue';

const { videoUrl } = defineProps<{
    videoUrl: string | null;
}>();

const comingSoonDisplayInMs = 1800;

const video = useTemplateRef('video');
const isPlaying = ref(false);
const isComingSoonVisible = ref(false);
let comingSoonTimeout: ReturnType<typeof setTimeout> | undefined;

function play(): void {
    if (!videoUrl) {
        showComingSoon();

        return;
    }

    isPlaying.value = true;
    video.value?.play();
}

function showComingSoon(): void {
    clearTimeout(comingSoonTimeout);
    isComingSoonVisible.value = true;
    comingSoonTimeout = setTimeout(() => (isComingSoonVisible.value = false), comingSoonDisplayInMs);
}

onBeforeUnmount(() => clearTimeout(comingSoonTimeout));
</script>

<template>
    <div
        class="video-frame relative mx-auto grid aspect-video w-full max-w-4xl place-items-center overflow-hidden rounded-2xl"
    >
        <video
            v-if="videoUrl"
            ref="video"
            :controls="isPlaying"
            :src="videoUrl"
            class="absolute inset-0 size-full object-cover"
            playsinline
            preload="metadata"
        />
        <button
            v-if="!isPlaying"
            :aria-label="$t('teacher.video.play')"
            :class="{ 'opacity-0': isComingSoonVisible }"
            class="play-button relative grid size-22 cursor-pointer place-items-center rounded-full bg-white text-primary transition duration-300 hover:scale-108 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
            type="button"
            @click="play"
        >
            <Play class="ml-1 size-8 fill-current" />
        </button>
        <Transition name="coming-soon">
            <div
                v-if="isComingSoonVisible"
                aria-live="polite"
                class="absolute inset-0 grid place-items-center bg-[#2e2160]/60 font-serif text-2xl text-white"
            >
                {{ $t('teacher.video.coming_soon') }}
            </div>
        </Transition>
    </div>
</template>

<style scoped>
.video-frame {
    background:
        radial-gradient(circle at 80% 85%, rgb(198 186 234 / 0.35), transparent 40%),
        radial-gradient(ellipse at 30% 20%, #8f78d6, #4b3690 70%);
    box-shadow: 0 40px 80px -40px rgb(106 80 177 / 0.7);
}

.play-button::before,
.play-button::after {
    content: '';
    position: absolute;
    inset: 0;
    border: 2px solid rgb(255 255 255 / 0.7);
    border-radius: 9999px;
    animation: play-ripple 7.2s ease-out infinite;
}

.play-button::after {
    animation-delay: 3.6s;
}

.coming-soon-enter-active,
.coming-soon-leave-active {
    transition: opacity 0.3s ease;
}

.coming-soon-enter-from,
.coming-soon-leave-to {
    opacity: 0;
}

@keyframes play-ripple {
    0% {
        transform: scale(1);
        opacity: 0.8;
    }
    50%,
    100% {
        transform: scale(1.8);
        opacity: 0;
    }
}

@media (prefers-reduced-motion: reduce) {
    .play-button::before,
    .play-button::after {
        animation: none;
        opacity: 0;
    }

    .coming-soon-enter-active,
    .coming-soon-leave-active {
        transition: none;
    }
}
</style>
