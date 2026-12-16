<script setup lang="ts">
import { useDebounceFn } from '@vueuse/core';
import { Search } from '@lucide/vue';
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import SearchableSelect from '@/components/SearchableSelect.vue';

export type TaskFilterValues = {
    project: number | null;
    member: number | null;
    priority: string | null;
    due: string | null;
    q: string | null;
};

export type TaskFilterOptions = {
    projects: { id: number; name: string }[];
    members: { id: number; name: string }[];
    priorities: { value: string; label: string }[];
    due: { value: string; label: string }[];
};

const props = defineProps<{
    filters: TaskFilterValues;
    options: TaskFilterOptions;
    filtered: boolean;
}>();

const emit = defineEmits<{
    change: [filters: TaskFilterValues];
}>();

const search = ref(props.filters.q ?? '');

watch(
    () => props.filters.q,
    (q) => (search.value = q ?? ''),
);

function set<K extends keyof TaskFilterValues>(
    key: K,
    value: TaskFilterValues[K],
) {
    emit('change', { ...props.filters, [key]: value });
}

const searchLater = useDebounceFn(
    (q: string) => set('q', q.trim() === '' ? null : q),
    350,
);

function number(value: string): number | null {
    return value === '' ? null : Number(value);
}

function reset() {
    search.value = '';
    emit('change', {
        project: null,
        member: null,
        priority: null,
        due: null,
        q: null,
    });
}
</script>

<template>
    <div class="flex flex-wrap items-center gap-2" role="search">
        <label class="relative min-w-52 flex-1">
            <span class="sr-only">Rechercher dans les tâches</span>
            <Search
                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <input
                v-model="search"
                type="search"
                class="control w-full pl-9"
                placeholder="Rechercher…"
                @input="searchLater(search)"
            />
        </label>

        <SearchableSelect
            aria-label="Projet"
            :model-value="filters.project"
            :options="[
                { value: '', label: 'Tous les projets' },
                ...options.projects.map((project) => ({
                    value: project.id,
                    label: project.name,
                })),
            ]"
            placeholder="Tous les projets"
            search-placeholder="Rechercher un projet…"
            @update:model-value="
                set('project', number(String($event ?? '')))
            "
        />

        <SearchableSelect
            aria-label="Membre"
            :model-value="filters.member"
            :options="[
                { value: '', label: 'Tout le monde' },
                ...options.members.map((member) => ({
                    value: member.id,
                    label: member.name,
                })),
            ]"
            placeholder="Tout le monde"
            search-placeholder="Rechercher un membre…"
            @update:model-value="set('member', number(String($event ?? '')))"
        />

        <SearchableSelect
            aria-label="Priorité"
            :model-value="filters.priority"
            :options="[
                { value: '', label: 'Toutes priorités' },
                ...options.priorities,
            ]"
            placeholder="Toutes priorités"
            search-placeholder="Rechercher une priorité…"
            @update:model-value="
                set('priority', String($event ?? '') || null)
            "
        />

        <SearchableSelect
            aria-label="Échéance"
            :model-value="filters.due"
            :options="[
                { value: '', label: 'Toutes échéances' },
                ...options.due,
            ]"
            placeholder="Toutes échéances"
            search-placeholder="Rechercher une échéance…"
            @update:model-value="set('due', String($event ?? '') || null)"
        />

        <Button v-if="filtered" variant="ghost" size="sm" @click="reset"
            >Réinitialiser</Button
        >
    </div>
</template>
