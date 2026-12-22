<script setup lang="ts">
defineProps<{ mood: 'sleepy' | 'happy' | 'cheer' }>();

const INK = '#3b1408';
</script>

<template>
    <svg
        viewBox="0 0 100 108"
        fill="none"
        stroke-linecap="round"
        stroke-linejoin="round"
        class="animate-bob overflow-visible"
        aria-hidden="true"
    >
        <g v-if="mood === 'cheer'" stroke="#ffab1f" stroke-width="8">
            <path d="M18 72 L4 54" />
            <path d="M82 72 L96 54" />
        </g>
        <path
            d="M50 3C53 22 84 36 84 69A34 34 0 0 1 16 69C16 51 27 43 29 27C34 34 38 38 42 38C48 29 44 15 50 3Z"
            fill="#ffab1f"
        />
        <path
            d="M51 40C55 53 72 60 72 80A22 20 0 0 1 28 80C28 64 45 57 51 40Z"
            fill="#ffe08f"
        />

        <g v-if="mood === 'sleepy'" :stroke="INK" stroke-width="3.5">
            <path d="M33 70Q38 74 43 70" />
            <path d="M57 70Q62 74 67 70" />
            <path d="M46 83H54" />
        </g>
        <g v-else-if="mood === 'happy'">
            <g class="origin-center animate-blink [transform-box:fill-box]">
                <circle cx="38" cy="69" r="7" fill="#fff" />
                <circle cx="62" cy="69" r="7" fill="#fff" />
                <circle cx="39.5" cy="69" r="4" :fill="INK" />
                <circle cx="60.5" cy="69" r="4" :fill="INK" />
            </g>
            <path d="M42 82Q50 90 58 82" :stroke="INK" stroke-width="3.5" />
        </g>
        <g v-else>
            <g :stroke="INK" stroke-width="4">
                <path d="M32 71Q38 62 44 71" />
                <path d="M56 71Q62 62 68 71" />
            </g>
            <path d="M40 80H60Q59 94 50 94Q41 94 40 80Z" :fill="INK" />
            <path
                d="M45 91Q50 86 55 91Q53 94 50 94Q47 94 45 91Z"
                fill="#ff6a4d"
            />
        </g>
    </svg>
</template>
