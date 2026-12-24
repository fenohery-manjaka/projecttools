<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { TaskFormOptions, TaskFormValues } from '@/types';

const props = defineProps<
    Omit<TaskFormOptions, 'defaults'> & {
        values: TaskFormValues;
        errors: Record<string, string | undefined>;
        requiredFields?: boolean;
        /** A team task keeps a project: "no project" is not offered. */
        requiredProject?: boolean;
    }
>();

const page = usePage();
const authUser = computed(() => page.props.auth.user);

// Project and status drive other fields: milestones and assignees come from the
// chosen project, and a "blocked" status asks for its reason.
const projectId = ref<number | string>(props.values.project_id ?? '');
const milestoneId = ref<number | string>(props.values.milestone_id ?? '');
const statusId = ref(props.values.status_id);
const priority = ref(props.values.priority);
const assigneeIds = ref<number[]>([...props.values.assignee_ids]);

const project = computed(() =>
    props.projects.find((p) => String(p.id) === String(projectId.value)),
);
const availableAssignees = computed(() => {
    if (project.value) {
        return project.value.members;
    }

    return authUser.value
        ? [{ id: authUser.value.id, name: authUser.value.name }]
        : [];
});
const isBlocked = computed(
    () =>
        props.statuses.find((s) => s.id === statusId.value)?.category ===
        'blocked',
);

watch(projectId, () => {
    const allowed = new Set(availableAssignees.value.map((m) => m.id));
    assigneeIds.value = assigneeIds.value.filter((id) => allowed.has(id));
    if (
        !project.value?.milestones.some(
            (milestone) => milestone.id === milestoneId.value,
        )
    ) {
        milestoneId.value = '';
    }
});
</script>

<template>
    <div class="grid gap-2">
        <Label for="title">Titre</Label>
        <Input
            id="title"
            name="title"
            :default-value="values.title"
            maxlength="200"
            required
        />
        <InputError :message="errors.title" />
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div class="grid gap-2">
            <Label for="project_id">Projet</Label>
            <SearchableSelect
                id="project_id"
                v-model="projectId"
                name="project_id"
                placeholder="Aucun (tâche personnelle)"
                :required="requiredProject"
                :options="[
                    ...(requiredProject
                        ? []
                        : [{ value: '', label: 'Aucun (tâche personnelle)' }]),
                    ...projects.map((project) => ({
                        value: project.id,
                        label: project.name,
                    })),
                ]"
                search-placeholder="Rechercher un projet…"
            />
            <InputError :message="errors.project_id" />
        </div>
        <div class="grid gap-2">
            <Label for="milestone_id">Jalon</Label>
            <SearchableSelect
                id="milestone_id"
                v-model="milestoneId"
                name="milestone_id"
                placeholder="Aucun"
                search-placeholder="Rechercher un jalon…"
                :options="[
                    { value: '', label: 'Aucun' },
                    ...(project?.milestones ?? []).map((milestone) => ({
                        value: milestone.id,
                        label: milestone.name,
                    })),
                ]"
            />
            <InputError :message="errors.milestone_id" />
        </div>
        <div class="grid gap-2">
            <Label for="status_id">Statut</Label>
            <SearchableSelect
                id="status_id"
                v-model="statusId"
                name="status_id"
                :options="
                    statuses.map((status) => ({
                        value: status.id,
                        label: status.name,
                    }))
                "
                search-placeholder="Rechercher un statut…"
                required
            />
            <InputError :message="errors.status_id" />
        </div>
        <div class="grid gap-2">
            <Label for="priority">Priorité</Label>
            <SearchableSelect
                id="priority"
                v-model="priority"
                name="priority"
                :options="priorities"
                search-placeholder="Rechercher une priorité…"
                required
            />
            <InputError :message="errors.priority" />
        </div>
        <div class="grid gap-2">
            <Label for="due_on">Échéance</Label>
            <Input
                id="due_on"
                name="due_on"
                type="date"
                :default-value="values.due_on ?? ''"
                :required="requiredFields"
            />
            <InputError :message="errors.due_on" />
        </div>
        <div class="grid gap-2">
            <Label for="estimate_hours">Estimation (heures)</Label>
            <Input
                id="estimate_hours"
                name="estimate_hours"
                type="number"
                min="0"
                step="0.5"
                :default-value="values.estimate_hours ?? ''"
                :required="requiredFields"
            />
            <InputError :message="errors.estimate_hours" />
        </div>
    </div>

    <fieldset class="grid gap-2">
        <legend class="mb-2 text-sm font-medium">Responsables</legend>
        <p
            v-if="availableAssignees.length === 0"
            class="text-sm text-muted-foreground"
        >
            Aucun membre dans ce projet.
        </p>
        <div v-else class="flex flex-wrap gap-x-4 gap-y-2">
            <label
                v-for="member in availableAssignees"
                :key="member.id"
                class="flex items-center gap-2 text-sm"
            >
                <input
                    v-model="assigneeIds"
                    type="checkbox"
                    name="assignee_ids[]"
                    :value="member.id"
                    class="size-4 accent-brand"
                />
                {{ member.name }}
            </label>
        </div>
        <InputError :message="errors.assignee_ids" />
    </fieldset>

    <div v-if="isBlocked" class="grid gap-2">
        <Label for="blocked_reason">Raison du blocage</Label>
        <textarea
            id="blocked_reason"
            name="blocked_reason"
            rows="2"
            class="control"
            required
            :defaultValue="values.blocked_reason ?? ''"
        />
        <InputError :message="errors.blocked_reason" />
    </div>

    <div class="grid gap-2">
        <Label for="description">Description</Label>
        <textarea
            id="description"
            name="description"
            rows="4"
            class="control"
            :defaultValue="values.description ?? ''"
        />
        <InputError :message="errors.description" />
    </div>
</template>
