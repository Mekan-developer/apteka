<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { Check, CircleCheck, Copy, RefreshCw } from '@lucide/vue';
import { useClipboard } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import RoleIcon from '@/components/admins/RoleIcon.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTrans } from '@/composables/useTrans';
import { generatePassword } from '@/lib/password';
import { login } from '@/routes';
import { store } from '@/routes/admins';
import type { UserRole } from '@/types';

const props = defineProps<{
    /** The roles a new account may get. */
    roles: UserRole[];
}>();

const open = defineModel<boolean>('open', { required: true });

const { t } = useTrans();
const page = usePage();

const form = useForm({
    name: '',
    email: '',
    password: '',
    role: props.roles[0],
});

/** What the new user signs in with. The password is shown only here: the server keeps just its hash. */
const created = ref<{ name: string; email: string; password: string } | null>(
    null,
);

// The legacy way also works when the site is opened over plain http.
const { copy, copied } = useClipboard({ legacy: true });

const loginUrl = computed(() => window.location.origin + login.url());

const credentials = computed(() =>
    created.value === null
        ? []
        : [
              { label: t('admins.login_url'), value: loginUrl.value },
              { label: t('admins.email'), value: created.value.email },
              { label: t('admins.password'), value: created.value.password },
          ],
);

function start(): void {
    created.value = null;
    form.clearErrors();
    // Not reset(): a successful submit makes the sent values the form's defaults.
    form.name = '';
    form.email = '';
    form.role = props.roles[0];
    form.password = generatePassword();
}

watch(open, (isOpen) => {
    if (isOpen) {
        start();
    }
});

function submit(): void {
    const { name, email, password } = form.data();

    // The password is visible while typed, so nobody has to type it twice.
    form.transform((data) => ({
        ...data,
        password_confirmation: data.password,
    })).post(store.url(), {
        preserveScroll: true,
        onSuccess: () => {
            created.value = { name, email, password };
        },
    });
}

function copyCredentials(): void {
    void copy(
        [
            String(page.props.name),
            ...credentials.value.map(
                ({ label, value }) => `${label}: ${value}`,
            ),
        ].join('\n'),
    );
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="max-h-[calc(100dvh-2rem)] overflow-y-auto">
            <template v-if="created">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2 pr-6">
                        <CircleCheck
                            class="size-5 shrink-0 text-primary"
                            aria-hidden="true"
                        />
                        {{ t('admins.created_title', { name: created.name }) }}
                    </DialogTitle>
                    <DialogDescription>
                        {{ t('admins.created_description') }}
                    </DialogDescription>
                </DialogHeader>

                <dl
                    class="grid gap-3 rounded-lg border bg-muted/50 p-4 text-sm"
                >
                    <div v-for="{ label, value } in credentials" :key="label">
                        <dt class="text-muted-foreground">{{ label }}</dt>
                        <dd class="font-medium break-all select-all">
                            {{ value }}
                        </dd>
                    </div>
                </dl>

                <DialogFooter class="gap-2">
                    <Button
                        variant="outline"
                        data-test="create-another-button"
                        @click="start"
                        >{{ t('admins.create_another') }}</Button
                    >
                    <Button
                        data-test="copy-credentials-button"
                        @click="copyCredentials"
                    >
                        <Check v-if="copied" aria-hidden="true" />
                        <Copy v-else aria-hidden="true" />
                        <span aria-live="polite">{{
                            t(copied ? 'admins.copied' : 'admins.copy')
                        }}</span>
                    </Button>
                </DialogFooter>
            </template>

            <form v-else class="grid gap-5" @submit.prevent="submit">
                <DialogHeader>
                    <DialogTitle>{{ t('admins.create_title') }}</DialogTitle>
                    <DialogDescription>
                        {{ t('admins.create_description') }}
                    </DialogDescription>
                </DialogHeader>

                <div class="grid gap-2">
                    <Label for="name">{{ t('admins.name') }}</Label>
                    <Input
                        id="name"
                        v-model="form.name"
                        required
                        maxlength="255"
                        autocomplete="off"
                        :placeholder="t('admins.name_placeholder')"
                        :aria-invalid="form.errors.name ? true : undefined"
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="email">{{ t('admins.email') }}</Label>
                    <Input
                        id="email"
                        v-model="form.email"
                        type="email"
                        required
                        maxlength="255"
                        autocomplete="off"
                        placeholder="email@example.com"
                        :aria-invalid="form.errors.email ? true : undefined"
                    />
                    <InputError :message="form.errors.email" />
                </div>

                <fieldset class="grid gap-2">
                    <legend class="mb-2 text-sm leading-none font-medium">
                        {{ t('admins.role') }}
                    </legend>
                    <label
                        v-for="role in roles"
                        :key="role"
                        class="flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors hover:bg-muted/50 has-checked:border-primary has-checked:bg-primary/5 has-focus-visible:ring-[3px] has-focus-visible:ring-ring/50"
                    >
                        <input
                            v-model="form.role"
                            type="radio"
                            name="role"
                            :value="role"
                            class="peer sr-only"
                        />
                        <span
                            class="grid size-9 shrink-0 place-items-center rounded-lg bg-muted text-muted-foreground peer-checked:bg-primary peer-checked:text-primary-foreground"
                        >
                            <RoleIcon :role="role" class="size-4" />
                        </span>
                        <span class="grid flex-1 gap-0.5 text-sm">
                            <span class="font-medium">{{
                                t(`admins.roles.${role}`)
                            }}</span>
                            <span class="text-muted-foreground">{{
                                t(`admins.role_hints.${role}`)
                            }}</span>
                        </span>
                        <Check
                            class="invisible size-4 shrink-0 text-primary peer-checked:visible"
                            aria-hidden="true"
                        />
                    </label>
                    <InputError :message="form.errors.role" />
                </fieldset>

                <div class="grid gap-2">
                    <Label for="password">{{ t('admins.password') }}</Label>
                    <div class="flex gap-2">
                        <Input
                            id="password"
                            v-model="form.password"
                            required
                            autocomplete="off"
                            autocapitalize="off"
                            spellcheck="false"
                            aria-describedby="password-hint"
                            :aria-invalid="
                                form.errors.password ? true : undefined
                            "
                        />
                        <Button
                            type="button"
                            variant="outline"
                            @click="form.password = generatePassword()"
                        >
                            <RefreshCw aria-hidden="true" />
                            {{ t('admins.generate') }}
                        </Button>
                    </div>
                    <p id="password-hint" class="text-sm text-muted-foreground">
                        {{ t('admins.password_hint') }}
                    </p>
                    <InputError :message="form.errors.password" />
                </div>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="outline">{{
                            t('admins.cancel')
                        }}</Button>
                    </DialogClose>
                    <Button
                        type="submit"
                        :disabled="form.processing"
                        data-test="create-admin-button"
                    >
                        <Spinner v-if="form.processing" />
                        {{ t('admins.create_button') }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
