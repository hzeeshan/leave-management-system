<template>
  <div class="space-y-6">
    <div class="flex justify-between items-center">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Analytics Dashboard</h1>
        <p class="mt-1 text-sm text-gray-600">Leave statistics and insights for {{ selectedYear }}</p>
      </div>
      
      <!-- Year Selector -->
      <div class="flex items-center space-x-4">
        <label class="text-sm font-medium text-gray-700">Year:</label>
        <select 
          v-model="selectedYear" 
          @change="fetchAnalytics"
          class="form-input"
        >
          <option v-for="year in availableYears" :key="year" :value="year">{{ year }}</option>
        </select>
        <button 
          @click="exportCSV" 
          class="btn-secondary"
          :disabled="loading"
        >
          Export CSV
        </button>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="flex justify-center py-8">
      <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary-600"></div>
    </div>

    <!-- Error State -->
    <div v-else-if="error" class="bg-red-50 border border-red-200 rounded-lg p-4">
      <p class="text-red-600">{{ error }}</p>
      <button @click="fetchAnalytics" class="btn-primary mt-2">Retry</button>
    </div>

    <!-- Analytics Content -->
    <div v-else class="space-y-6">
      <!-- Overview Stats -->
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center">
                <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                  <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
              </div>
            </div>
            <div class="ml-4">
              <dt class="text-sm font-medium text-gray-500">Total Requests</dt>
              <dd class="text-2xl font-bold text-gray-900">{{ analytics.overview?.total_requests || 0 }}</dd>
            </div>
          </div>
        </div>
        
        <div class="card">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <div class="w-8 h-8 bg-yellow-500 rounded-full flex items-center justify-center">
                <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/>
                </svg>
              </div>
            </div>
            <div class="ml-4">
              <dt class="text-sm font-medium text-gray-500">Pending</dt>
              <dd class="text-2xl font-bold text-yellow-600">{{ analytics.overview?.pending_requests || 0 }}</dd>
            </div>
          </div>
        </div>
        
        <div class="card">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <div class="w-8 h-8 bg-green-500 rounded-full flex items-center justify-center">
                <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                </svg>
              </div>
            </div>
            <div class="ml-4">
              <dt class="text-sm font-medium text-gray-500">Approved</dt>
              <dd class="text-2xl font-bold text-green-600">{{ analytics.overview?.approved_requests || 0 }}</dd>
            </div>
          </div>
        </div>
        
        <div class="card">
          <div class="flex items-center">
            <div class="flex-shrink-0">
              <div class="w-8 h-8 bg-purple-500 rounded-full flex items-center justify-center">
                <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                </svg>
              </div>
            </div>
            <div class="ml-4">
              <dt class="text-sm font-medium text-gray-500">Total Days</dt>
              <dd class="text-2xl font-bold text-purple-600">{{ analytics.overview?.total_days_taken || 0 }}</dd>
            </div>
          </div>
        </div>
      </div>

      <!-- Leave Type Breakdown -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Leave Types Chart -->
        <div class="card">
          <h2 class="text-lg font-medium text-gray-900 mb-4">Leave Type Usage</h2>
          <div v-if="analytics.leaveTypes?.length > 0" class="space-y-4">
            <div v-for="type in analytics.leaveTypes" :key="type.type" class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
              <div class="flex items-center">
                <div class="w-4 h-4 rounded-full mr-3" :class="getTypeColor(type.type)"></div>
                <div>
                  <h3 class="font-medium text-gray-900 capitalize">{{ type.type }}</h3>
                  <p class="text-sm text-gray-500">{{ type.approved_requests }}/{{ type.total_requests }} approved</p>
                </div>
              </div>
              <div class="text-right">
                <p class="text-lg font-bold text-gray-900">{{ type.total_days }}</p>
                <p class="text-sm text-gray-500">{{ type.percentage_of_total }}% of total</p>
              </div>
            </div>
          </div>
          <div v-else class="text-center py-8 text-gray-500">
            No leave type data available
          </div>
        </div>

        <!-- Peak Periods -->
        <div class="card">
          <h2 class="text-lg font-medium text-gray-900 mb-4">Peak Periods</h2>
          <div v-if="analytics.peakPeriods" class="space-y-4">
            <!-- Peak Months -->
            <div>
              <h3 class="font-medium text-gray-700 mb-2">Busiest Months</h3>
              <div class="space-y-2">
                <div 
                  v-for="(month, index) in analytics.peakPeriods.peak_months?.slice(0, 3)" 
                  :key="month.month" 
                  class="flex justify-between items-center p-2 bg-blue-50 rounded"
                >
                  <span class="text-sm font-medium">{{ month.month_name }}</span>
                  <span class="text-sm text-blue-600">{{ month.request_count }} requests</span>
                </div>
              </div>
            </div>

            <!-- Seasonal Insights -->
            <div>
              <h3 class="font-medium text-gray-700 mb-2">Seasonal Breakdown</h3>
              <div class="space-y-2">
                <div 
                  v-for="(data, season) in analytics.peakPeriods.seasonal_insights" 
                  :key="season"
                  class="flex justify-between items-center p-2 bg-green-50 rounded"
                >
                  <span class="text-sm font-medium">{{ season }}</span>
                  <span class="text-sm text-green-600">{{ data.request_count }} requests</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Monthly Trends -->
      <div class="card">
        <h2 class="text-lg font-medium text-gray-900 mb-4">Monthly Trends</h2>
        <div v-if="analytics.monthlyTrends?.length > 0" class="overflow-x-auto">
          <div class="flex space-x-4 pb-4" style="min-width: 800px;">
            <div 
              v-for="month in analytics.monthlyTrends" 
              :key="month.month"
              class="flex-1 min-w-0 bg-gray-50 rounded-lg p-4"
            >
              <div class="text-center">
                <h3 class="text-sm font-medium text-gray-900">{{ month.month_name }}</h3>
                <div class="mt-2 space-y-1">
                  <p class="text-xs text-gray-600">Total: {{ month.total_requests }}</p>
                  <p class="text-xs text-green-600">Approved: {{ month.approved_requests }}</p>
                  <p class="text-xs text-yellow-600">Pending: {{ month.pending_requests }}</p>
                  <p class="text-xs text-red-600">Rejected: {{ month.rejected_requests }}</p>
                  <div class="mt-2 pt-2 border-t border-gray-200">
                    <p class="text-lg font-bold text-blue-600">{{ month.total_days }}</p>
                    <p class="text-xs text-gray-500">days taken</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div v-else class="text-center py-8 text-gray-500">
          No monthly trend data available
        </div>
      </div>

      <!-- Actions -->
      <div class="flex justify-end space-x-4">
        <button @click="fetchAnalytics" class="btn-secondary" :disabled="loading">
          Refresh Data
        </button>
        <button @click="generateReport" class="btn-primary" :disabled="loading">
          Generate Report
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import axios from '../utils/axios';

