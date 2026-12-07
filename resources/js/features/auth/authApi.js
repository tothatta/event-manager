import http from '../../shared/http';

export const authApi = {
    login: (credentials) => http.post('/auth/login', credentials).then((r) => r.data),
    logout: () => http.post('/auth/logout').then((r) => r.data),
    me: () => http.get('/auth/me').then((r) => r.data.data),
    forgotPassword: (email) => http.post('/auth/forgot-password', { email }).then((r) => r.data),
    resetPassword: (payload) => http.post('/auth/reset-password', payload).then((r) => r.data),
};
