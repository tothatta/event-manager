<script setup>
import {
    BAlert,
    BBadge,
    BButton,
    BCard,
    BCol,
    BContainer,
    BForm,
    BFormInput,
    BListGroup,
    BListGroupItem,
    BRow,
} from 'bootstrap-vue-next';
import { nextTick, onMounted, ref, onUnmounted } from 'vue';
import { helpdeskApi } from "./helpdeskApi.js";
import { echo } from "../../shared/echo.js";
import { useAuthStore } from "../auth/authStore.js";

const error = ref('');
const loadedTicket = ref(null);
const tickets = ref([]);
const messages = ref([]);
const newMessage = ref('');
const sending = ref(false);
const messagesContainer = ref(null);
let activeChannel = null;
const auth = useAuthStore();

function formatDate(value) {
    if (!value) {
        return '';
    }

    return new Date(value).toLocaleString();
}

async function scrollToBottom() {
    await nextTick();
    if (messagesContainer.value) {
        messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
    }
}

async function createNewTicket() {
    try {
        error.value = '';
        const response = await helpdeskApi.create({});
        await loadTickets();
        await loadTicket(response.data?.id);
    } catch (e) {
        error.value = 'Could not create the new ticket, please try again later.';
    }
}

async function loadTickets() {
    const response = await helpdeskApi.index({});

    tickets.value = response.data ?? [];
}

async function loadTicket(ticketId) {
    loadedTicket.value = tickets.value.find((ticket) => ticket.id === ticketId) ?? null;
    messages.value = loadedTicket.value?.messages ?? [];
    await scrollToBottom();

    if (loadedTicket.value) {
        await helpdeskApi.markAsRead(ticketId);
        loadedTicket.value.unread_messages_count = 0;
    }

    subscribeToTicket(ticketId);
}

async function sendMessage() {
    const body = newMessage.value.trim();

    if (!body || !loadedTicket.value || sending.value) {
        return;
    }

    sending.value = true;
    try {
        error.value = '';

        const response = await helpdeskApi.sendMessage(loadedTicket.value.id, { body });
        appendMessage(response.data);
        newMessage.value = '';

        await loadTickets();
        await scrollToBottom();
    } catch (e) {
        error.value = 'Could not send the message, please try again later.';
    } finally {
        sending.value = false;
    }
}

function subscribeToTicket(ticketId) {
    if (activeChannel) {
        echo.leave(activeChannel);
    }

    activeChannel = `ticket.${ticketId}`;

    echo.private(activeChannel).listen('.message.created', ({ message }) => {
        if (!messages.value.some((m) => m.id === message.id)) {
            appendMessage(message);
            scrollToBottom();
        }
    });
}

function appendMessage(message) {
    if (message && !messages.value.some((m) => m.id === message.id)) {
        messages.value.push(message);
    }
}

onMounted(() => {
    loadTickets();

    echo.private(`user.${auth.user.id}`)
        .listen('.ticket.assigned', ({ ticket }) => {
            // 1. Add or update the ticket in the left list (with its unread_messages_count badge)
            const index = tickets.value.findIndex((t) => t.id === ticket.id);
            if (index === -1) {
                tickets.value.unshift(ticket);
            } else {
                tickets.value[index] = ticket;
            }
            // 2. Automatically subscribe to the ticket's channel
            subscribeToTicket(ticket.id);
        });
});

onUnmounted(() => {
    if (activeChannel) {
        echo.leave(activeChannel);
    }
});
</script>

