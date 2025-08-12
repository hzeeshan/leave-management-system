import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import axios from '../utils/axios';

export const useAuthStore = defineStore('auth', () => {
    const user = ref(null);
    const token = ref(localStorage.getItem('auth_token'));
    const isLoading = ref(true); // Start as loading
    const isInitialized = ref(false);

    const isAuthenticated = computed(() => !!token.value && !!user.value);

    const login = async (credentials) => {
        isLoading.value = true;
        try {
            const response = await axios.post('/api/auth/login', credentials);
            token.value = response.data.token;
            user.value = response.data.user;
            localStorage.setItem('auth_token', response.data.token);
            axios.defaults.headers.common['Authorization'] = `Bearer ${response.data.token}`;
            return response.data;
        } catch (error) {
            throw error;
        } finally {
            isLoading.value = false;
        }
    };

    const register = async (userData) => {
        isLoading.value = true;
        try {
            const response = await axios.post('/api/auth/register', userData);
            token.value = response.data.token;
            user.value = response.data.user;
            localStorage.setItem('auth_token', response.data.token);
            axios.defaults.headers.common['Authorization'] = `Bearer ${response.data.token}`;
            return response.data;
        } catch (error) {
            throw error;
        } finally {
            isLoading.value = false;
        }
    };

    const logout = async () => {
        try {
            if (token.value) {
                await axios.post('/api/auth/logout');
            }
        } catch (error) {
            console.error('Logout error:', error);
        } finally {
            token.value = null;
            user.value = null;
            isLoading.value = false;
            isInitialized.value = true;
            localStorage.removeItem('auth_token');
            delete axios.defaults.headers.common['Authorization'];
        }
    };

    const fetchUser = async () => {
        try {
            const response = await axios.get('/api/auth/user');
            user.value = response.data;
            return response.data;
        } catch (error) {
            await logout();
            throw error;
        }
    };

    const updateProfile = async (profileData) => {
        try {
            const response = await axios.put('/api/auth/profile', profileData);
            user.value = response.data.user;
            return response.data;
        } catch (error) {
            throw error;
        }
    };

    const changePassword = async (passwordData) => {
        try {
            const response = await axios.put('/api/auth/password', passwordData);
            return response.data;
        } catch (error) {
            throw error;
        }
    };

    const initAuth = async () => {
        isLoading.value = true;
        try {
            if (token.value) {
                axios.defaults.headers.common['Authorization'] = `Bearer ${token.value}`;
                try {
                    await fetchUser();
                } catch (error) {
                    await logout();
                }
            }
        } finally {
            isLoading.value = false;
            isInitialized.value = true;
        }
    };

    return {
        user,
        token,
        isLoading,
        isInitialized,
        isAuthenticated,
        login,
        register,
        logout,
        fetchUser,
        updateProfile,
        changePassword,
        initAuth
    };
});