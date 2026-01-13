<template>
    <nav class="bg-dark-card border-b border-dark-border">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <h1 class="text-xl font-bold text-white">Wallet System</h1>
                </div>
                <div class="flex items-center gap-4">
                    <LanguageToggle />
                    <button
                        @click="$emit('logout')"
                        class="px-4 py-2 bg-bkash text-white rounded-lg hover:bg-bkash/90 transition"
                    >
                        Logout
                    </button>
                </div>
            </div>
        </div>
    </nav>
</template>

<script>
import LanguageToggle from './LanguageToggle.vue';

export default {
    name: 'Navbar',
    components: {
        LanguageToggle,
    },
    emits: ['logout'],
};
</script>
