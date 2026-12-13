<script setup>
import { BBadge, BButton, BCard, BCol, BContainer, BListGroup, BListGroupItem, BRow } from 'bootstrap-vue-next';
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';

import { useAuthStore } from '../auth/authStore';
import { eventsApi } from '../events/eventsApi';
import { helpdeskApi } from '../helpdesk/helpdeskApi';

const auth = useAuthStore();
const router = useRouter();

const isSuperAdmin = computed(() => auth.user?.role_name === 'SuperAdmin');

const loading = ref(false);
const events = ref([]);
const eventsTotal = ref(0);
const tickets = ref([]);
const ticketsTotal = ref(0);

const upcomingEvents = computed(() => {
    const now = new Date();

    return events.value.filter((event) => event.event_date && new Date(event.event_date) >= now);
});

const openTicketsCount = computed(() => tickets.value.filter((ticket) => ticket.status !== 'closed').length);

const unreadMessagesCount = computed(() =>
    tickets.value.reduce((sum, ticket) => sum + (ticket.unread_messages_count ?? 0), 0),
);

function formatDate(value) {
    if (!value) {
        return '';
    }

    return new Date(value).toLocaleString();
}

async function loadSummary() {
    loading.value = true;

    try {
        if (isSuperAdmin.value) {
            const response = await helpdeskApi.index();
            tickets.value = response.data ?? [];
            ticketsTotal.value = response.meta?.total ?? tickets.value.length;
        } else {
            const response = await eventsApi.list();
            events.value = response.data ?? [];
            eventsTotal.value = response.meta?.total ?? events.value.length;
        }
    } finally {
        loading.value = false;
    }
}

onMounted(() => {
    loadSummary();
});
</script>

<template>
    <BContainer>
        <h1 class="h4 fw-semibold mb-4">Dashboard</h1>

        <template v-if="isSuperAdmin">
            <BRow class="g-3 mb-4">
                <BCol cols="12" md="4">
                    <BCard>
                        <div class="text-muted small">Total Tickets</div>
                        <div class="fs-3 fw-semibold">{{ ticketsTotal }}</div>
                    </BCard>
                </BCol>
                <BCol cols="12" md="4">
                    <BCard>
                        <div class="text-muted small">Open Tickets</div>
                        <div class="fs-3 fw-semibold">{{ openTicketsCount }}</div>
                    </BCard>
                </BCol>
                <BCol cols="12" md="4">
                    <BCard>
                        <div class="text-muted small">Unread Messages</div>
                        <div class="fs-3 fw-semibold">{{ unreadMessagesCount }}</div>
                    </BCard>
                </BCol>
            </BRow>

            <BCard>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 mb-0">Recent Tickets</h2>
                    <BButton size="sm" variant="outline-primary" @click="router.push({ name: 'helpdesk' })">
                        View Helpdesk
                    </BButton>
                </div>

                <p v-if="loading" class="text-muted mb-0">Loading...</p>
                <p v-else-if="tickets.length === 0" class="text-muted mb-0">No tickets yet.</p>

                <BListGroup v-else flush>
                    <BListGroupItem
                        v-for="ticket in tickets.slice(0, 5)"
                        :key="ticket.id"
                        class="d-flex justify-content-between align-items-center"
                    >
                        <div>
                            <div class="fw-semibold">
                                Ticket #{{ ticket.id }}
                                <span v-if="ticket.user?.name" class="text-muted fw-normal">
                                    — {{ ticket.user.name }}
                                </span>
                            </div>
                            <small class="text-muted">
                                {{ ticket.last_message_preview || formatDate(ticket.created_at) }}
                            </small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <BBadge v-if="ticket.unread_messages_count" variant="danger">
                                {{ ticket.unread_messages_count }}
                            </BBadge>
                            <BBadge variant="secondary">{{ ticket.status }}</BBadge>
                        </div>
                    </BListGroupItem>
                </BListGroup>
            </BCard>
        </template>

        <template v-else>
            <BRow class="g-3 mb-4">
                <BCol cols="12" md="6">
                    <BCard>
                        <div class="text-muted small">Total Events</div>
                        <div class="fs-3 fw-semibold">{{ eventsTotal }}</div>
                    </BCard>
                </BCol>
                <BCol cols="12" md="6">
                    <BCard>
                        <div class="text-muted small">Upcoming Events</div>
                        <div class="fs-3 fw-semibold">{{ upcomingEvents.length }}</div>
                    </BCard>
                </BCol>
            </BRow>

            <BCard>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 mb-0">Upcoming Events</h2>
                    <BButton size="sm" variant="outline-primary" @click="router.push({ name: 'events' })">
                        View Events
                    </BButton>
                </div>

                <p v-if="loading" class="text-muted mb-0">Loading...</p>
                <p v-else-if="upcomingEvents.length === 0" class="text-muted mb-0">No upcoming events.</p>

                <BListGroup v-else flush>
                    <BListGroupItem
                        v-for="event in upcomingEvents.slice(0, 5)"
                        :key="event.id"
                        class="d-flex justify-content-between align-items-center"
                    >
                        <div>
                            <div class="fw-semibold">{{ event.title }}</div>
                            <small v-if="event.description" class="text-muted">{{ event.description }}</small>
                        </div>
                        <small class="text-muted text-nowrap ms-3">{{ formatDate(event.event_date) }}</small>
                    </BListGroupItem>
                </BListGroup>
            </BCard>
        </template>
    </BContainer>
</template>
