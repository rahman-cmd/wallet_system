<template>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- Wallet Card -->
            <div class="lg:col-span-2 glass-card rounded-2xl p-6">
                <h2 class="text-2xl font-bold text-white mb-4">Wallet</h2>
                
                <div v-if="wallet" class="space-y-4">
                    <div class="bg-white/5 rounded-lg p-4">
                        <div class="text-sm text-slate-400 mb-1">Current Balance</div>
                        <div class="text-4xl font-bold text-white">৳{{ formatAmount(wallet.balance) }}</div>
                    </div>
                    
                    <div v-if="!wallet.token" class="space-y-4">
                        <div class="bg-orange-500/10 border border-orange-500/20 p-4 rounded-lg">
                            <p class="text-sm text-orange-400 mb-3">Create an agreement to start using your wallet</p>
                            <form @submit.prevent="createAgreement" class="space-y-3">
                                <input
                                    v-model="phoneNumber"
                                    type="tel"
                                    placeholder="01XXXXXXXXX"
                                    pattern="01[3-9]\d{8}"
                                    required
                                    class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:outline-none focus:border-bkash"
                                />
                                <button
                                    type="submit"
                                    :disabled="agreementLoading"
                                    class="w-full py-2 bg-bkash text-white rounded-lg font-bold hover:bg-bkash/90 transition disabled:opacity-50"
                                >
                                    {{ agreementLoading ? 'Creating...' : 'Create Agreement' }}
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <div v-else class="space-y-4">
                        <div class="bg-emerald-500/10 border border-emerald-500/20 p-4 rounded-lg">
                            <p class="text-sm text-emerald-400">Agreement Active</p>
                            <p class="text-xs text-slate-400 mt-1">Wallet: {{ wallet.masked }}</p>
                        </div>
                        
                        <form @submit.prevent="addBalance" class="space-y-3">
                            <input
                                v-model="amount"
                                type="number"
                                step="0.01"
                                min="1"
                                placeholder="Enter amount"
                                required
                                class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:outline-none focus:border-bkash"
                            />
                            <button
                                type="submit"
                                :disabled="paymentLoading"
                                class="w-full py-2 bg-bkash text-white rounded-lg font-bold hover:bg-bkash/90 transition disabled:opacity-50"
                            >
                                {{ paymentLoading ? 'Processing...' : 'Add Balance' }}
                            </button>
                        </form>
                    </div>
                </div>
                
                <div v-else class="text-center py-8">
                    <p class="text-slate-400">Loading wallet...</p>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="glass-card rounded-2xl p-6">
                <h3 class="text-lg font-bold text-white mb-4">Quick Actions</h3>
                <div class="space-y-3">
                    <button
                        @click="showTransactions = true"
                        class="w-full py-2 bg-white/5 hover:bg-white/10 border border-white/10 rounded-lg text-white transition"
                    >
                        View History
                    </button>
                    <button
                        @click="downloadStatement"
                        :disabled="statementLoading"
                        class="w-full py-2 bg-blue-500/10 hover:bg-blue-500/20 border border-blue-500/20 rounded-lg text-blue-400 transition disabled:opacity-50"
                    >
                        {{ statementLoading ? 'Generating...' : 'Download Statement' }}
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Transaction History -->
        <TransactionHistory
            v-if="showTransactions"
            @close="showTransactions = false"
        />
    </div>
</template>

<script>
import { ref, onMounted } from 'vue';
import axios from 'axios';
import TransactionHistory from '../components/TransactionHistory.vue';

export default {
    name: 'Dashboard',
    components: {
        TransactionHistory,
    },
    setup() {
        const wallet = ref(null);
        const phoneNumber = ref('');
        const amount = ref('');
        const agreementLoading = ref(false);
        const paymentLoading = ref(false);
        const statementLoading = ref(false);
        const showTransactions = ref(false);
        
        const formatAmount = (amount) => {
            return parseFloat(amount || 0).toFixed(2);
        };
        
        const loadWallet = async () => {
            try {
                const response = await axios.get('/api/wallet');
                wallet.value = response.data.wallet;
            } catch (error) {
                console.error('Failed to load wallet:', error);
            }
        };
        
        const createAgreement = async () => {
            agreementLoading.value = true;
            try {
                const response = await axios.post('/api/wallet/agreement/create', {
                    phone: phoneNumber.value,
                });
                
                if (response.data.paymentID) {
                    // Redirect to bKash payment page
                    if (response.data.bkashURL) {
                        window.location.href = response.data.bkashURL;
                    } else {
                        // Poll for agreement execution
                        setTimeout(() => {
                            executeAgreement(response.data.paymentID);
                        }, 2000);
                    }
                }
            } catch (error) {
                alert(error.response?.data?.error || 'Failed to create agreement');
            } finally {
                agreementLoading.value = false;
            }
        };
        
        const executeAgreement = async (paymentID) => {
            try {
                await axios.post('/api/wallet/agreement/execute', { paymentID });
                await loadWallet();
            } catch (error) {
                console.error('Failed to execute agreement:', error);
            }
        };
        
        const addBalance = async () => {
            paymentLoading.value = true;
            try {
                const response = await axios.post('/api/wallet/balance/add', {
                    amount: amount.value,
                });
                
                if (response.data.paymentID) {
                    if (response.data.bkashURL) {
                        window.location.href = response.data.bkashURL;
                    } else {
                        setTimeout(() => {
                            executePayment(response.data.paymentID);
                        }, 2000);
                    }
                }
            } catch (error) {
                alert(error.response?.data?.error || 'Failed to add balance');
            } finally {
                paymentLoading.value = false;
            }
        };
        
        const executePayment = async (paymentID) => {
            try {
                await axios.post('/api/wallet/payment/execute', { paymentID });
                amount.value = '';
                await loadWallet();
                alert('Payment successful!');
            } catch (error) {
                alert(error.response?.data?.error || 'Payment failed');
            }
        };
        
        const downloadStatement = async () => {
            statementLoading.value = true;
            try {
                const response = await axios.get('/api/transactions/statement/download', {
                    responseType: 'blob',
                });
                
                const url = window.URL.createObjectURL(new Blob([response.data]));
                const link = document.createElement('a');
                link.href = url;
                link.setAttribute('download', `statement-${new Date().toISOString().split('T')[0]}.pdf`);
                document.body.appendChild(link);
                link.click();
                link.remove();
            } catch (error) {
                alert('Failed to download statement');
            } finally {
                statementLoading.value = false;
            }
        };
        
        onMounted(() => {
            loadWallet();
            
            // Handle callback from bKash
            const urlParams = new URLSearchParams(window.location.search);
            const agreementPaymentID = urlParams.get('agreement');
            const paymentID = urlParams.get('payment');
            
            if (agreementPaymentID && agreementPaymentID !== 'failed') {
                executeAgreement(agreementPaymentID);
                window.history.replaceState({}, document.title, '/');
            }
            
            if (paymentID && paymentID !== 'failed' && paymentID !== 'cancelled') {
                executePayment(paymentID);
                window.history.replaceState({}, document.title, '/');
            }
        });
        
        return {
            wallet,
            phoneNumber,
            amount,
            agreementLoading,
            paymentLoading,
            statementLoading,
            showTransactions,
            formatAmount,
            createAgreement,
            addBalance,
            downloadStatement,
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
