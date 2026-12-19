<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowRight, BellRing, Check, Plus, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import LeaveRequestController from '@/actions/App/Modules/Projects/Http/Controllers/LeaveRequestController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import LeaveRequestDetailsDialog from '@/components/calendar/LeaveRequestDetailsDialog.vue';
import AgendaList from '@/components/home/AgendaList.vue';
import AttentionList from '@/components/home/AttentionList.vue';
import CreateTaskDialog from '@/components/tasks/CreateTaskDialog.vue';
import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/dates';
import { dashboard } from '@/routes';
import { index as calendarIndex } from '@/routes/calendar';
import { index as projectsIndex } from '@/routes/projects';
import { mine as myTasksIndex, show as taskShow } from '@/routes/tasks';
import type { TaskFormOptions } from '@/types';

type TaskSummary = {
    id: number;
    title: string;
    project: { id: number; name: string; color: string } | null;
    status: { name: string; category: string; tone: string };
    priority: { value: string; label: string };
    due_on: string | null;
    is_late: boolean;
};
type LeaveRequest = {
    id: number;
    project_id: number;
    project_name: string;
    user_name: string;
    starts_on: string;
    ends_on: string;
    description: string;
    status: 'pending' | 'approved' | 'rejected';
    review_note: string | null;
    annual_balance: null;
    can_review: boolean;
};

const props = defineProps<{
    today: string;
    attention: {
        severity: string;
        kind: 'blocked' | 'late';
        label: string;
        detail: string;
        url: string;
        projectName: string;
        daysLate: number | null;
        assignees: string[];
    }[];
    summary: { count: number };
    myTasks: TaskSummary[];
    myLeaveRequests: {
        id: number;
        startsOn: string;
        endsOn: string;
        status: 'pending' | 'approved' | 'rejected';
        reviewNote?: string | null;
    }[];
    leaveBalance: {
        year: number;
        allowance: number;
        approved_days: number;
        remaining_days: number;
    };
    pendingLeaveRequests: LeaveRequest[];
    pendingLeaveRequestsCount?: number;
    agenda: {
        date: string;
        type: 'task_due' | 'milestone' | 'project_end';
        label: string;
        url: string;
        projectName: string;
        isLate: boolean;
        isDone: boolean;
    }[];
    inProgressProjects: number;
    can: { createTask: boolean };
    taskForm?: TaskFormOptions;
}>();

const creatingTask = ref(false);
const pendingLeaveDialogOpen = ref(false);
const selectedPendingLeaveRequest = ref<LeaveRequest | null>(null);
const reviewingLeaveId = ref<number | null>(null);
const cancelingLeaveId = ref<number | null>(null);
const cancelLeaveId = ref<number | null>(null);
const cancelDialogOpen = computed({
    get: () => cancelLeaveId.value !== null,
    set: (open: boolean) => {
        if (!open) {
            cancelLeaveId.value = null;
        }
    },
});

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Accueil', href: dashboard() }],
    },
});

const pendingLeavesCount = computed(
    () => props.pendingLeaveRequestsCount ?? props.pendingLeaveRequests.length,
);

const fullDate = (date: string) =>
    new Date(`${date}T00:00`).toLocaleDateString('fr-FR', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    });
const leaveDayCount = (startsOn: string, endsOn: string): number => {
    const start = startsOn.split('-').map(Number);
    const end = endsOn.split('-').map(Number);
    const startTime = Date.UTC(start[0], start[1] - 1, start[2]);
    const endTime = Date.UTC(end[0], end[1] - 1, end[2]);

    return Math.floor((endTime - startTime) / 86_400_000) + 1;
};
const leaveStatusLabels = {
    pending: 'En attente de validation',
    approved: 'Validé',
    rejected: 'Refusé',
} as const;
const openPendingLeaveDetails = (leaveRequest: LeaveRequest) => {
    selectedPendingLeaveRequest.value = leaveRequest;
    pendingLeaveDialogOpen.value = true;
};
const reviewLeaveRequest = (
    leaveRequest: LeaveRequest,
    status: 'approved' | 'rejected',
) => {
    if (reviewingLeaveId.value !== null) {
        return;
    }

    router.patch(
        LeaveRequestController.review.url(leaveRequest.id),
        { status },
        {
            preserveScroll: true,
            onStart: () => {
                reviewingLeaveId.value = leaveRequest.id;
            },
            onFinish: () => {
                reviewingLeaveId.value = null;
            },
        },
    );
};
const cancelLeaveRequest = (leaveRequestId: number) => {
    if (cancelingLeaveId.value !== null) {
        return;
    }

    cancelLeaveId.value = leaveRequestId;
};
const confirmCancelLeaveRequest = () => {
    if (cancelLeaveId.value === null) {
        return;
    }

    const leaveRequestId = cancelLeaveId.value;
    cancelLeaveId.value = null;
    router.delete(LeaveRequestController.destroy.url(leaveRequestId), {
        preserveScroll: true,
        onStart: () => {
            cancelingLeaveId.value = leaveRequestId;
        },
        onFinish: () => {
            cancelingLeaveId.value = null;
        },
    });
};
</script>

