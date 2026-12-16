<script setup lang="ts">
import { BadgePercent, Briefcase, ShieldCheck, UserCog } from '@lucide/vue';
import type { UserRole } from '@/types';

defineProps<{
    role: UserRole;
}>();

const icons = {
    super_admin: ShieldCheck,
    admin: UserCog,
    chief: Briefcase,
    employee: BadgePercent,
};
</script>

<template>
    <component :is="icons[role]" aria-hidden="true" />
</template>
