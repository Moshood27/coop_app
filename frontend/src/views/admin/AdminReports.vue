<template>
  <div class="min-h-screen bg-slate-50 pb-32 font-sans">
    <header class="p-6 bg-white border-b sticky top-0 z-20 flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-black text-slate-800 tracking-tight">Reports & Exports</h1>
        <p class="text-[10px] font-bold text-indigo-600 uppercase tracking-[0.2em]">Data Generation Hub</p>
      </div>
      <button @click="$router.push('/admin/portal')" class="w-10 h-10 bg-slate-100 rounded-2xl flex items-center justify-center text-slate-500 hover:bg-slate-200 transition-colors">
        <span class="i-mdi-close text-xl"></span>
      </button>
    </header>

    <div class="p-6 space-y-6 max-w-2xl mx-auto">
      <!-- Report Cards -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Contributions Report Card -->
        <div class="bg-white p-6 rounded-[2.5rem] border border-slate-100 shadow-sm space-y-4">
          <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-2xl flex items-center justify-center">
              <span class="i-mdi-cash-plus text-2xl"></span>
            </div>
            <div>
              <h3 class="font-black text-slate-800 tracking-tight">Contributions</h3>
              <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Excel & PDF</p>
            </div>
          </div>
          
          <div class="space-y-3 pt-2">
            <div class="space-y-1">
              <label class="text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] ml-2">Purpose (Optional)</label>
              <select v-model="reports.contributions.purpose" class="w-full px-4 py-3 bg-slate-50 border-none rounded-2xl text-xs font-bold focus:ring-2 focus:ring-emerald-500 outline-none appearance-none">
                <option value="">All Contributions</option>
                <option value="passbook">Passbook Allocations</option>
                <option value="loan_repayment">Loan Repayments</option>
              </select>
            </div>

            <div class="space-y-1">
              <label class="text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] ml-2">Scheme (Optional)</label>
              <select v-model="reports.contributions.scheme_id" class="w-full px-4 py-3 bg-slate-50 border-none rounded-2xl text-xs font-bold focus:ring-2 focus:ring-emerald-500 outline-none appearance-none">
                <option :value="null">All Schemes</option>
                <option v-for="s in schemes" :key="s.id" :value="s.id">{{ s.name }}</option>
              </select>
            </div>

            <div v-if="isAdminUser" class="space-y-1">
              <label class="text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] ml-2">Branch</label>
              <select v-model="reports.contributions.branch_id" class="w-full px-4 py-3 bg-slate-50 border-none rounded-2xl text-xs font-bold focus:ring-2 focus:ring-emerald-500 outline-none appearance-none">
                <option :value="null">All Branches</option>
                <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
              </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div class="space-y-1">
                <label class="text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] ml-2">From</label>
                <input v-model="reports.contributions.from_date" type="date" class="w-full px-4 py-3 bg-slate-50 border-none rounded-2xl text-xs font-bold focus:ring-2 focus:ring-emerald-500 outline-none" />
              </div>
              <div class="space-y-1">
                <label class="text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] ml-2">To</label>
                <input v-model="reports.contributions.to_date" type="date" class="w-full px-4 py-3 bg-slate-50 border-none rounded-2xl text-xs font-bold focus:ring-2 focus:ring-emerald-500 outline-none" />
              </div>
            </div>

            <div class="flex gap-2 pt-2">
              <button @click="downloadReport('contributions', 'xlsx')" class="flex-1 bg-slate-800 text-white py-3 rounded-2xl text-[10px] font-black uppercase tracking-widest hover:bg-slate-900 transition-colors flex items-center justify-center gap-2 active:scale-[0.98]">
                <span class="i-mdi-file-excel text-base"></span> Excel
              </button>
              <button @click="downloadReport('contributions', 'pdf')" class="flex-1 bg-emerald-600 text-white py-3 rounded-2xl text-[10px] font-black uppercase tracking-widest hover:bg-emerald-700 transition-colors flex items-center justify-center gap-2 active:scale-[0.98]">
                <span class="i-mdi-file-pdf-box text-base"></span> PDF
              </button>
            </div>
          </div>
        </div>

        <!-- Wallet Transactions Card -->
        <div class="bg-white p-6 rounded-[2.5rem] border border-slate-100 shadow-sm space-y-4">
          <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-2xl flex items-center justify-center">
              <span class="i-mdi-swap-vertical text-2xl"></span>
            </div>
            <div>
              <h3 class="font-black text-slate-800 tracking-tight">Wallet Transactions</h3>
              <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Excel & PDF</p>
            </div>
          </div>
          
          <div class="space-y-3 pt-2">
            <div class="space-y-1">
              <label class="text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] ml-2">Source (Optional)</label>
              <select v-model="reports.wallet.source" class="w-full px-4 py-3 bg-slate-50 border-none rounded-2xl text-xs font-bold focus:ring-2 focus:ring-indigo-500 outline-none appearance-none">
                <option value="">All Sources</option>
                <option value="paystack">Paystack Credits</option>
                <option value="p2p_transfer">P2P Transfers</option>
                <option value="withdrawal">Withdrawals</option>
                <option value="contribution">Contributions</option>
              </select>
            </div>

            <div v-if="isAdminUser" class="space-y-1">
              <label class="text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] ml-2">Branch</label>
              <select v-model="reports.wallet.branch_id" class="w-full px-4 py-3 bg-slate-50 border-none rounded-2xl text-xs font-bold focus:ring-2 focus:ring-indigo-500 outline-none appearance-none">
                <option :value="null">All Branches</option>
                <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
              </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div class="space-y-1">
                <label class="text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] ml-2">From</label>
                <input v-model="reports.wallet.from_date" type="date" class="w-full px-4 py-3 bg-slate-50 border-none rounded-2xl text-xs font-bold focus:ring-2 focus:ring-indigo-500 outline-none" />
              </div>
              <div class="space-y-1">
                <label class="text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] ml-2">To</label>
                <input v-model="reports.wallet.to_date" type="date" class="w-full px-4 py-3 bg-slate-50 border-none rounded-2xl text-xs font-bold focus:ring-2 focus:ring-indigo-500 outline-none" />
              </div>
            </div>

            <div class="flex gap-2 pt-2">
              <button @click="downloadReport('wallet', 'xlsx')" class="flex-1 bg-slate-800 text-white py-3 rounded-2xl text-[10px] font-black uppercase tracking-widest hover:bg-slate-900 transition-colors flex items-center justify-center gap-2 active:scale-[0.98]">
                <span class="i-mdi-file-excel text-base"></span> Excel
              </button>
              <button @click="downloadReport('wallet', 'pdf')" class="flex-1 bg-indigo-600 text-white py-3 rounded-2xl text-[10px] font-black uppercase tracking-widest hover:bg-indigo-700 transition-colors flex items-center justify-center gap-2 active:scale-[0.98]">
                <span class="i-mdi-file-pdf-box text-base"></span> PDF
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Help Section -->
      <section class="bg-indigo-900 rounded-[2.5rem] p-8 text-white relative overflow-hidden shadow-xl shadow-indigo-100">
        <div class="absolute -right-10 -bottom-10 opacity-10 text-[10rem]">
          <span class="i-mdi-information-outline"></span>
        </div>
        <div class="relative z-10 space-y-4">
          <h3 class="text-xl font-black tracking-tight">Report Insights</h3>
          <p class="text-indigo-200 text-sm leading-relaxed">
            These reports include branch-level totals and grand totals automatically calculated based on your selected date range.
            Excel exports are ideal for further data analysis, while PDF exports are ready for official presentation.
          </p>
          <div class="flex items-center gap-2 text-indigo-300">
            <span class="i-mdi-shield-check text-xl text-emerald-400"></span>
            <span class="text-[10px] font-black uppercase tracking-widest">Authorized Staff Only</span>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import axios from '../../http.js'

