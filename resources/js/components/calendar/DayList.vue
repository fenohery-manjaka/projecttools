<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { CheckCircle2, Flag, FolderKanban } from '@lucide/vue';
import TaskScheduleController from '@/actions/App/Modules/Tasks/Http/Controllers/TaskScheduleController';

type AgendaItem = {
    date: string;
    type: 'task_due' | 'milestone' | 'project_end' | 'leave';
    label: string;
    url: string;
    color: string;
    is_late: boolean;
    is_done: boolean;
    project_name: string;
    task_id: number | null;
    can_schedule: boolean;
    leave_request_id: number | null;
    status: string | null;
    user_name: string | null;
};
defineProps<{
    days: { date: string; is_today: boolean; all_items: AgendaItem[] }[];
}>();
const emit = defineEmits<{
    selectLeave: [leaveRequestId: number];
}>();
const typeIcons = {
    task_due: CheckCircle2,
    milestone: Flag,
    project_end: FolderKanban,
    leave: FolderKanban,
};
const scheduleTask = (item: AgendaItem, event: Event) => {
    const dueOn = (event.target as HTMLInputElement).value;

    if (item.task_id !== null) {
        router.patch(
            TaskScheduleController.update.url(item.task_id),
            { due_on: dueOn || null },
            { preserveScroll: true },
        );
    }
};
const formatDay = (date: string) =>
    new Date(`${date}T00:00:00`).toLocaleDateString('fr-FR', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    });
</script>

<template>
    <div class="space-y-3">
        <section
            v-for="day in days"
            :key="day.date"
            class="rounded-2xl border border-border bg-card p-4"
            :class="day.is_today && 'ring-2 ring-primary/30'"
        >
            <h3 class="mb-3 text-sm font-semibold capitalize">
                {{ formatDay(day.date)
                }}<span
                    v-if="day.is_today"
                    class="ml-2 text-xs font-normal text-primary"
                    >Aujourd’hui</span
                >
            </h3>
            <p
                v-if="day.all_items.length === 0"
                class="text-sm text-muted-foreground"
            >
                Rien de prévu.
            </p>
            <div v-else class="space-y-2">
                <div
                    v-for="item in day.all_items"
                    :key="`${item.url}-${item.type}-${item.label}`"
                    class="flex items-center gap-2 rounded-md border-l-4 px-2 py-1 text-sm hover:bg-sunk"
                    :style="{ borderLeftColor: item.color }"
                >
                    <button
                        v-if="
                            item.type === 'leave' &&
                            item.leave_request_id !== null
                        "
                        type="button"
                        :class="[
                            'flex min-w-0 flex-1 items-center gap-2 text-left',
                            item.is_late && 'text-red-600',
                            item.is_done && 'line-through opacity-60',
                        ]"
                        @click="emit('selectLeave', item.leave_request_id)"
                    >
                        <component
                            :is="typeIcons[item.type]"
                            class="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 truncate">{{ item.label }}</span>
                        <span
                            v-if="item.status === 'pending'"
                            class="shrink-0 text-xs text-amber-700"
                            >En attente</span
                        >
                    </button>
                    <Link
                        v-else
                        :href="item.url"
                        :class="[
                            'flex min-w-0 flex-1 items-center gap-2',
                            item.is_late && 'text-red-600',
                            item.is_done && 'line-through opacity-60',
                        ]"
                    >
                        <component
                            :is="typeIcons[item.type]"
                            class="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 truncate">{{ item.label }}</span>
                        <span
                            v-if="item.status === 'pending'"
                            class="shrink-0 text-xs text-amber-700"
                            >En attente</span
                        >
                        <span v-if="item.is_late" class="sr-only"
                            >, en retard</span
                        >
                    </Link>
                    <input
                        v-if="item.can_schedule"
                        type="date"
                        :value="item.date"
                        :aria-label="`Nouvelle date pour la tâche ${item.label}`"
                        class="w-32 rounded border border-input bg-background px-1 text-xs"
                        @change="scheduleTask(item, $event)"
                    />
                </div>
            </div>
        </section>
    </div>
</template>
