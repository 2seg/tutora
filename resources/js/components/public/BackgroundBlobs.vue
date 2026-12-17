<template>
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
        <div class="background-blob background-blob--purple" />
        <div class="background-blob background-blob--lilac" />
        <div class="background-blob background-blob--soft" />
    </div>
</template>

<style scoped>
.background-blob {
    position: absolute;
    border-radius: 9999px;
    filter: blur(64px);
    animation: blob-drift 18s ease-in-out infinite alternate;
}

.background-blob--purple {
    top: -4rem;
    left: -6rem;
    width: 22rem;
    height: 22rem;
    background: rgb(106 80 177 / 0.22);
}

.background-blob--lilac {
    right: -4rem;
    bottom: -6rem;
    width: 26rem;
    height: 26rem;
    background: rgb(198 186 234 / 0.55);
    animation-duration: 22s;
    animation-delay: -6s;
}

.background-blob--soft {
    top: 30%;
    left: 40%;
    width: 16rem;
    height: 16rem;
    background: rgb(198 186 234 / 0.35);
    animation-duration: 26s;
    animation-delay: -12s;
}

@keyframes blob-drift {
    from {
        transform: translate(0, 0) scale(1);
    }
    to {
        transform: translate(3rem, 2rem) scale(1.15);
    }
}

@media (prefers-reduced-motion: reduce) {
    .background-blob {
        animation: none;
    }
}
</style>
