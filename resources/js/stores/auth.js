import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import api from '@/lib/axios';

export const useAuthStore = defineStore('auth', () => {
    const user = ref(JSON.parse(localStorage.getItem('user') || 'null'));
    const token = ref(localStorage.getItem('token') || null);

    const isAuthenticated = computed(() => !!token.value);
    const isAdmin = computed(() => user.value?.role === 'admin');
    const isEditor = computed(() => ['admin', 'editor'].includes(user.value?.role));

    async function login(email, password) {
        const response = await api.post('/auth/login', { email, password });
        token.value = response.data.token;
        user.value = response.data.user;
        localStorage.setItem('token', token.value);
        localStorage.setItem('user', JSON.stringify(user.value));
        return response.data;
    }

    async function logout() {
        await api.post('/auth/logout');
        token.value = null;
        user.value = null;
        localStorage.removeItem('token');
        localStorage.removeItem('user');
    }

    return { user, token, isAuthenticated, isAdmin, isEditor, login, logout };
});
