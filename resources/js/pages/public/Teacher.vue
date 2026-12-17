<script lang="ts" setup>
import { Head } from '@inertiajs/vue3';
import { Heart, MessageSquare, Quote, Video } from '@lucide/vue';
import ContactForm from '@/components/public/teacher/ContactForm.vue';
import TeacherHero from '@/components/public/teacher/TeacherHero.vue';
import TeacherVideo from '@/components/public/teacher/TeacherVideo.vue';

interface TeacherProfile {
    firstName: string;
    lastName: string;
    bio: string | null;
    photoUrl: string | null;
    videoUrl: string | null;
}

const { teacher } = defineProps<{
    teacher: TeacherProfile;
}>();
</script>

<template>
    <Head :title="`${teacher.firstName} ${teacher.lastName}`" />
    <div class="-mx-4 overflow-x-clip px-4 sm:-mx-6 sm:px-6">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-16 pb-12 sm:gap-24">
            <TeacherHero :first-name="teacher.firstName" :last-name="teacher.lastName" :photo-url="teacher.photoUrl" />

            <section v-if="teacher.bio" class="scroll-reveal grid gap-10 lg:grid-cols-[2fr_3fr] lg:items-start">
                <div class="flex flex-col gap-4">
                    <span class="inline-flex items-center gap-2 text-sm font-medium text-primary">
                        <Heart class="size-4" />
                        {{ $t('teacher.about.eyebrow') }}
                    </span>
                    <h2 class="text-4xl sm:text-5xl">{{ $t('teacher.about.title') }}</h2>
                </div>
                <div class="relative rounded-3xl bg-card p-8 text-lg leading-relaxed ring-1 ring-primary/10">
                    <span
                        aria-hidden="true"
                        class="absolute -top-5 left-6 grid size-11 place-items-center rounded-2xl bg-primary text-white shadow-lg shadow-primary/40"
                    >
                        <Quote class="size-5 fill-current" />
                    </span>
                    <p class="max-w-prose whitespace-pre-line">{{ teacher.bio }}</p>
                </div>
            </section>

            <section
                id="video"
                class="scroll-reveal scroll-mt-6 rounded-3xl bg-linear-to-br from-[#C6BAEA]/45 via-[#C6BAEA]/20 to-transparent px-5 py-10 sm:p-14"
            >
                <div class="mb-8 flex flex-col items-center gap-3 text-center">
                    <span class="inline-flex items-center gap-2 text-sm font-medium text-primary">
                        <Video class="size-4" />
                        {{ $t('teacher.video.eyebrow') }}
                    </span>
                    <h2 class="text-4xl sm:text-5xl">{{ $t('teacher.video.title') }}</h2>
                    <p class="max-w-xl text-muted-foreground">{{ $t('teacher.video.description') }}</p>
                </div>
                <TeacherVideo :video-url="teacher.videoUrl" />
            </section>

            <section id="contact" class="scroll-reveal grid scroll-mt-6 gap-10 lg:grid-cols-[2fr_3fr] lg:items-center">
                <div class="flex flex-col gap-4">
                    <span class="inline-flex items-center gap-2 text-sm font-medium text-primary">
                        <MessageSquare class="size-4" />
                        {{ $t('teacher.contact.eyebrow') }}
                    </span>
                    <h2 class="text-4xl sm:text-5xl">{{ $t('teacher.contact.title') }}</h2>
                    <p class="max-w-md text-muted-foreground">{{ $t('teacher.contact.description') }}</p>
                    <div aria-hidden="true" class="mt-2 flex max-w-xs flex-col gap-4">
                        <span class="chat-bubble chat-bubble--student self-end">
                            {{ $t('teacher.contact.student_bubble') }}
                        </span>
                        <span class="chat-bubble chat-bubble--teacher self-start">
                            {{ $t('teacher.contact.teacher_bubble') }}
                        </span>
                    </div>
                </div>
                <ContactForm :teacher-first-name="teacher.firstName" />
            </section>
        </div>
    </div>
</template>

<style scoped>
.chat-bubble {
    position: relative;
    padding: 0.6rem 1rem;
    border-radius: 1rem;
    font-size: 0.95rem;
    line-height: 1.35;
    box-shadow: 0 10px 25px -12px rgb(106 80 177 / 0.45);
}

.chat-bubble::after {
    content: '';
    position: absolute;
    bottom: -0.55rem;
    width: 0.85rem;
    height: 0.85rem;
    background: inherit;
}

.chat-bubble--teacher {
    background: #6a50b1;
    color: #fff;
}

.chat-bubble--teacher::after {
    left: 1.1rem;
    clip-path: polygon(0 0, 100% 0, 0 100%);
}

.chat-bubble--student {
    background: #c6baea;
    color: #2e2160;
}

.chat-bubble--student::after {
    right: 1.1rem;
    clip-path: polygon(0 0, 100% 0, 100% 100%);
}

@supports (animation-timeline: view()) {
    .scroll-reveal {
        animation: scroll-reveal linear both;
        animation-timeline: view();
        animation-range: entry 0% entry 60%;
    }
}

@keyframes scroll-reveal {
    from {
        opacity: 0;
        transform: translateY(2rem);
    }
}

@media (prefers-reduced-motion: reduce) {
    .scroll-reveal {
        animation: none;
    }
}
</style>
