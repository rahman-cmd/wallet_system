<template>
    <div class="flex items-center gap-2">
        <button
            @click="switchLanguage('en')"
            :class="[
                'px-3 py-1 rounded text-sm transition',
                currentLanguage === 'en' 
                    ? 'bg-bkash text-white' 
                    : 'bg-white/5 text-slate-400 hover:bg-white/10'
            ]"
        >
            EN
        </button>
        <button
            @click="switchLanguage('bn')"
            :class="[
                'px-3 py-1 rounded text-sm transition',
                currentLanguage === 'bn' 
                    ? 'bg-bkash text-white' 
                    : 'bg-white/5 text-slate-400 hover:bg-white/10'
            ]"
        >
            BN
        </button>
    </div>
</template>

<script>
import { ref, onMounted } from 'vue';
import axios from 'axios';

export default {
    name: 'LanguageToggle',
    setup() {
        const currentLanguage = ref(localStorage.getItem('language') || 'en');
        
        const switchLanguage = async (lang) => {
            try {
                await axios.post('/api/language/switch', { language: lang });
                currentLanguage.value = lang;
                localStorage.setItem('language', lang);
                window.location.reload();
            } catch (error) {
                console.error('Failed to switch language:', error);
            }
        };
        
        onMounted(() => {
            const lang = localStorage.getItem('language') || 'en';
            currentLanguage.value = lang;
        });
        
        return {
            currentLanguage,
            switchLanguage,
        };
    },
};
</script>
