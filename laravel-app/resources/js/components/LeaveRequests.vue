<template>
  <div class="space-y-6">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-900">My Leave Requests</h1>
      <router-link to="/leave-requests/create" class="btn-primary">
        New Request
      </router-link>
    </div>

    <div class="card">
      <div v-if="requests.length > 0" class="space-y-4">
        <div
          v-for="request in requests"
          :key="request.id"
          class="border rounded-lg p-4"
        >
          <div class="flex items-start justify-between">
            <div class="flex-1">
              <h3 class="font-medium text-gray-900">{{ request.leave_type?.name }}</h3>
              <p class="text-sm text-gray-600 mt-1">
                {{ formatDate(request.start_date) }} - {{ formatDate(request.end_date) }}
                ({{ request.days_requested }} days)
              </p>
              <p v-if="request.reason" class="text-sm text-gray-600 mt-1">
                {{ request.reason }}
              </p>
            </div>
            <span :class="getStatusClass(request.status)" class="status-badge">
              {{ request.status }}
            </span>
          </div>
        </div>
      </div>
      <div v-else class="text-center py-12">
        <p class="text-gray-500">No leave requests found</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import axios from '../utils/axios';

const requests = ref([]);

const fetchRequests = async () => {
  try {
    const response = await axios.get('/api/leave-requests');
    requests.value = response.data.data || [];
  } catch (error) {
    console.error('Error fetching requests:', error);
  }
};

const formatDate = (dateString) => {
  return new Date(dateString).toLocaleDateString();
};

const getStatusClass = (status) => {
  return `status-${status}`;
};

onMounted(() => {
  fetchRequests();
});
</script>