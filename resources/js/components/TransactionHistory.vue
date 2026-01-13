<template>
    <div class="glass-card rounded-2xl p-6">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-white">Transaction History</h2>
            <button
                @click="$emit('close')"
                class="px-4 py-2 bg-white/5 hover:bg-white/10 border border-white/10 rounded-lg text-white transition"
            >
                Close
            </button>
        </div>
        
        <div v-if="loading" class="text-center py-8">
            <p class="text-slate-400">Loading transactions...</p>
        </div>
        
        <div v-else-if="transactions.length === 0" class="text-center py-8">
            <p class="text-slate-400">No transactions found</p>
        </div>
        
        <div v-else class="space-y-4">
            <div
                v-for="transaction in transactions"
                :key="transaction.id"
                class="bg-white/5 rounded-lg p-4 border border-white/10"
            >
                <div class="flex justify-between items-start">
                    <div class="flex-1">
                        <div class="flex items-center gap-3 mb-2">
                            <span
                                :class="[
                                    'px-3 py-1 rounded text-xs font-bold',
                                    getTypeClass(transaction.type)
                                ]"
                            >
                                {{ transaction.type.toUpperCase() }}
                            </span>
                            <span
                                :class="[
                                    'px-3 py-1 rounded text-xs font-bold',
                                    getStatusClass(transaction.status)
                                ]"
                            >
                                {{ transaction.status.toUpperCase() }}
                            </span>
                        </div>
                        <p class="text-sm text-slate-300 mb-1">{{ transaction.description || 'N/A' }}</p>
                        <p class="text-xs text-slate-500">{{ formatDate(transaction.created_at) }}</p>
                    </div>
                    <div class="text-right">
                        <div
                            :class="[
                                'text-xl font-bold',
                                transaction.type === 'credit' ? 'text-emerald-400' : 'text-rose-400'
                            ]"
                        >
                            {{ transaction.type === 'credit' ? '+' : '-' }}৳{{ formatAmount(transaction.amount) }}
                        </div>
                        <button
                            v-if="canRefund(transaction)"
                            @click="initiateRefund(transaction)"
                            class="mt-2 text-xs text-bkash hover:underline"
                        >
                            Refund
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Pagination -->
            <div v-if="pagination" class="flex justify-center gap-2 mt-6">
                <button
                    @click="loadPage(pagination.current_page - 1)"
                    :disabled="!pagination.prev_page_url"
                    class="px-4 py-2 bg-white/5 hover:bg-white/10 border border-white/10 rounded-lg text-white transition disabled:opacity-50"
                >
                    Previous
                </button>
                <span class="px-4 py-2 text-slate-400">
                    Page {{ pagination.current_page }} of {{ pagination.last_page }}
                </span>
                <button
                    @click="loadPage(pagination.current_page + 1)"
                    :disabled="!pagination.next_page_url"
                    class="px-4 py-2 bg-white/5 hover:bg-white/10 border border-white/10 rounded-lg text-white transition disabled:opacity-50"
                >
                    Next
                </button>
            </div>
        </div>
        
        <!-- Refund Modal -->
        <div
            v-if="showRefundModal"
            class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
            @click.self="showRefundModal = false"
        >
            <div class="bg-dark-card rounded-2xl p-6 max-w-md w-full mx-4">
                <h3 class="text-xl font-bold text-white mb-4">Process Refund</h3>
                <form @submit.prevent="processRefund" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-2">Amount</label>
                        <input
                            v-model="refundAmount"
                            type="number"
                            step="0.01"
                            :max="selectedTransaction.amount"
                            required
                            class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:outline-none focus:border-bkash"
                        />
                        <p class="text-xs text-slate-400 mt-1">Max: ৳{{ formatAmount(selectedTransaction.amount) }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-2">Reason</label>
                        <textarea
                            v-model="refundReason"
                            required
                            rows="3"
                            class="w-full px-4 py-2 bg-white/5 border border-white/10 rounded-lg text-white focus:outline-none focus:border-bkash"
                        ></textarea>
                    </div>
                    <div class="flex gap-3">
                        <button
                            type="button"
                            @click="showRefundModal = false"
                            class="flex-1 py-2 bg-white/5 hover:bg-white/10 border border-white/10 rounded-lg text-white transition"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="refundLoading"
                            class="flex-1 py-2 bg-bkash text-white rounded-lg font-bold hover:bg-bkash/90 transition disabled:opacity-50"
                        >
                            {{ refundLoading ? 'Processing...' : 'Process Refund' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

<script>
import { ref, onMounted } from 'vue';
import axios from 'axios';

export default {
    name: 'TransactionHistory',
    emits: ['close'],
    setup() {
        const transactions = ref([]);
        const pagination = ref(null);
        const loading = ref(false);
        const showRefundModal = ref(false);
        const selectedTransaction = ref(null);
        const refundAmount = ref('');
        const refundReason = ref('');
        const refundLoading = ref(false);
        
        const formatAmount = (amount) => {
            return parseFloat(amount || 0).toFixed(2);
        };
        
        const formatDate = (date) => {
            return new Date(date).toLocaleString();
        };
        
        const getTypeClass = (type) => {
            const classes = {
                credit: 'bg-emerald-500/20 text-emerald-400',
                debit: 'bg-rose-500/20 text-rose-400',
                refund: 'bg-orange-500/20 text-orange-400',
            };
            return classes[type] || 'bg-slate-500/20 text-slate-400';
        };
        
        const getStatusClass = (status) => {
            const classes = {
                success: 'bg-emerald-500/20 text-emerald-400',
                pending: 'bg-yellow-500/20 text-yellow-400',
                failed: 'bg-rose-500/20 text-rose-400',
                cancelled: 'bg-slate-500/20 text-slate-400',
            };
            return classes[status] || 'bg-slate-500/20 text-slate-400';
        };
        
        const canRefund = (transaction) => {
            return (
                transaction.type === 'credit' &&
                transaction.status === 'success' &&
                transaction.payment_id &&
                transaction.trx_id
            );
        };
        
        const loadTransactions = async (page = 1) => {
            loading.value = true;
            try {
                const response = await axios.get(`/api/transactions?page=${page}`);
                transactions.value = response.data.data;
                pagination.value = {
                    current_page: response.data.current_page,
                    last_page: response.data.last_page,
                    prev_page_url: response.data.prev_page_url,
                    next_page_url: response.data.next_page_url,
                };
            } catch (error) {
                console.error('Failed to load transactions:', error);
            } finally {
                loading.value = false;
            }
        };
        
        const loadPage = (page) => {
            loadTransactions(page);
        };
        
        const initiateRefund = (transaction) => {
            selectedTransaction.value = transaction;
            refundAmount.value = transaction.amount;
            showRefundModal.value = true;
        };
        
        const processRefund = async () => {
            refundLoading.value = true;
            try {
                await axios.post('/api/wallet/refund', {
                    transaction_id: selectedTransaction.value.id,
                    amount: refundAmount.value,
                    reason: refundReason.value,
                });
                
                alert('Refund processed successfully');
                showRefundModal.value = false;
                await loadTransactions(pagination.value?.current_page || 1);
            } catch (error) {
                alert(error.response?.data?.error || 'Failed to process refund');
            } finally {
                refundLoading.value = false;
            }
        };
        
        onMounted(() => {
            loadTransactions();
        });
        
        return {
            transactions,
            pagination,
            loading,
            showRefundModal,
            selectedTransaction,
            refundAmount,
            refundReason,
            refundLoading,
            formatAmount,
            formatDate,
            getTypeClass,
            getStatusClass,
            canRefund,
            loadPage,
            initiateRefund,
            processRefund,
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
