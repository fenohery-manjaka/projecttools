<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed, ref } from 'vue';
import DayList from '@/components/calendar/DayList.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import MonthGrid from '@/components/calendar/MonthGrid.vue';
import Heading from '@/components/Heading.vue';
import LeaveRequestDialog from '@/components/calendar/LeaveRequestDialog.vue';
import LeaveRequestDetailsDialog from '@/components/calendar/LeaveRequestDetailsDialog.vue';
import { Button } from '@/components/ui/button';
import LeaveRequestController from '@/actions/App/Modules/Projects/Http/Controllers/LeaveRequestController';
import { index } from '@/routes/calendar';

type AgendaItem = {
    date: string;
    time: string | null;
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
    items: AgendaItem[];
    all_items: AgendaItem[];
};
const props = defineProps<{
    month: string;
    month_label: string;
    days: Day[];
    late: AgendaItem[];
    upcoming: AgendaItem[];
    leaveProjects: { id: number; name: string }[];
    leaveRequests: LeaveRequest[];
}>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'Calendrier', href: index() }] },
});
const date = computed(() => new Date(`${props.month}-01T00:00:00`));
const monthUrl = (offset: number) => {
    const next = new Date(date.value);
    next.setMonth(next.getMonth() + offset);
    return index({ query: { month: next.toISOString().slice(0, 7) } });
};
const todayUrl = () =>
    index({ query: { month: new Date().toISOString().slice(0, 7) } });
const leaveDialogOpen = ref(false);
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
            <div class="flex items-center gap-2">
                <Button
                    v-if="leaveProjects.length > 0"
                    @click="openNewLeaveRequest"
                >
                    Demander un congé
                </Button>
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
        </header>
        <h2 class="text-center text-xl font-semibold capitalize">
            {{ month_label }}
        </h2>
        <div class="hidden sm:block">
            <MonthGrid :days="days" @select-leave="openLeaveDetails" />
        </div>
        <div class="sm:hidden">
            <DayList :days="days" @select-leave="openLeaveDetails" />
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
                        <p class="text-sm">{{ leaveRequest.description }}</p>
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
            <section class="rounded-2xl border border-border bg-card p-5">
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
                                item.leave_request_id !== null
                            "
                            type="button"
                            class="min-w-0 truncate text-left text-sm font-medium hover:underline"
                            @click="openLeaveDetails(item.leave_request_id)"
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
                            >{{ item.date }}</time
                        >
                    </li>
                </ul>
            </section>
            <section class="rounded-2xl border border-border bg-card p-5">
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
                                item.leave_request_id !== null
                            "
                            type="button"
                            class="min-w-0 truncate text-left text-sm font-medium hover:underline"
                            @click="openLeaveDetails(item.leave_request_id)"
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
                            >{{ item.date }}</time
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
    <LeaveRequestDetailsDialog
        v-model:open="leaveDetailsOpen"
        :request="selectedLeaveRequest"
    />
</template>
