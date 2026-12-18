<script setup lang="ts">
import { flags } from '@/lib/flags';
import type { CountryCode } from '@/lib/flags';

/** Decorative: the country's name must stand next to it as text. */
defineProps<{
    code: CountryCode;
}>();
</script>

<template>
    <svg
        viewBox="0 0 30 20"
        class="h-3.5 w-[21px] shrink-0 rounded-[3px] ring-1 ring-foreground/20"
        aria-hidden="true"
    >
        <path
            v-for="(shape, index) in flags[code]"
            :key="index"
            :d="shape.d"
            :fill="shape.fill"
        />
    </svg>
</template>