<template>
    <BContainer>
        <BRow>
            <BCol col s="12" class="mb-2">
                <h1>Helpdesk</h1>
            </BCol>
        </BRow>

        <BRow>
            <BCol col s="12" class="mb-4 text-end" v-if="auth.user && auth.user.role_name != 'SuperAdmin'">
                <BButton variant="success" @click="createNewTicket()">New support ticket</BButton>
            </BCol>
        </BRow>

        <BRow>
            <BCol col s="12" class="text-center">
                <BAlert :model-value="!!error" variant="danger" class="mb-3">{{ error }}</BAlert>
            </BCol>
        </BRow>

        <BRow>
            <BCol col s="12" lg="4">
                <BCard>
                    <h4>Tickets</h4>

                    <p v-if="tickets.length === 0" class="text-muted mb-0">
                        No tickets yet.
                    </p>

                    <BListGroup v-else flush>
                        <BListGroupItem
                            v-for="ticket in tickets"
                            :key="ticket.id"
                            button
                            :active="loadedTicket?.id === ticket.id"
                            class="d-flex justify-content-between align-items-center"
                            @click="loadTicket(ticket.id)"
                        >
                            <div>
                                <div class="fw-semibold">Ticket #{{ ticket.id }}</div>
                                <small :class="loadedTicket?.id === ticket.id ? 'text-white-50' : 'text-muted'" v-if="ticket.last_message_preview">
                                    {{ ticket.last_message_preview }}
                                </small>
                                <small :class="loadedTicket?.id === ticket.id ? 'text-white-50' : 'text-muted'">
                                    {{ formatDate(ticket.created_at) }}
                                </small>
                            </div>
                            <BBadge variant="danger" v-if="ticket.unread_messages_count">
                                {{ ticket.unread_messages_count }}
                            </BBadge>
                        </BListGroupItem>
                    </BListGroup>
                </BCard>
            </BCol>

            <BCol col s="12" lg="8">
                <BCard>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="mb-0">
                            {{ loadedTicket ? `Ticket #${loadedTicket.id}` : 'Messages' }}
                        </h4>
                        <BBadge v-if="loadedTicket" variant="secondary">
                            {{ loadedTicket.status }}
                        </BBadge>
                    </div>

                    <p v-if="!loadedTicket" class="text-muted mb-0">
                        Select a ticket to view messages.
                    </p>

                    <div v-else class="d-flex flex-column" style="height: 450px;">
                        <div
                            ref="messagesContainer"
                            class="flex-grow-1 overflow-auto border rounded p-3 mb-3 bg-light"
                        >
                            <p v-if="messages.length === 0" class="text-muted text-center my-4">
                                No messages yet. Start the conversation below.
                            </p>

                            <div
                                v-for="message in messages"
                                :key="message.id"
                                class="d-flex mb-2"
                                :class="{
                                    'justify-content-end': message.sender_type === 'user',
                                    'justify-content-center': message.sender_type === 'system',
                                    'justify-content-start': message.sender_type !== 'user' && message.sender_type !== 'system',
                                }"
                            >
                                <small v-if="message.sender_type === 'system'" class="text-muted fst-italic">
                                    {{ message.body }}
                                </small>

                                <div
                                    v-else
                                    class="px-3 py-2 rounded"
                                    style="max-width: 75%;"
                                    :class="message.sender_type === 'user' ? 'bg-primary text-white' : 'bg-white border'"
                                >
                                    <div class="small fw-semibold mb-1" v-if="message.sender_type !== 'user'">
                                        {{ message.sender_type === 'bot' ? 'Assistant' : 'Support' }}
                                    </div>
                                    <div>{{ message.body }}</div>
                                    <div
                                        class="small mt-1"
                                        :class="message.sender_type === 'user' ? 'text-white-50 text-end' : 'text-muted'"
                                    >
                                        {{ formatDate(message.created_at) }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <BForm class="d-flex gap-2" @submit.prevent="sendMessage">
                            <BFormInput
                                v-model="newMessage"
                                placeholder="Type a message..."
                                :disabled="sending"
                            />
                            <BButton
                                type="submit"
                                variant="primary"
                                :disabled="sending || !newMessage.trim()"
                            >
                                Send
                            </BButton>
                        </BForm>
                    </div>
                </BCard>
            </BCol>
        </BRow>
    </BContainer>
</template>
