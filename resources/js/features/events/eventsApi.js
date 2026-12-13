import http from '../../shared/http';

export const eventsApi = {
    list: ({ title = '', eventDate = '', page = 1 } = {}) => {
        const params = { page };

        if (title.trim()) {
            params.title = title.trim();
        }

        if (eventDate) {
            params.event_date = eventDate;
        }

        return http.get('/events', { params }).then((r) => r.data);
    },

    create: (payload) => http.post('/events', payload).then((r) => r.data),

    get: (id) => http.get(`/events/${id}`).then((r) => r.data),

    update: (id, payload) => http.put(`/events/${id}`, payload).then((r) => r.data),

    delete: (id) => http.delete(`/events/${id}`).then((r) => r.data),
};
