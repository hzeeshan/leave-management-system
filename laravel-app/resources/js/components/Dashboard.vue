<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>
      <p class="mt-1 text-sm text-gray-600">Welcome back, {{ authStore.user?.name }}!</p>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
      <div class="card">
        <dt class="text-sm font-medium text-gray-500">Total Requests</dt>
        <dd class="mt-1 text-3xl font-semibold text-gray-900">{{ stats.totalRequests }}</dd>
      </div>
      <div class="card">
        <dt class="text-sm font-medium text-gray-500">Pending</dt>
        <dd class="mt-1 text-3xl font-semibold text-yellow-600">{{ stats.pendingRequests }}</dd>
      </div>
      <div class="card">
        <dt class="text-sm font-medium text-gray-500">Approved</dt>
        <dd class="mt-1 text-3xl font-semibold text-green-600">{{ stats.approvedRequests }}</dd>
      </div>
      <div class="card">
        <dt class="text-sm font-medium text-gray-500">Days Used</dt>
        <dd class="mt-1 text-3xl font-semibold text-blue-600">{{ stats.daysUsed }}</dd>
      </div>
    </div>

    <!-- Recent Requests -->
    <div class="card">
      <h2 class="text-lg font-medium text-gray-900 mb-4">Recent Leave Requests</h2>
      <div v-if="recentRequests.length > 0" class="space-y-3">
        <div
          v-for="request in recentRequests"
          :key="request.id"
          class="flex items-center justify-between p-4 border rounded-lg"
        >
          <div class="flex-1">
            <p class="font-medium text-gray-900">{{ request.leave_type?.name }}</p>
            <p class="text-sm text-gray-600">
              {{ formatDate(request.start_date) }} - {{ formatDate(request.end_date) }}
              ({{ request.days_requested }} days)
            </p>
          </div>
          <span :class="getStatusClass(request.status)" class="status-badge">
            {{ request.status }}
          </span>
        </div>
      </div>
      <div v-else class="text-center py-8">
        <p class="text-gray-500">No leave requests found</p>
        <router-link to="/leave-requests/create" class="btn-primary mt-4 inline-block">
          Create Your First Request
        </router-link>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useAuthStore } from '../stores/auth';
import axios from '../utils/axios';

const authStore = useAuthStore();

const stats = ref({
  totalRequests: 0,
  pendingRequests: 0,
  approvedRequests: 0,
  daysUsed: 0
});

const recentRequests = ref([]);

const fetchDashboardData = async () => {
  try {
    const [requestsResponse] = await Promise.all([
      axios.get('/api/leave-requests?limit=5')
    ]);

    const requests = requestsResponse.data.data || [];
    recentRequests.value = requests;

    stats.value = {
      totalRequests: requests.length,
      pendingRequests: requests.filter(r => r.status === 'pending').length,
      approvedRequests: requests.filter(r => r.status === 'approved').length,
      daysUsed: requests
        .filter(r => r.status === 'approved')
        .reduce((sum, r) => sum + r.days_requested, 0)
    };
  } catch (error) {
    console.error('Error fetching dashboard data:', error);
  }
};

const formatDate = (dateString) => {
  return new Date(dateString).toLocaleDateString();
};

const getStatusClass = (status) => {
  return `status-${status}`;
};

onMounted(() => {
  fetchDashboardData();
});
</script>