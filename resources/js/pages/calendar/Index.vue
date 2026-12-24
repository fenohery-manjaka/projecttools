<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed, ref } from 'vue';
import CalendarNoteController from '@/actions/App/Modules/Core/Http/Controllers/CalendarNoteController';
import DayList from '@/components/calendar/DayList.vue';
import CalendarNoteDialog from '@/components/calendar/CalendarNoteDialog.vue';
import CalendarNoteDetailsDialog from '@/components/calendar/CalendarNoteDetailsDialog.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import MonthGrid from '@/components/calendar/MonthGrid.vue';
import Heading from '@/components/Heading.vue';
import LeaveRequestDialog from '@/components/calendar/LeaveRequestDialog.vue';
import LeaveRequestDetailsDialog from '@/components/calendar/LeaveRequestDetailsDialog.vue';
import { Button } from '@/components/ui/button';
import LeaveRequestController from '@/actions/App/Modules/Projects/Http/Controllers/LeaveRequestController';
import { index } from '@/routes/calendar';
import { formatDate } from '@/lib/dates';

type AgendaItem = {
    date: string;
    time: string | null;
    type: 'task_due' | 'milestone' | 'project_end' | 'leave' | 'note';
    label: string;
    url: string;
    color: string;
    isLate: boolean;
    isDone: boolean;
    projectName: string;
    taskId: number | null;
    canSchedule: boolean;
    leaveRequestId: number | null;
    noteId: number | null;
    eventType: 'event' | 'leave' | 'other' | null;
    noteData: CalendarNote | null;
    status: string | null;
    userName: string | null;
};
type CalendarNote = {
    id: number;
    date: string;
    type: 'event' | 'leave' | 'other';
    title: string;
    body: string | null;
    color: string;
    recurrence: string;
    recurrence_days: number | null;
    recurrence_until: string | null;
    reminder_minutes: number | null;
    contacts: { name: string; email: string }[];
};
type LeaveRequest = {
    id: number;
    project_id: number;
    project_name: string;
    user_name: string;
    starts_on: string;
    ends_on: string;
    /** Null when the reader is neither the requester nor a reviewer. */
    description: string | null;
    status: 'pending' | 'approved' | 'rejected';
    review_note: string | null;
    can_edit: boolean;
    can_review: boolean;
    annual_balance: {
        year: number;
        allowance: number;
        approved_days: number;
        remaining_days: number;
    } | null;
};
type Day = {
    date: string;
    is_current_month: boolean;
    is_today: boolean;
    is_busy: boolean;
    all_items: AgendaItem[];
};
const props = defineProps<{
    month: string;
    month_label: string;
    previous_month: string;
    next_month: string;
    current_month: string;
    days: Day[];
    late: AgendaItem[];
    upcoming: AgendaItem[];
    leaveProjects: { id: number; name: string }[];
    leaveRequests: LeaveRequest[];
}>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'Calendrier', href: index() }] },
});
const monthUrl = (offset: number) => {
    return index({
        query: { month: offset < 0 ? props.previous_month : props.next_month },
    });
};
const todayUrl = () => index({ query: { month: props.current_month } });
const leaveDialogOpen = ref(false);
const noteDialogOpen = ref(false);
const noteDate = ref(props.current_month + '-01');
const noteDetailsOpen = ref(false);
const selectedNote = ref<CalendarNote | null>(null);
const noteDeleteConfirmOpen = ref(false);
const noteToDelete = ref<CalendarNote | null>(null);
const leaveDetailsOpen = ref(false);
const selectedLeaveRequest = ref<LeaveRequest | null>(null);
const editingLeaveRequest = ref<LeaveRequest | null>(null);
const cancelLeaveRequestId = ref<number | null>(null);
const cancelLeaveDialogOpen = computed({
    get: () => cancelLeaveRequestId.value !== null,
    set: (open: boolean) => {
        if (!open) {
            cancelLeaveRequestId.value = null;
        }
    },
});
const openLeaveDetails = (leaveRequestId: number) => {
    selectedLeaveRequest.value =
        props.leaveRequests.find((request) => request.id === leaveRequestId) ??
        null;
    leaveDetailsOpen.value = selectedLeaveRequest.value !== null;
};
const openNewLeaveRequest = () => {
    editingLeaveRequest.value = null;
    leaveDialogOpen.value = true;
};
const openNewNote = (date: string = new Date().toISOString().slice(0, 10)) => {
    selectedNote.value = null;
    noteDate.value = date;
    noteDialogOpen.value = true;
};
const openNoteDetails = (note: CalendarNote) => {
    selectedNote.value = note;
    noteDetailsOpen.value = true;
};
const editNote = (note: CalendarNote) => {
    selectedNote.value = note;
    noteDate.value = note.date;
    noteDialogOpen.value = true;
};
const requestDeleteNote = (note: CalendarNote) => {
    noteToDelete.value = note;
    noteDeleteConfirmOpen.value = true;
};
const confirmDeleteNote = () => {
    if (noteToDelete.value === null) {
        return;
    }

    const noteId = noteToDelete.value.id;
    router.delete(CalendarNoteController.destroy.url(noteId), {
        preserveScroll: true,
        onSuccess: () => {
            noteDeleteConfirmOpen.value = false;
            noteToDelete.value = null;
            selectedNote.value = null;
        },
    });
};
const editLeaveRequest = (leaveRequest: LeaveRequest) => {
    editingLeaveRequest.value = leaveRequest;
    leaveDialogOpen.value = true;
};
const reviewLeaveRequest = (
    leaveRequest: LeaveRequest,
    status: 'approved' | 'rejected',
) => {
    router.patch(
        LeaveRequestController.review.url(leaveRequest.id),
        { status },
        { preserveScroll: true },
    );
};
const cancelLeaveRequest = (leaveRequest: LeaveRequest) => {
    cancelLeaveRequestId.value = leaveRequest.id;
};
const confirmCancelLeaveRequest = () => {
    if (cancelLeaveRequestId.value === null) {
        return;
    }

    const leaveRequestId = cancelLeaveRequestId.value;
    cancelLeaveRequestId.value = null;
    router.delete(LeaveRequestController.destroy.url(leaveRequestId), {
        preserveScroll: true,
    });
};
const leaveStatusLabel: Record<LeaveRequest['status'], string> = {
    pending: 'En attente',
    approved: 'Accepté',
    rejected: 'Refusé',
};
</script>

