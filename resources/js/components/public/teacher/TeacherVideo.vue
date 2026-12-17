<script lang="ts" setup>
import { Play } from '@lucide/vue';
import { onBeforeUnmount, ref, useTemplateRef } from 'vue';

const introVideoUrl = '/media/naelle-furlan-intro.mp4';
const comingSoonDisplayInMs = 1800;

const video = useTemplateRef('video');
const isPlaying = ref(false);
const isVideoMissing = ref(false);
const isComingSoonVisible = ref(false);
let comingSoonTimeout: ReturnType<typeof setTimeout> | undefined;

function play(): void {
    if (isVideoMissing.value) {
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
            v-if="!isVideoMissing"
            ref="video"
            :controls="isPlaying"
            :src="introVideoUrl"
            class="absolute inset-0 size-full object-cover"
            playsinline
            preload="metadata"
            @error="isVideoMissing = true"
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

<style scoped src="../../../../css/public/teacher-video.css"></style>
