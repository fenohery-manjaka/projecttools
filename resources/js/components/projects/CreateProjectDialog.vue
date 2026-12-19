<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import ProjectController from '@/actions/App/Modules/Projects/Http/Controllers/ProjectController';
import FormDialog from '@/components/FormDialog.vue';
import ProjectFields from '@/components/projects/ProjectFields.vue';
import type { ProjectFormOptions } from '@/components/projects/ProjectFields.vue';
import { Button } from '@/components/ui/button';

defineProps<{
    options?: Omit<ProjectFormOptions, 'values'> & {
        defaults: ProjectFormOptions['values'];
    };
}>();

const open = defineModel<boolean>('open', { default: false });
</script>

<template>
    <FormDialog
        v-model:open="open"
        title="Nouveau projet"
        description="Sa page s’ouvre ensuite pour ajouter membres, jalons et tâches."
        options-prop="projectForm"
        :options="options"
        v-slot="{ options: form }"
    >
        <Form
            v-bind="ProjectController.store.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <ProjectFields
                :values="form.defaults"
                :statuses="form.statuses"
                :colors="form.colors"
                :owners="form.owners"
                :errors="errors"
                required-fields
            />
            <div class="flex justify-end gap-2">
                <Button type="button" variant="outline" @click="open = false"
                    >Annuler</Button
                >
                <Button type="submit" :disabled="processing"
                    >Créer le projet</Button
                >
            </div>
        </Form>
    </FormDialog>
</template>
