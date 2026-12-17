<template>
    <span class="glowing-button">
        <slot />
    </span>
</template>

<style scoped>
.glowing-button {
    position: relative;
    isolation: isolate;
    display: inline-flex;
}

.glowing-button::before {
    content: '';
    position: absolute;
    inset: -0.35rem;
    z-index: -1;
    border-radius: 9999px;
    background: linear-gradient(90deg, #6a50b1, #c6baea, #8f78d6, #c6baea, #6a50b1);
    background-size: 300% 100%;
    filter: blur(14px);
    opacity: 0.75;
    animation:
        glow-flow 12s linear infinite,
        glow-breathe 6s ease-in-out infinite alternate;
}

.glowing-button > :deep(*) {
    transition: transform 0.25s ease;
}

.glowing-button:hover > :deep(*) {
    transform: translateY(-2px) scale(1.03);
}

@keyframes glow-flow {
    from {
        background-position: 0% 50%;
    }
    to {
        background-position: 300% 50%;
    }
}

@keyframes glow-breathe {
    from {
        opacity: 0.55;
        transform: scale(0.97);
    }
    to {
        opacity: 0.9;
        transform: scale(1.06);
    }
}

@media (prefers-reduced-motion: reduce) {
    .glowing-button::before {
        animation: none;
    }

    .glowing-button > :deep(*) {
        transition: none;
    }
}
</style>
