<script setup lang="ts">
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import SearchableSelect from '@/components/SearchableSelect.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export type ProjectFormValues = {
    name?: string;
    description?: string | null;
    objectives?: string | null;
    status_id: number;
    owner_id: number;
    color: string;
    starts_on?: string | null;
    ends_on?: string | null;
};

export type ProjectFormOptions = {
    values: ProjectFormValues;
    statuses: { id: number; name: string }[];
    colors: string[];
    owners: { id: number; name: string }[];
};

const props = defineProps<
    ProjectFormOptions & {
        errors: Record<string, string | undefined>;
        requiredFields?: boolean;
    }
>();
const statusId = ref(props.values.status_id);
const ownerId = ref(props.values.owner_id);
</script>

<template>
    <div class="grid gap-2">
        <Label for="name">Nom</Label>
        <Input id="name" name="name" :default-value="values.name" required />
        <InputError :message="errors.name" />
    </div>

    <div class="grid gap-2">
        <Label for="description">Description</Label>
        <textarea
            id="description"
            name="description"
            rows="3"
            class="control"
            :defaultValue="values.description ?? ''"
            :required="requiredFields"
        />
        <InputError :message="errors.description" />
    </div>

    <div class="grid gap-2">
        <Label for="objectives">Objectifs (un par ligne)</Label>
        <textarea
            id="objectives"
            name="objectives"
            rows="3"
            class="control"
            :defaultValue="values.objectives ?? ''"
            :required="requiredFields"
        />
        <InputError :message="errors.objectives" />
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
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
                :required="requiredFields"
            />
            <InputError :message="errors.status_id" />
        </div>
        <div class="grid gap-2">
            <Label for="owner_id">Responsable</Label>
            <SearchableSelect
                id="owner_id"
                v-model="ownerId"
                name="owner_id"
                :options="
                    owners.map((owner) => ({
                        value: owner.id,
                        label: owner.name,
                    }))
                "
                search-placeholder="Rechercher un responsable…"
                :required="requiredFields"
            />
            <InputError :message="errors.owner_id" />
        </div>
        <div class="grid gap-2">
            <Label for="starts_on">Début</Label>
            <Input
                id="starts_on"
                name="starts_on"
                type="date"
                :default-value="values.starts_on ?? ''"
                :required="requiredFields"
            />
            <InputError :message="errors.starts_on" />
        </div>
        <div class="grid gap-2">
            <Label for="ends_on">Fin</Label>
            <Input
                id="ends_on"
                name="ends_on"
                type="date"
                :default-value="values.ends_on ?? ''"
                :required="requiredFields"
            />
            <InputError :message="errors.ends_on" />
        </div>
    </div>

    <fieldset class="grid gap-2">
        <legend class="mb-2 text-sm font-medium">Couleur</legend>
        <div class="flex flex-wrap gap-2">
            <label
                v-for="color in colors"
                :key="color"
                class="cursor-pointer"
                :title="color"
            >
                <input
                    type="radio"
                    name="color"
                    :value="color"
                    :checked="color === values.color"
                    :required="requiredFields && color === colors[0]"
                    class="peer sr-only"
                />
                <span
                    class="block size-8 rounded-full ring-offset-2 ring-offset-background peer-checked:ring-2 peer-checked:ring-foreground peer-focus-visible:ring-2 peer-focus-visible:ring-ring"
                    :style="{ backgroundColor: color }"
                />
                <span class="sr-only">{{ color }}</span>
            </label>
        </div>
        <InputError :message="errors.color" />
    </fieldset>
</template>
