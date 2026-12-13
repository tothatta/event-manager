import axios from 'axios';

const ACCESS_TOKEN_KEY = 'access_token';
const REFRESH_TOKEN_KEY = 'refresh_token';

export const tokenStorage = {
    getAccessToken: () => localStorage.getItem(ACCESS_TOKEN_KEY),
    getRefreshToken: () => localStorage.getItem(REFRESH_TOKEN_KEY),
    set({ access_token, refresh_token }) {
        localStorage.setItem(ACCESS_TOKEN_KEY, access_token);
        localStorage.setItem(REFRESH_TOKEN_KEY, refresh_token);
    },
    clear() {
        localStorage.removeItem(ACCESS_TOKEN_KEY);
        localStorage.removeItem(REFRESH_TOKEN_KEY);
    },
};

const config = { baseURL: '/api', headers: { Accept: 'application/json' } };

const http = axios.create(config);

const bare = axios.create(config);

http.interceptors.request.use((request) => {
    const token = tokenStorage.getAccessToken();

    if (token) {
        request.headers.Authorization = `Bearer ${token}`;
    }

    return request;
});

let refreshing = null;

function refreshTokens() {
    refreshing ??= bare
        .post('/auth/refresh', { refresh_token: tokenStorage.getRefreshToken() })
        .then((response) => {
            tokenStorage.set(response.data);
            return response.data.access_token;
        })
        .finally(() => {
            refreshing = null;
        });

    return refreshing;
}

export function onUnauthorized(callback) {
    http.interceptors.response.use(
        (response) => response,
        async (error) => {
            const original = error.config;
            const isAuthCall = original?.url?.startsWith('/auth/login') || original?.url?.startsWith('/auth/refresh');

            if (error.response?.status !== 401 || isAuthCall) {
                return Promise.reject(error);
            }

            if (tokenStorage.getRefreshToken() && !original._retried) {
                original._retried = true;

                try {
                    const accessToken = await refreshTokens();
                    original.headers.Authorization = `Bearer ${accessToken}`;

                    return http(original);
                } catch {
                    // fall through to the logout callback
                }
            }

            callback();

            return Promise.reject(error);
        },
    );
}

export default http;
