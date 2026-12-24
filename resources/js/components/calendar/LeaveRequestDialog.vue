<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Form } from '@inertiajs/vue3';
import LeaveRequestController from '@/actions/App/Modules/Projects/Http/Controllers/LeaveRequestController';
import FormDialog from '@/components/FormDialog.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { Button } from '@/components/ui/button';

type ProjectOption = { id: number; name: string };
type LeaveRequest = {
    id: number;
    project_id: number;
    project_name: string;
    starts_on: string;
    ends_on: string;
    description: string | null;
};

const props = defineProps<{
    projects: ProjectOption[];
    request?: LeaveRequest | null;
}>();
const open = defineModel<boolean>('open', { default: false });
const initialProjectId = computed(
    () => props.request?.project_id ?? props.projects[0]?.id ?? 0,
);
const selectedProjectId = ref(initialProjectId.value);
const action = computed(() =>
    props.request
        ? LeaveRequestController.update.form(props.request.id)
        : LeaveRequestController.store.form(selectedProjectId.value),
);
watch([open, () => props.request], ([isOpen]) => {
    if (isOpen) {
        selectedProjectId.value = initialProjectId.value;
    }
});
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="request ? 'Modifier ma demande de congé' : 'Demander un congé'"
        description="Les membres de l’équipe verront les dates et le statut. Le motif n’est lu que par les personnes qui valident les congés."
        options-prop="leaveProjects"
        :options="projects"
        v-slot="{ options }"
    >
        <Form
            v-bind="action"
            class="space-y-5"
            @success="open = false"
            v-slot="{ errors, processing }"
        >
            <label v-if="!request" class="grid gap-2 text-sm font-medium">
                Équipe / projet
                <SearchableSelect
                    v-if="!request"
                    id="project"
                    name="project"
                    required
                    v-model="selectedProjectId"
                    :options="
                        options.map((project) => ({
                            value: project.id,
                            label: project.name,
                        }))
                    "
                    search-placeholder="Rechercher un projet…"
                />
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="grid gap-2 text-sm font-medium">
                    Du
                    <input
                        type="date"
                        name="starts_on"
                        required
                        :value="request?.starts_on"
                        class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                    />
                    <span
                        v-if="errors.starts_on"
                        class="text-sm text-destructive"
                        >{{ errors.starts_on }}</span
                    >
                </label>
                <label class="grid gap-2 text-sm font-medium">
                    Au
                    <input
                        type="date"
                        name="ends_on"
                        required
                        :value="request?.ends_on"
                        class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                    />
                    <span
                        v-if="errors.ends_on"
                        class="text-sm text-destructive"
                        >{{ errors.ends_on }}</span
                    >
                </label>
            </div>
            <label class="grid gap-2 text-sm font-medium">
                Motif de la demande
                <textarea
                    name="description"
                    required
                    maxlength="2000"
                    rows="4"
                    :value="request?.description"
                    class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                />
                <span
                    v-if="errors.description"
                    class="text-sm text-destructive"
                    >{{ errors.description }}</span
                >
            </label>
            <div class="flex justify-end gap-2">
                <Button type="button" variant="outline" @click="open = false"
                    >Annuler</Button
                >
                <Button
                    type="submit"
                    :disabled="processing || options.length === 0"
                >
                    {{ request ? 'Enregistrer' : 'Envoyer la demande' }}
                </Button>
            </div>
        </Form>
    </FormDialog>
</template>
