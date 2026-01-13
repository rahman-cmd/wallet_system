import { ref, computed } from 'vue';
import axios from 'axios';

const user = ref(null);
const token = ref(localStorage.getItem('auth_token'));

export function useAuthStore() {
    const isAuthenticated = computed(() => !!token.value);
    
    const setAuth = (authToken, userData) => {
        token.value = authToken;
        user.value = userData;
        localStorage.setItem('auth_token', authToken);
        axios.defaults.headers.common['Authorization'] = `Bearer ${authToken}`;
    };
    
    const clearAuth = () => {
        token.value = null;
        user.value = null;
        localStorage.removeItem('auth_token');
        delete axios.defaults.headers.common['Authorization'];
    };
    
    const checkAuth = async () => {
        try {
            const response = await axios.get('/api/user');
            user.value = response.data;
        } catch (error) {
            clearAuth();
        }
    };
    
    const login = async (email, password) => {
        const response = await axios.post('/api/login', { email, password });
        setAuth(response.data.token, response.data.user);
        return response.data;
    };
    
    const register = async (name, email, password, passwordConfirmation) => {
        const response = await axios.post('/api/register', {
            name,
            email,
            password,
            password_confirmation: passwordConfirmation,
        });
        setAuth(response.data.token, response.data.user);
        return response.data;
    };
    
    const logout = async () => {
        try {
            await axios.post('/api/logout');
        } catch (error) {
            console.error('Logout error:', error);
        } finally {
            clearAuth();
        }
    };
    
    return {
        user: computed(() => user.value),
        isAuthenticated,
        login,
        register,
        logout,
        checkAuth,
    };
}
