<script setup lang="ts">
defineProps<{
    items: { label: string; value: string }[];
}>();
</script>

<template>
    <dl class="grid grid-cols-[repeat(auto-fit,minmax(160px,1fr))] gap-2.5">
        <div
            v-for="item in items"
            :key="item.label"
            class="rounded-[10px] border bg-card p-3.5"
        >
            <dt class="text-xs text-muted-foreground">{{ item.label }}</dt>
            <dd class="mt-1 text-[26px] leading-tight font-bold tabular-nums">
                {{ item.value }}
            </dd>
        </div>
    </dl>
</template>
