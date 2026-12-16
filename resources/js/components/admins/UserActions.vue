<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { LockKeyhole, LockKeyholeOpen, Trash2 } from '@lucide/vue';
import AdminController from '@/actions/App/Http/Controllers/AdminController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { useTrans } from '@/composables/useTrans';
import type { Admin } from '@/types';

/** Closing or opening the sign-in of a user, and deleting them. */
defineProps<{
    admin: Admin;
}>();

const { t } = useTrans();
</script>

<template>
    <div class="flex items-center gap-1">
        <Form
            v-bind="AdminController.toggleStatus.form(admin.id)"
            :options="{ preserveScroll: true }"
            v-slot="{ processing }"
        >
            <Button
                type="submit"
                variant="outline"
                size="sm"
                :disabled="processing"
                :aria-label="`${t(admin.is_active ? 'admins.deactivate' : 'admins.activate')}: ${admin.name}`"
            >
                <component
                    :is="admin.is_active ? LockKeyhole : LockKeyholeOpen"
                    aria-hidden="true"
                />
                {{
                    t(admin.is_active ? 'admins.deactivate' : 'admins.activate')
                }}
            </Button>
        </Form>

        <Dialog>
            <DialogTrigger as-child>
                <Button
                    variant="ghost"
                    size="icon"
                    class="size-8 text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                    :title="t('admins.delete')"
                    :aria-label="`${t('admins.delete')}: ${admin.name}`"
                >
                    <Trash2 aria-hidden="true" />
                </Button>
            </DialogTrigger>
            <DialogContent>
                <Form
                    v-bind="AdminController.destroy.form(admin.id)"
                    :options="{ preserveScroll: true }"
                    class="space-y-6"
                    v-slot="{ processing }"
                >
                    <DialogHeader class="space-y-3">
                        <DialogTitle class="pr-6">{{
                            t('admins.delete_title', { name: admin.name })
                        }}</DialogTitle>
                        <DialogDescription>
                            {{ t('admins.delete_description') }}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button type="button" variant="outline">{{
                                t('admins.cancel')
                            }}</Button>
                        </DialogClose>
                        <Button
                            type="submit"
                            variant="destructive"
                            :disabled="processing"
                        >
                            {{ t('admins.delete') }}
                        </Button>
                    </DialogFooter>
                </Form>
            </DialogContent>
        </Dialog>
    </div>
</template>
