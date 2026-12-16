<script setup lang="ts">
import { Head, setLayoutProps, usePage } from '@inertiajs/vue3';
import { UserPlus } from '@lucide/vue';
import { ref, watchEffect } from 'vue';
import CreateUserDialog from '@/components/admins/CreateUserDialog.vue';
import RoleIcon from '@/components/admins/RoleIcon.vue';
import UserActions from '@/components/admins/UserActions.vue';
import Heading from '@/components/Heading.vue';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useInitials } from '@/composables/useInitials';
import { useTrans } from '@/composables/useTrans';
import { index } from '@/routes/admins';
import type { Admin, UserRole } from '@/types';

defineProps<{
    admins: Admin[];
    /** The roles a new account may get. */
    roles: UserRole[];
}>();

const page = usePage();
const { t } = useTrans();
const { getInitials } = useInitials();

watchEffect(() => {
    setLayoutProps({
        breadcrumbs: [{ title: t('admins.title'), href: index() }],
    });
});

const creating = ref(false);
</script>

<template>
    <Head :title="t('admins.title')" />

    <div class="flex w-full max-w-5xl flex-1 flex-col gap-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                class="mb-0!"
                :title="t('admins.title')"
                :description="t('admins.description')"
            />
            <Button data-test="add-user-button" @click="creating = true">
                <UserPlus aria-hidden="true" />
                {{ t('admins.add') }}
            </Button>
        </div>

        <ul class="divide-y rounded-xl border bg-card">
            <li
                v-for="admin in admins"
                :key="admin.id"
                class="flex flex-wrap items-center gap-x-4 gap-y-3 p-4"
            >
                <div
                    class="flex min-w-0 flex-1 basis-64 items-center gap-3"
                    :class="admin.is_active ? '' : 'opacity-60'"
                >
                    <Avatar class="size-10">
                        <AvatarFallback class="text-sm font-medium">{{
                            getInitials(admin.name)
                        }}</AvatarFallback>
                    </Avatar>
                    <div class="min-w-0">
                        <p class="flex items-center gap-2 font-medium">
                            <span class="truncate">{{ admin.name }}</span>
                            <Badge
                                v-if="admin.id === page.props.auth.user.id"
                                variant="secondary"
                                >{{ t('admins.you') }}</Badge
                            >
                        </p>
                        <p class="truncate text-sm text-muted-foreground">
                            {{ admin.email }}
                        </p>
                    </div>
                </div>

                <p
                    class="flex items-center gap-2 text-sm sm:w-48"
                    :title="t(`admins.role_hints.${admin.role}`)"
                >
                    <RoleIcon
                        :role="admin.role"
                        class="size-4 shrink-0 text-muted-foreground"
                    />
                    {{ t(`admins.roles.${admin.role}`) }}
                </p>

                <p
                    class="flex items-center gap-2 text-sm sm:w-36"
                    :class="admin.is_active ? '' : 'text-destructive'"
                >
                    <span
                        class="size-2 shrink-0 rounded-full"
                        :class="
                            admin.is_active
                                ? 'bg-emerald-500'
                                : 'bg-destructive'
                        "
                        aria-hidden="true"
                    />
                    {{
                        t(admin.is_active ? 'admins.active' : 'admins.inactive')
                    }}
                </p>

                <div
                    class="flex sm:w-48 sm:justify-end"
                    :class="admin.can_manage ? '' : 'max-sm:hidden'"
                >
                    <UserActions v-if="admin.can_manage" :admin="admin" />
                </div>
            </li>

            <li
                v-if="admins.length === 1"
                class="p-6 text-center text-sm text-muted-foreground"
            >
                {{ t('admins.only_you') }}
            </li>
        </ul>

        <section class="space-y-3" aria-labelledby="roles-title">
            <h3 id="roles-title" class="font-medium">
                {{ t('admins.roles_title') }}
            </h3>
            <dl class="grid gap-3 sm:grid-cols-2">
                <div
                    v-for="role in [...roles, 'super_admin'] as UserRole[]"
                    :key="role"
                    class="rounded-xl border p-4 text-sm"
                >
                    <dt class="flex items-center gap-2 font-medium">
                        <RoleIcon :role="role" class="size-4 text-primary" />
                        {{ t(`admins.roles.${role}`) }}
                    </dt>
                    <dd class="mt-1.5 leading-relaxed text-muted-foreground">
                        {{ t(`admins.role_hints.${role}`) }}
                    </dd>
                </div>
            </dl>
        </section>

        <CreateUserDialog v-model:open="creating" :roles="roles" />
    </div>
</template>
