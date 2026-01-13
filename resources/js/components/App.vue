<template>
    <div class="min-h-screen bg-dark-bg">
        <Navbar v-if="isAuthenticated" @logout="handleLogout" />
        <router-view />
    </div>
</template>

<script>
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import Navbar from './Navbar.vue';
import { useAuthStore } from '../stores/auth';

export default {
    name: 'App',
    components: {
        Navbar,
    },
    setup() {
        const router = useRouter();
        const authStore = useAuthStore();
        
        const isAuthenticated = computed(() => authStore.isAuthenticated);
        
        const handleLogout = async () => {
            await authStore.logout();
            router.push('/login');
        };
        
        onMounted(() => {
            const token = localStorage.getItem('auth_token');
            if (token) {
                authStore.checkAuth();
            }
        });
        
        return {
            isAuthenticated,
            handleLogout,
        };
    },
};
</script>
