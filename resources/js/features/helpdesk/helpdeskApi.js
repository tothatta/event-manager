import http from '../../shared/http';

export const helpdeskApi = {
    index: () => http.get('/tickets').then((r) => r.data),
    create: (payload) => http.post('/tickets', payload).then((r) => r.data),
    markAsRead: (ticketId) => http.patch(`/tickets/${ticketId}/read`),
    sendMessage: (ticketId, payload) => http.post(`/tickets/${ticketId}/messages`, payload).then((r) => r.data),
}