const loading = ref(false);
const error = ref(null);
const selectedYear = ref(new Date().getFullYear());
const availableYears = ref([2023, 2024, 2025]);

const analytics = ref({
  overview: null,
  leaveTypes: [],
  peakPeriods: null,
  monthlyTrends: []
});

const getTypeColor = (type) => {
  const colors = {
    vacation: 'bg-blue-500',
    sick: 'bg-red-500',
    personal: 'bg-green-500'
  };
  return colors[type] || 'bg-gray-500';
};

const fetchAnalytics = async () => {
  loading.value = true;
  error.value = null;
  
  try {
    const year = selectedYear.value;
    
    const [overviewRes, leaveTypesRes, peakPeriodsRes, monthlyTrendsRes] = await Promise.all([
      axios.get(`/api/analytics/overview?year=${year}`),
      axios.get(`/api/analytics/leave-types?year=${year}`),
      axios.get(`/api/analytics/peak-periods?year=${year}`),
      axios.get(`/api/analytics/trends/monthly?year=${year}`)
    ]);

    analytics.value = {
      overview: overviewRes.data,
      leaveTypes: leaveTypesRes.data,
      peakPeriods: peakPeriodsRes.data,
      monthlyTrends: monthlyTrendsRes.data
    };
  } catch (err) {
    error.value = 'Failed to load analytics data. Please check if the analytics service is running.';
    console.error('Analytics fetch error:', err);
  } finally {
    loading.value = false;
  }
};

const exportCSV = async () => {
  try {
    const response = await axios.get(`/api/reports/export/csv?year=${selectedYear.value}`, {
      responseType: 'blob'
    });
    
    const blob = new Blob([response.data], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `leave_data_${selectedYear.value}.csv`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    window.URL.revokeObjectURL(url);
  } catch (err) {
    console.error('Export error:', err);
    alert('Failed to export CSV. Please try again.');
  }
};

const generateReport = async () => {
  try {
    const response = await axios.get(`/api/reports/monthly/${selectedYear.value}/12`);
    // Report data would be processed here in production
    alert('Report generated successfully!');
  } catch (err) {
    console.error('Report generation error:', err);
    alert('Failed to generate report. Please try again.');
  }
};

onMounted(() => {
  fetchAnalytics();
});
</script>