const branches = ref([])
const schemes = ref([])
const isAdminUser = ref(localStorage.getItem('is_admin') === 'true')

const today = new Date().toISOString().split('T')[0]
const startOfYear = new Date(new Date().getFullYear(), 0, 1).toISOString().split('T')[0]

const reports = ref({
  contributions: {
    purpose: '',
    scheme_id: null,
    branch_id: null,
    from_date: startOfYear,
    to_date: today
  },
  wallet: {
    source: '',
    branch_id: null,
    from_date: startOfYear,
    to_date: today
  }
})

const fetchBranches = async () => {
  try {
    const token = localStorage.getItem('admin_token')
    const { data } = await axios.get('/api/branches', {
      headers: { Authorization: `Bearer ${token}` }
    })
    branches.value = data
  } catch (e) {
    console.error('Failed to fetch branches', e)
  }
}

const fetchSchemes = async () => {
  try {
    const token = localStorage.getItem('admin_token')
    const { data } = await axios.get('/api/schemes', {
      headers: { Authorization: `Bearer ${token}` }
    })
    schemes.value = data
  } catch (e) {
    console.error('Failed to fetch schemes', e)
  }
}

const downloadReport = (type, format) => {
  const token = localStorage.getItem('admin_token')
  const baseUrl = axios.defaults.baseURL || ''
  const params = new URLSearchParams()
  
  const reportData = reports.value[type]
  for (const key in reportData) {
    if (reportData[key] !== null && reportData[key] !== '') {
      params.append(key, reportData[key])
    }
  }
  params.append('format', format)
  params.append('token', token)
  
  const endpoint = type === 'contributions' 
    ? '/api/admin/reports/export-contributions' 
    : '/api/admin/reports/export-wallet-transactions'
    
  window.open(`${baseUrl}${endpoint}?${params.toString()}`, '_blank')
}

onMounted(() => {
  fetchBranches()
  fetchSchemes()
})
</script>