<template>
    <Head title="Accueil" />

    <div class="space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-2">
                <p class="text-sm text-muted-foreground capitalize">
                    {{ fullDate(today) }}
                </p>
                <h1 class="text-2xl font-semibold tracking-tight">
                    <template v-if="summary.count > 0">
                        {{
                            `${summary.count} élément${summary.count > 1 ? 's' : ''} demand${summary.count > 1 ? 'ent' : 'e'} une intervention.`
                        }}
                    </template>
                    <template v-else-if="pendingLeavesCount > 0">
                        {{
                            `${pendingLeavesCount} demande${pendingLeavesCount > 1 ? 's' : ''} de congé en attente de validation.`
                        }}
                    </template>
                    <template v-else>Rien de bloquant aujourd’hui.</template>
                </h1>
                <p
                    v-if="summary.count > 0 && pendingLeavesCount > 0"
                    class="text-sm font-medium text-amber-700 dark:text-amber-300"
                >
                    + {{ pendingLeavesCount }} demande{{
                        pendingLeavesCount > 1 ? 's' : ''
                    }}
                    de congé à valider.
                </p>
            </div>
            <Button v-if="can.createTask" @click="creatingTask = true"
                ><Plus />Nouvelle tâche</Button
            >
        </header>

        <CreateTaskDialog
            v-if="can.createTask"
            v-model:open="creatingTask"
            :options="taskForm"
        />

        <section
            v-if="pendingLeaveRequests.length > 0"
            role="alert"
            aria-live="polite"
            class="rounded-2xl border-2 border-amber-400 bg-amber-50/90 p-5 shadow-sm dark:border-amber-700 dark:bg-amber-950/30"
        >
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span
                        class="relative mt-0.5 inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-amber-200 text-amber-900 dark:bg-amber-900 dark:text-amber-100"
                        aria-hidden="true"
                    >
                        <span
                            class="absolute inline-flex size-full animate-ping rounded-full bg-amber-400 opacity-50"
                        />
                        <BellRing class="relative size-4" />
                    </span>
                    <div>
                        <h2
                            class="text-lg font-semibold text-amber-950 dark:text-amber-100"
                        >
                            Alerte congés — Demandes à valider
                        </h2>
                        <p
                            class="text-sm text-amber-900/80 dark:text-amber-200/80"
                        >
                            Une réponse est attendue pour ces demandes de congé.
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <Link
                        :href="
                            calendarIndex({
                                query: {
                                    month: pendingLeaveRequests[0].starts_on.slice(
                                        0,
                                        7,
                                    ),
                                },
                            })
                        "
                        class="inline-flex shrink-0 items-center gap-1 text-sm font-medium text-amber-900 hover:underline dark:text-amber-200"
                        >Calendrier <ArrowRight class="size-4"
                    /></Link>
                    <span
                        class="inline-flex size-8 items-center justify-center rounded-full bg-amber-600 text-sm font-semibold text-white"
                        >{{ pendingLeavesCount }}</span
                    >
                </div>
            </div>
            <ul class="divide-y divide-amber-200 dark:divide-amber-800/70">
                <li
                    v-for="leave in pendingLeaveRequests"
                    :key="leave.id"
                    class="flex flex-col gap-3 py-3.5 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="min-w-0 space-y-1">
                        <p class="text-sm font-semibold">
                            {{ leave.user_name }} · {{ leave.project_name }}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ formatDate(leave.starts_on, 'long') }} —
                            {{ formatDate(leave.ends_on, 'long') }} ({{
                                leaveDayCount(leave.starts_on, leave.ends_on)
                            }}
                            jour{{
                                leaveDayCount(leave.starts_on, leave.ends_on) >
                                1
                                    ? 's'
                                    : ''
                            }})
                        </p>
                        <p class="line-clamp-2 text-sm text-foreground/85">
                            Motif : {{ leave.description }}
                        </p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <Button
                            size="sm"
                            :disabled="reviewingLeaveId === leave.id"
                            @click="reviewLeaveRequest(leave, 'approved')"
                            ><Check class="size-4" />Valider</Button
                        >
                        <Button
                            size="sm"
                            variant="outline"
                            class="border-red-300 text-red-700 hover:bg-red-50 dark:border-red-800 dark:text-red-300 dark:hover:bg-red-950/40"
                            :disabled="reviewingLeaveId === leave.id"
                            @click="reviewLeaveRequest(leave, 'rejected')"
                            ><X class="size-4" />Refuser</Button
                        >
                        <Button
                            size="sm"
                            variant="outline"
                            @click="openPendingLeaveDetails(leave)"
                            >Consulter</Button
                        >
                    </div>
                </li>
            </ul>
        </section>

        <section class="rounded-2xl border border-border bg-card p-5">
            <div class="mb-4 flex items-center justify-between gap-3">
                <h2 class="text-lg font-semibold">Demande une intervention</h2>
                <span class="text-sm text-muted-foreground">{{
                    summary.count
                }}</span>
            </div>
            <AttentionList :items="attention" />
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            <section
                class="min-w-0 rounded-2xl border border-border bg-card p-5"
            >
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold">Mes prochaines tâches</h2>
                    <Link
                        :href="myTasksIndex()"
                        class="inline-flex shrink-0 items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                        >Tout voir <ArrowRight class="size-4"
                    /></Link>
                </div>
                <p v-if="myTasks.length === 0" class="empty-state">
                    Rien à signaler.
                </p>
                <ul v-else class="divide-y divide-border">
                    <li
                        v-for="task in myTasks"
                        :key="task.id"
                        class="flex min-w-0 items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                    >
                        <div class="min-w-0">
                            <Link
                                :href="taskShow(task.id)"
                                class="block truncate text-sm font-medium hover:underline"
                                >{{ task.title }}</Link
                            >
                            <span class="text-xs text-muted-foreground"
                                >{{
                                    task.project?.name ?? 'Tâche personnelle'
                                }}
                                · {{ task.status.name }}</span
                            >
                        </div>
                        <time
                            v-if="task.due_on"
                            :datetime="task.due_on"
                            class="shrink-0 text-xs text-muted-foreground"
                            >{{ formatDate(task.due_on) }}</time
                        >
                    </li>
                </ul>
            </section>

            <section
                class="min-w-0 rounded-2xl border border-border bg-card p-5"
            >
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="text-lg font-semibold">À venir</h2>
                </div>
                <AgendaList :items="agenda" />
            </section>
        </div>

        <section class="rounded-2xl border border-border bg-card p-5">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold">Mes congés</h2>
                    <p class="text-sm text-muted-foreground">
                        Solde {{ leaveBalance.year }} :
                        <strong>{{ leaveBalance.remaining_days }}</strong>
                        jour{{
                            leaveBalance.remaining_days > 1 ? 's' : ''
                        }}
                        restant{{
                            leaveBalance.remaining_days > 1 ? 's' : ''
                        }}
                        sur {{ leaveBalance.allowance }}.
                    </p>
                </div>
                <Link
                    :href="
                        calendarIndex({ query: { month: today.slice(0, 7) } })
                    "
                    class="inline-flex shrink-0 items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                    >Calendrier <ArrowRight class="size-4"
                /></Link>
            </div>
            <p v-if="myLeaveRequests.length === 0" class="empty-state">
                Aucun congé à venir ni demande en attente.
            </p>
            <ul v-else class="divide-y divide-border">
                <li
                    v-for="leave in myLeaveRequests"
                    :key="leave.id"
                    class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                >
                    <div class="min-w-0">
                        <p class="text-sm font-medium">
                            {{ formatDate(leave.startsOn, 'long') }} —
                            {{ formatDate(leave.endsOn, 'long') }}
                        </p>
                        <p
                            v-if="leave.reviewNote"
                            class="mt-0.5 text-xs text-muted-foreground"
                        >
                            Réponse : {{ leave.reviewNote }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <span
                            :class="[
                                'inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
                                leave.status === 'approved' &&
                                    'bg-green-100 text-green-800',
                                leave.status === 'pending' &&
                                    'bg-amber-100 text-amber-800',
                                leave.status === 'rejected' &&
                                    'bg-red-100 text-red-800',
                            ]"
                            >{{ leaveStatusLabels[leave.status] }}</span
                        >
                        <Button
                            v-if="leave.status === 'pending'"
                            size="sm"
                            variant="outline"
                            :disabled="cancelingLeaveId === leave.id"
                            @click="cancelLeaveRequest(leave.id)"
                        >
                            {{
                                cancelingLeaveId === leave.id
                                    ? 'Annulation…'
                                    : 'Annuler'
                            }}
                        </Button>
                    </div>
                </li>
            </ul>
        </section>

        <Link
            :href="projectsIndex()"
            class="flex items-center justify-between gap-3 rounded-2xl border border-border bg-card p-5 hover:border-ring"
        >
            <span>
                <span class="block text-sm text-muted-foreground"
                    >Projets en cours</span
                >
                <span class="text-2xl font-semibold">{{
                    inProgressProjects
                }}</span>
            </span>
            <ArrowRight class="size-5 text-muted-foreground" />
        </Link>

        <ConfirmDialog
            v-model:open="cancelDialogOpen"
            description="Cette demande de congé sera définitivement supprimée."
            @confirm="confirmCancelLeaveRequest"
        />

        <LeaveRequestDetailsDialog
            v-model:open="pendingLeaveDialogOpen"
            :request="selectedPendingLeaveRequest"
        />
    </div>
</template>
