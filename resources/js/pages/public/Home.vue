<script lang="ts" setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    CalendarDays,
    CalendarSync,
    LayoutDashboard,
    LogIn,
    MousePointerClick,
    Sparkles,
    TrendingUp,
    Users,
    Video,
} from '@lucide/vue';
import { TabsContent, TabsIndicator, TabsList, TabsRoot, TabsTrigger } from 'reka-ui';
import { ref } from 'vue';
import BackgroundBlobs from '@/components/public/BackgroundBlobs.vue';
import ChatBubbles from '@/components/public/ChatBubbles.vue';
import GlowingButton from '@/components/public/GlowingButton.vue';
import { Button } from '@/components/ui/button';
import { show as showLogin } from '@/routes/auth';
import { dashboard } from '@/routes/teacher';
import { show as showTeacher } from '@/routes/teachers';

type Role = 'teach' | 'learn';

const { teacherSlug } = defineProps<{
    teacherSlug: string | null;
}>();

const user = usePage().props.auth.user;

const selectedRole = ref<Role>('learn');

const roles: Role[] = ['teach', 'learn'];

const featuresByRole = {
    teach: [
        { key: 'students', icon: Users },
        { key: 'week', icon: CalendarDays },
        { key: 'google_calendar', icon: CalendarSync },
        { key: 'more', icon: Sparkles },
    ],
    learn: [
        { key: 'lessons', icon: Video },
        { key: 'booking', icon: MousePointerClick },
        { key: 'progress', icon: TrendingUp },
        { key: 'more', icon: Sparkles },
    ],
};
</script>

<template>
    <Head :title="$t('home.title')" />
    <TabsRoot v-model="selectedRole" class="-mx-4 overflow-x-clip px-4 sm:-mx-6 sm:px-6">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-8">
            <section class="relative isolate grid items-center gap-12 lg:grid-cols-[3fr_2fr]">
                <BackgroundBlobs />

                <div class="flex flex-col items-center gap-8 text-center lg:items-start lg:text-left">
                    <div
                        class="flex flex-wrap items-center justify-center gap-x-4 gap-y-3 font-serif text-[2.75rem] leading-tight tracking-tight sm:text-6xl lg:justify-start lg:text-7xl"
                    >
                        <h1>{{ $t('home.question') }}</h1>
                        <span class="inline-flex items-center gap-2">
                            <TabsList
                                :aria-label="$t('home.question')"
                                class="relative inline-flex rounded-full bg-[#C6BAEA]/40 p-1.5 shadow-inner"
                            >
                                <TabsIndicator class="role-indicator" />
                                <TabsTrigger
                                    v-for="role in roles"
                                    :key="role"
                                    :value="role"
                                    class="role-trigger relative z-10 cursor-pointer rounded-full px-5 pb-2 pt-1 text-primary transition-colors duration-300 hover:text-primary/70 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary data-[state=active]:text-white sm:px-7"
                                >
                                    {{ $t(`home.roles.${role}`) }}
                                </TabsTrigger>
                            </TabsList>
                            <span aria-hidden="true">?</span>
                        </span>
                    </div>

                    <Transition mode="out-in" name="tagline">
                        <p :key="selectedRole" class="max-w-xl text-lg text-primary sm:text-xl">
                            {{ $t(`home.${selectedRole}.tagline`) }}
                        </p>
                    </Transition>

                    <Transition mode="out-in" name="tagline">
                        <GlowingButton :key="selectedRole">
                            <Button
                                v-if="selectedRole === 'learn' && teacherSlug"
                                as-child
                                class="h-11 rounded-full px-7 text-base"
                                size="lg"
                            >
                                <Link :href="showTeacher(teacherSlug)">
                                    {{ $t('home.meet_your_teacher') }}
                                    <ArrowRight />
                                </Link>
                            </Button>
                            <Button v-else-if="user" as-child class="h-11 rounded-full px-7 text-base" size="lg">
                                <Link :href="dashboard()">
                                    {{ $t('home.dashboard') }}
                                    <LayoutDashboard />
                                </Link>
                            </Button>
                            <Button v-else as-child class="h-11 rounded-full px-7 text-base" size="lg">
                                <Link :href="showLogin()">
                                    {{ $t('home.login') }}
                                    <LogIn />
                                </Link>
                            </Button>
                        </GlowingButton>
                    </Transition>
                </div>

                <div class="flex justify-center">
                    <ChatBubbles />
                </div>
            </section>

            <section class="rounded-3xl bg-linear-to-br from-[#C6BAEA]/45 via-[#C6BAEA]/20 to-transparent p-6 sm:p-10">
                <TabsContent v-for="role in roles" :key="role" :value="role" class="outline-none">
                    <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        <li
                            v-for="(feature, index) in featuresByRole[role]"
                            :key="feature.key"
                            :style="{ '--feature-index': index }"
                            class="feature-card flex flex-col gap-3 rounded-2xl bg-background/85 p-6 shadow-sm ring-1 ring-primary/10 backdrop-blur transition hover:-translate-y-1 hover:shadow-lg hover:shadow-primary/15"
                        >
                            <span
                                class="flex size-11 items-center justify-center rounded-xl bg-primary/10 text-primary"
                            >
                                <component :is="feature.icon" class="size-5" />
                            </span>
                            <h2 class="font-serif text-xl text-foreground">
                                {{ $t(`home.${role}.features.${feature.key}.title`) }}
                            </h2>
                            <p class="text-sm text-muted-foreground">
                                {{ $t(`home.${role}.features.${feature.key}.description`) }}
                            </p>
                        </li>
                    </ul>
                </TabsContent>
            </section>

            <p class="text-center text-sm text-muted-foreground">{{ $t('home.google_calendar') }}</p>
        </div>
    </TabsRoot>
</template>

<style scoped>
.role-indicator {
    position: absolute;
    top: 0.375rem;
    bottom: 0.375rem;
    left: 0;
    width: var(--reka-tabs-indicator-size);
    translate: var(--reka-tabs-indicator-position) 0;
    border-radius: 9999px;
    background: #6a50b1;
    box-shadow: 0 10px 25px -10px rgb(106 80 177 / 0.8);
    transition:
        translate 0.45s cubic-bezier(0.34, 1.4, 0.64, 1),
        width 0.45s cubic-bezier(0.34, 1.4, 0.64, 1);
}

.role-trigger[data-state='active'] {
    animation: role-bounce 0.45s ease-out;
}

.feature-card {
    animation: feature-rise 0.55s cubic-bezier(0.22, 1, 0.36, 1) backwards;
    animation-delay: calc(var(--feature-index) * 90ms);
}

.tagline-enter-active,
.tagline-leave-active {
    transition:
        opacity 0.25s ease,
        transform 0.25s ease;
}

.tagline-enter-from {
    opacity: 0;
    transform: translateY(0.5rem);
}

.tagline-leave-to {
    opacity: 0;
    transform: translateY(-0.5rem);
}

@keyframes feature-rise {
    from {
        opacity: 0;
        transform: translateY(1.25rem) scale(0.97);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@keyframes role-bounce {
    0% {
        transform: scale(1);
    }
    40% {
        transform: scale(1.08);
    }
    100% {
        transform: scale(1);
    }
}

@media (prefers-reduced-motion: reduce) {
    .role-indicator,
    .tagline-enter-active,
    .tagline-leave-active {
        transition: none;
    }

    .role-trigger[data-state='active'] {
        animation: none;
    }

    .feature-card {
        animation: none;
    }
}
</style>
