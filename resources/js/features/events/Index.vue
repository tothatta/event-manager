<script setup>
import {
    BAlert,
    BButton,
    BCard,
    BCol,
    BForm,
    BFormGroup,
    BFormInput,
    BFormTextarea,
    BModal,
    BPagination,
    BRow,
    BTable,
} from 'bootstrap-vue-next';
import { VueDatePicker } from '@vuepic/vue-datepicker';
import '@vuepic/vue-datepicker/dist/main.css';
import { onMounted, reactive, ref } from 'vue';
import { eventsApi } from './eventsApi';

const searchForm = reactive({ searchTitle: '', searchDate: null });
const events = ref([]);
const currentPage = ref(1);
const totalRows = ref(0);
const perPage = ref(15);
const error = ref('');
const loading = ref(false);

const showCreateModal = ref(false);
const editingEventId = ref(null);
const createForm = reactive({ title: '', event_date: null, description: '' });
const createError = ref('');
const creating = ref(false);
const loadingEvent = ref(false);

const showDeleteModal = ref(false);
const deletingEvent = ref(null);
const deleteError = ref('');
const deleting = ref(false);

const fields = [
    { key: 'title', label: 'Title' },
    { key: 'event_date', label: 'Event Date' },
    { key: 'description', label: 'Description' },
    { key: 'actions', label: 'Actions', thClass: 'text-end', tdClass: 'text-end' },
];

function formatDate(value) {
    if (!value) return '—';
    return new Date(value).toLocaleString();
}

function toPickerDateTime(value) {
    if (!value) return null;
    const d = new Date(value);
    if (Number.isNaN(d.getTime())) return value;
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
}

async function loadEvents(page = 1) {
    error.value = '';
    loading.value = true;

    try {
        const response = await eventsApi.list({
            title: searchForm.searchTitle,
            eventDate: searchForm.searchDate,
            page,
        });

        events.value = response.data ?? [];
        currentPage.value = response.meta?.current_page ?? page;
        totalRows.value = response.meta?.total ?? events.value.length;
        perPage.value = response.meta?.per_page ?? 15;
    } catch (e) {
        error.value =
            e.response?.data?.message || 'Something went wrong. Please try again.';
    } finally {
        loading.value = false;
    }
}

function search() {
    loadEvents(1);
}

function reset() {
    searchForm.searchTitle = '';
    searchForm.searchDate = null;
    loadEvents(1);
}

function openCreateModal() {
    editingEventId.value = null;
    createForm.title = '';
    createForm.event_date = null;
    createForm.description = '';
    createError.value = '';
    showCreateModal.value = true;
}

async function saveEvent() {
    createError.value = '';
    creating.value = true;

    const payload = {
        title: createForm.title,
        event_date: createForm.event_date,
        description: createForm.description || null,
    };

    try {
        if (editingEventId.value) {
            await eventsApi.update(editingEventId.value, payload);
            showCreateModal.value = false;
            await loadEvents(currentPage.value);
        } else {
            await eventsApi.create(payload);
            showCreateModal.value = false;
            await loadEvents(1);
        }
    } catch (e) {
        createError.value =
            e.response?.data?.message ||
            (editingEventId.value
                ? 'Could not update event. Please try again.'
                : 'Could not create event. Please try again.');
    } finally {
        creating.value = false;
    }
}

async function editEvent(event) {
    editingEventId.value = event.id;
    createForm.title = '';
    createForm.event_date = null;
    createForm.description = '';
    createError.value = '';
    loadingEvent.value = true;
    showCreateModal.value = true;

    try {
        const response = await eventsApi.get(event.id);
        const data = response.data;
        createForm.title = data.title ?? '';
        createForm.event_date = toPickerDateTime(data.event_date);
        createForm.description = data.description ?? '';
    } catch (e) {
        createError.value =
            e.response?.data?.message || 'Could not load event details. Please try again.';
    } finally {
        loadingEvent.value = false;
    }
}

function deleteEvent(event) {
    deletingEvent.value = event;
    deleteError.value = '';
    showDeleteModal.value = true;
}

async function confirmDelete() {
    if (!deletingEvent.value) return;

    deleteError.value = '';
    deleting.value = true;

    try {
        await eventsApi.delete(deletingEvent.value.id);
        showDeleteModal.value = false;
        const targetPage = events.value.length === 1 && currentPage.value > 1
            ? currentPage.value - 1
            : currentPage.value;
        await loadEvents(targetPage);
    } catch (e) {
        deleteError.value =
            e.response?.data?.message || 'Could not delete event. Please try again.';
    } finally {
        deleting.value = false;
    }
}

onMounted(() => {
    loadEvents(1);
});
</script>

