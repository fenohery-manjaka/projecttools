<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { Check, ChevronDown, Search } from '@lucide/vue';
import { cn } from '@/lib/utils';

export type SearchableSelectOption = {
    value: string | number;
    label: string;
};

const props = withDefaults(
    defineProps<{
        id?: string;
        name?: string;
        modelValue?: string | number | null;
        options: SearchableSelectOption[];
        placeholder?: string;
        searchPlaceholder?: string;
        disabled?: boolean;
        required?: boolean;
        class?: string;
    }>(),
    {
        placeholder: 'Sélectionner…',
        searchPlaceholder: 'Rechercher…',
        disabled: false,
        required: false,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string | number | null];
}>();

const open = ref(false);
const search = ref('');
const searchInput = ref<HTMLInputElement | null>(null);
const root = ref<HTMLElement | null>(null);

const selected = computed(() =>
    props.options.find(
        (option) => String(option.value) === String(props.modelValue),
    ),
);
const filteredOptions = computed(() => {
    const query = search.value.trim().toLocaleLowerCase('fr');

    if (query === '') {
        return props.options;
    }

    return props.options.filter((option) =>
        option.label.toLocaleLowerCase('fr').includes(query),
    );
});

function toggle(): void {
    if (props.disabled) {
        return;
    }

    open.value = !open.value;

    if (open.value) {
        nextTick(() => searchInput.value?.focus());
    } else {
        search.value = '';
    }
}

function select(option: SearchableSelectOption): void {
    emit('update:modelValue', option.value);
    open.value = false;
    search.value = '';
}

function closeOnOutsideClick(event: MouseEvent): void {
    if (root.value && !root.value.contains(event.target as Node)) {
        open.value = false;
        search.value = '';
    }
}

onMounted(() => document.addEventListener('mousedown', closeOnOutsideClick));
onBeforeUnmount(() =>
    document.removeEventListener('mousedown', closeOnOutsideClick),
);
</script>

<template>
    <div ref="root" class="relative" :class="props.class">
        <input
            v-if="name"
            type="hidden"
            :name="name"
            :value="modelValue ?? ''"
            :required="required"
        />
        <button
            :id="id"
            type="button"
            class="control flex w-full cursor-pointer items-center justify-between gap-2 text-left disabled:cursor-not-allowed"
            :disabled="disabled"
            :aria-expanded="open"
            aria-haspopup="listbox"
            @click="toggle"
        >
            <span :class="!selected && 'text-muted-foreground'">
                {{ selected?.label ?? placeholder }}
            </span>
            <ChevronDown class="size-4 shrink-0 text-muted-foreground" />
        </button>

        <div
            v-if="open"
            class="absolute z-50 mt-1 w-full min-w-48 overflow-hidden rounded-md border border-border bg-popover p-1 text-popover-foreground shadow-md"
        >
            <div class="relative mb-1">
                <Search
                    class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                />
                <input
                    ref="searchInput"
                    v-model="search"
                    type="search"
                    :placeholder="searchPlaceholder"
                    class="h-9 w-full rounded-sm border border-input bg-background pr-2 pl-8 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                    @keydown.esc="toggle"
                />
            </div>
            <div class="max-h-60 overflow-y-auto" role="listbox">
                <button
                    v-for="option in filteredOptions"
                    :key="String(option.value)"
                    type="button"
                    role="option"
                    :aria-selected="selected?.value === option.value"
                    class="flex w-full items-center gap-2 rounded-sm px-2 py-2 text-left text-sm hover:bg-accent hover:text-accent-foreground"
                    @click="select(option)"
                >
                    <Check
                        :class="
                            cn(
                                'size-4',
                                selected?.value === option.value
                                    ? 'opacity-100'
                                    : 'opacity-0',
                            )
                        "
                    />
                    <span class="truncate">{{ option.label }}</span>
                </button>
                <p
                    v-if="filteredOptions.length === 0"
                    class="px-2 py-3 text-center text-sm text-muted-foreground"
                >
                    Aucun résultat.
                </p>
            </div>
        </div>
    </div>
</template>