<template>
    <Head title="Calendrier" />
    <div class="space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <Heading
                title="Calendrier"
                description="Toutes les échéances, jalons et fins de projet."
            />
            <div class="flex flex-wrap items-center gap-2">
                <Button
                    v-if="leaveProjects.length > 0"
                    @click="openNewLeaveRequest"
                >
                    Demander un congé
                </Button>
                <div class="flex items-center gap-2">
                    <Button variant="outline" size="icon" as-child
                        ><Link :href="monthUrl(-1)" aria-label="Mois précédent"
                            ><ChevronLeft /></Link
                    ></Button>
                    <Button variant="outline" as-child
                        ><Link :href="todayUrl()">Aujourd’hui</Link></Button
                    >
                    <Button variant="outline" size="icon" as-child
                        ><Link :href="monthUrl(1)" aria-label="Mois suivant"
                            ><ChevronRight /></Link
                    ></Button>
                </div>
            </div>
        </header>
        <h2 class="text-center text-xl font-semibold capitalize">
            {{ month_label }}
        </h2>
        <div class="hidden sm:block">
            <MonthGrid
                :days="days"
                @select-leave="openLeaveDetails"
                @select-date="openNewNote"
                @select-note="openNoteDetails"
            />
        </div>
        <div class="sm:hidden">
            <DayList
                :days="days"
                @select-leave="openLeaveDetails"
                @select-date="openNewNote"
                @select-note="openNoteDetails"
            />
        </div>
        <section class="rounded-2xl border border-border bg-card p-5">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold">Congés de l’équipe</h2>
                    <p class="text-sm text-muted-foreground">
                        Demandes liées aux projets dont vous êtes membre.
                    </p>
                </div>
                <Button
                    v-if="leaveProjects.length > 0"
                    variant="outline"
                    @click="openNewLeaveRequest"
                >
                    Nouvelle demande
                </Button>
            </div>
            <p v-if="leaveRequests.length === 0" class="empty-state">
                Aucun congé ou demande sur cette période.
            </p>
            <ul v-else class="divide-y divide-border">
                <li
                    v-for="leaveRequest in leaveRequests"
                    :key="leaveRequest.id"
                    class="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div class="min-w-0 space-y-1">
                        <p class="font-medium">
                            {{ leaveRequest.user_name }} ·
                            {{ leaveRequest.project_name }}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ leaveRequest.starts_on }} —
                            {{ leaveRequest.ends_on }} ·
                            {{ leaveStatusLabel[leaveRequest.status] }}
                        </p>
                        <p v-if="leaveRequest.description" class="text-sm">
                            {{ leaveRequest.description }}
                        </p>
                        <p
                            v-if="leaveRequest.review_note"
                            class="text-sm text-muted-foreground"
                        >
                            Réponse : {{ leaveRequest.review_note }}
                        </p>
                    </div>
                    <div
                        v-if="leaveRequest.can_edit || leaveRequest.can_review"
                        class="flex shrink-0 flex-wrap gap-2"
                    >
                        <template v-if="leaveRequest.can_edit">
                            <Button
                                size="sm"
                                variant="outline"
                                @click="editLeaveRequest(leaveRequest)"
                                >Modifier</Button
                            >
                            <Button
                                size="sm"
                                variant="outline"
                                @click="cancelLeaveRequest(leaveRequest)"
                                >Annuler la demande</Button
                            >
                        </template>
                        <template v-if="leaveRequest.can_review">
                            <Button
                                size="sm"
                                @click="
                                    reviewLeaveRequest(leaveRequest, 'approved')
                                "
                                >Accepter</Button
                            >
                            <Button
                                size="sm"
                                variant="outline"
                                @click="
                                    reviewLeaveRequest(leaveRequest, 'rejected')
                                "
                                >Refuser</Button
                            >
                        </template>
                    </div>
                </li>
            </ul>
        </section>
        <ConfirmDialog
            v-model:open="cancelLeaveDialogOpen"
            description="Cette demande de congé sera définitivement supprimée."
            @confirm="confirmCancelLeaveRequest"
        />
        <div class="grid gap-6 lg:grid-cols-2">
            <section
                class="min-w-0 rounded-2xl border border-border bg-card p-5"
            >
                <h2 class="mb-4 text-lg font-semibold">En retard</h2>
                <p v-if="late.length === 0" class="empty-state">
                    Aucun élément en retard.
                </p>
                <ul v-else class="divide-y divide-border">
                    <li
                        v-for="item in late"
                        :key="`${item.url}-${item.date}`"
                        class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                    >
                        <button
                            v-if="
                                item.type === 'leave' &&
                                item.leaveRequestId !== null
                            "
                            type="button"
                            class="min-w-0 truncate text-left text-sm font-medium hover:underline"
                            @click="openLeaveDetails(item.leaveRequestId)"
                        >
                            {{ item.label }}</button
                        ><Link
                            v-else
                            :href="item.url"
                            class="min-w-0 truncate text-sm font-medium text-red-600 hover:underline"
                            >{{ item.label }}</Link
                        ><time
                            :datetime="item.date"
                            class="shrink-0 text-xs text-muted-foreground"
                            >{{ formatDate(item.date) }}</time
                        >
                    </li>
                </ul>
            </section>
            <section
                class="min-w-0 rounded-2xl border border-border bg-card p-5"
            >
                <h2 class="mb-4 text-lg font-semibold">14 prochains jours</h2>
                <p v-if="upcoming.length === 0" class="empty-state">
                    Rien de prévu.
                </p>
                <ul v-else class="divide-y divide-border">
                    <li
                        v-for="item in upcoming"
                        :key="`${item.url}-${item.date}`"
                        class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                    >
                        <button
                            v-if="
                                item.type === 'leave' &&
                                item.leaveRequestId !== null
                            "
                            type="button"
                            class="min-w-0 truncate text-left text-sm font-medium hover:underline"
                            @click="openLeaveDetails(item.leaveRequestId)"
                        >
                            {{ item.label }}</button
                        ><Link
                            v-else
                            :href="item.url"
                            class="min-w-0 truncate text-sm font-medium hover:underline"
                            >{{ item.label }}</Link
                        ><time
                            :datetime="item.date"
                            class="shrink-0 text-xs text-muted-foreground"
                            >{{ formatDate(item.date) }}</time
                        >
                    </li>
                </ul>
            </section>
        </div>
    </div>
    <LeaveRequestDialog
        v-model:open="leaveDialogOpen"
        :projects="leaveProjects"
        :request="editingLeaveRequest"
    />
    <CalendarNoteDialog
        v-model:open="noteDialogOpen"
        :date="noteDate"
        :note="selectedNote"
    />
    <CalendarNoteDetailsDialog
        v-model:open="noteDetailsOpen"
        :note="selectedNote"
        @edit="editNote"
        @delete="requestDeleteNote"
    />
    <ConfirmDialog
        v-model:open="noteDeleteConfirmOpen"
        title="Supprimer cette note ?"
        description="Cette note et ses rappels seront définitivement supprimés."
        confirm-label="Supprimer"
        @confirm="confirmDeleteNote"
    />
    <LeaveRequestDetailsDialog
        v-model:open="leaveDetailsOpen"
        :request="selectedLeaveRequest"
    />
</template>