<template>
    <BCard class="p-2">
        <h1 class="h4 fw-semibold mb-3">Events</h1>

        <BAlert :model-value="!!error" variant="danger" class="mb-3">{{ error }}</BAlert>

        <BForm @submit.prevent="search" class="mb-4">
            <BRow>
                <BCol col lg="3">
                    <BFormGroup label="Title" label-for="title" class="mb-3">
                        <BFormInput id="title" v-model="searchForm.searchTitle" placeholder="Search by title" />
                    </BFormGroup>
                </BCol>

                <BCol col lg="3">
                    <BFormGroup label="Event Date" label-for="eventDate" class="mb-3">
                        <VueDatePicker
                            v-model="searchForm.searchDate"
                            :time-config="{ enableTimePicker: false }"
                            model-type="yyyy-MM-dd"
                            auto-apply
                            placeholder="Select date"
                        />
                    </BFormGroup>
                </BCol>
            </BRow>

            <BRow>
                <BCol class="d-flex gap-2">
                    <BButton type="submit" variant="primary" :disabled="loading">Search</BButton>
                    <BButton type="button" variant="outline-secondary" :disabled="loading" @click="reset">
                        Reset
                    </BButton>
                </BCol>
            </BRow>
        </BForm>

        <BRow>
            <BCol col lg="2" class="ms-auto mb-3 text-end">
                <BButton variant="success" @click="openCreateModal">Add new Event</BButton>
            </BCol>
        </BRow>

        <BTable
            :items="events"
            :fields="fields"
            :busy="loading"
            striped
            hover
            responsive
            show-empty
            empty-text="No events found."
        >
            <template #cell(event_date)="{ value }">
                {{ formatDate(value) }}
            </template>

            <template #cell(description)="{ value }">
                {{ value || '—' }}
            </template>

            <template #cell(user)="{ value }">
                {{ value?.name || '—' }}
            </template>

            <template #cell(actions)="{ item }">
                <div class="d-flex justify-content-end gap-2">
                    <BButton size="sm" variant="outline-primary" @click="editEvent(item)">
                        Edit
                    </BButton>
                    <BButton size="sm" variant="outline-danger" @click="deleteEvent(item)">
                        Delete
                    </BButton>
                </div>
            </template>
        </BTable>

        <div v-if="totalRows > perPage" class="d-flex justify-content-end mt-3">
            <BPagination
                :model-value="currentPage"
                :total-rows="totalRows"
                :per-page="perPage"
                @update:model-value="loadEvents"
            />
        </div>
    </BCard>

    <BModal
        v-model="showCreateModal"
        :title="editingEventId ? 'Edit Event' : 'Add new Event'"
        size="lg"
        no-footer
    >
        <BAlert :model-value="!!createError" variant="danger" class="mb-3">{{ createError }}</BAlert>

        <BForm @submit.prevent="saveEvent">
            <BFormGroup label="Title" label-for="create-title" class="mb-3">
                <BFormInput id="create-title" v-model="createForm.title" :disabled="loadingEvent" required />
            </BFormGroup>

            <BFormGroup label="Event Date" label-for="create-event-date" class="mb-3">
                <VueDatePicker
                    v-model="createForm.event_date"
                    model-type="yyyy-MM-dd HH:mm:ss"
                    :disabled="loadingEvent"
                    auto-apply
                    required
                    placeholder="Select event date & time"
                />
            </BFormGroup>

            <BFormGroup label="Description" label-for="create-description" class="mb-3">
                <BFormTextarea id="create-description" v-model="createForm.description" :disabled="loadingEvent" rows="3" />
            </BFormGroup>

            <div class="d-flex justify-content-end gap-2">
                <BButton type="button" variant="outline-secondary" :disabled="creating" @click="showCreateModal = false">
                    Cancel
                </BButton>
                <BButton type="submit" variant="primary" :disabled="creating || loadingEvent">
                    {{ editingEventId ? 'Save Changes' : 'Create Event' }}
                </BButton>
            </div>
        </BForm>
    </BModal>

    <BModal v-model="showDeleteModal" title="Delete Event" no-footer>
        <BAlert :model-value="!!deleteError" variant="danger" class="mb-3">{{ deleteError }}</BAlert>

        <p class="mb-4">
            Are you sure you want to delete
            <strong>{{ deletingEvent?.title }}</strong>?
        </p>

        <div class="d-flex justify-content-end gap-2">
            <BButton type="button" variant="outline-secondary" :disabled="deleting" @click="showDeleteModal = false">
                Cancel
            </BButton>
            <BButton type="button" variant="danger" :disabled="deleting" @click="confirmDelete">
                Delete
            </BButton>
        </div>
    </BModal>
</template>
