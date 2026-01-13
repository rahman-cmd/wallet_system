<template>
    <div class="min-h-screen flex items-center justify-center bg-dark-bg px-4">
        <div class="max-w-md w-full glass-card rounded-2xl p-8">
            <h2 class="text-3xl font-bold text-white mb-6 text-center">Register</h2>
            
            <form @submit.prevent="handleRegister" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Name</label>
                    <input
                        v-model="name"
                        type="text"
                        required
                        class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:outline-none focus:border-bkash"
                    />
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Email</label>
                    <input
                        v-model="email"
                        type="email"
                        required
                        class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:outline-none focus:border-bkash"
                    />
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Password</label>
                    <input
                        v-model="password"
                        type="password"
                        required
                        class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:outline-none focus:border-bkash"
                    />
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-2">Confirm Password</label>
                    <input
                        v-model="passwordConfirmation"
                        type="password"
                        required
                        class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:outline-none focus:border-bkash"
                    />
                </div>
                
                <div v-if="error" class="p-3 bg-rose-500/10 border border-rose-500/20 rounded-lg text-rose-400 text-sm">
                    {{ error }}
                </div>
                
                <button
                    type="submit"
                    :disabled="loading"
                    class="w-full py-3 bg-bkash text-white rounded-lg font-bold hover:bg-bkash/90 transition disabled:opacity-50"
                >
                    {{ loading ? 'Registering...' : 'Register' }}
                </button>
            </form>
            
            <p class="mt-6 text-center text-slate-400 text-sm">
                Already have an account?
                <router-link to="/login" class="text-bkash hover:underline">Login</router-link>
            </p>
        </div>
    </div>
</template>

<script>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';

export default {
    name: 'Register',
    setup() {
        const router = useRouter();
        const authStore = useAuthStore();
        
        const name = ref('');
        const email = ref('');
        const password = ref('');
        const passwordConfirmation = ref('');
        const loading = ref(false);
        const error = ref('');
        
        const handleRegister = async () => {
            if (password.value !== passwordConfirmation.value) {
                error.value = 'Passwords do not match';
                return;
            }
            
            error.value = '';
            loading.value = true;
            
            try {
                await authStore.register(name.value, email.value, password.value, passwordConfirmation.value);
                router.push('/');
            } catch (err) {
                error.value = err.response?.data?.message || 'Registration failed. Please try again.';
            } finally {
                loading.value = false;
            }
        };
        
        return {
            name,
            email,
            password,
            passwordConfirmation,
            loading,
            error,
            handleRegister,
        };
    },
};
</script>

<style scoped>
.glass-card {
    background: rgba(15, 23, 42, 0.6);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(148, 163, 184, 0.05);
}
</style>
