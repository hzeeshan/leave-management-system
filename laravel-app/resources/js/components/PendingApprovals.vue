<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-2xl font-bold text-gray-900">Pending Approvals</h1>
      <p class="mt-1 text-sm text-gray-600">Review and approve leave requests</p>
    </div>

    <div class="card">
      <div v-if="requests.length > 0" class="space-y-4">
        <div
          v-for="request in requests"
          :key="request.id"
          class="border rounded-lg p-4"
        >
          <div class="space-y-3">
            <div class="flex items-start justify-between">
              <div>
                <h3 class="font-medium text-gray-900">{{ request.user?.name }}</h3>
                <p class="text-sm text-gray-600">{{ request.user?.department }}</p>
              </div>
              <span class="status-badge status-pending">{{ request.status }}</span>
            </div>
            
            <div class="bg-gray-50 p-3 rounded">
              <p class="font-medium text-sm">{{ request.leave_type?.name }}</p>
              <p class="text-sm text-gray-600">
                {{ formatDate(request.start_date) }} - {{ formatDate(request.end_date) }}
                ({{ request.days_requested }} days)
              </p>
              <p v-if="request.reason" class="text-sm text-gray-600 mt-1">
                Reason: {{ request.reason }}
              </p>
            </div>
            
            <div class="flex justify-end space-x-3">
              <button
                @click="approveRequest(request)"
                class="btn-primary text-sm"
              >
                Approve
              </button>
              <button
                @click="rejectRequest(request)"
                class="px-3 py-1 bg-red-600 text-white rounded text-sm hover:bg-red-700"
              >
                Reject
              </button>
            </div>
          </div>
        </div>
      </div>
      <div v-else class="text-center py-12">
        <p class="text-gray-500">No pending approvals</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import axios from '../utils/axios';

const requests = ref([]);

const fetchPendingRequests = async () => {
  try {
    const response = await axios.get('/api/pending-approvals');
    requests.value = response.data.data || [];
  } catch (error) {
    console.error('Error fetching pending requests:', error);
  }
};

const approveRequest = async (request) => {
  try {
    await axios.post(`/api/leave-requests/${request.id}/approve`);
    await fetchPendingRequests();
  } catch (error) {
    console.error('Error approving request:', error);
  }
};

const rejectRequest = async (request) => {
  const notes = prompt('Please provide a reason for rejection:');
  if (!notes) return;

  try {
    await axios.post(`/api/leave-requests/${request.id}/reject`, {
      approval_notes: notes
    });
    await fetchPendingRequests();
  } catch (error) {
    console.error('Error rejecting request:', error);
  }
};

const formatDate = (dateString) => {
  return new Date(dateString).toLocaleDateString();
};

onMounted(() => {
  fetchPendingRequests();
});
</script>