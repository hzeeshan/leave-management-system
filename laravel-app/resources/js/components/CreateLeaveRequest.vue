<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-2xl font-bold text-gray-900">New Leave Request</h1>
      <p class="mt-1 text-sm text-gray-600">Submit a new leave request for approval</p>
    </div>

    <form @submit.prevent="submitRequest" class="card space-y-6">
      <div>
        <label for="leave_type_id" class="form-label">Leave Type</label>
        <select
          id="leave_type_id"
          v-model="form.leave_type_id"
          required
          class="form-input"
        >
          <option value="">Select leave type...</option>
          <option
            v-for="type in leaveTypes"
            :key="type.id"
            :value="type.id"
          >
            {{ type.name }} ({{ type.max_days_per_year }} days max)
          </option>
        </select>
      </div>

      <div class="grid grid-cols-2 gap-4">
        <div>
          <label for="start_date" class="form-label">Start Date</label>
          <input
            id="start_date"
            v-model="form.start_date"
            type="date"
            required
            class="form-input"
          />
        </div>
        <div>
          <label for="end_date" class="form-label">End Date</label>
          <input
            id="end_date"
            v-model="form.end_date"
            type="date"
            required
            class="form-input"
          />
        </div>
      </div>

      <div>
        <label for="reason" class="form-label">Reason (Optional)</label>
        <textarea
          id="reason"
          v-model="form.reason"
          rows="3"
          class="form-input"
          placeholder="Please provide a reason for your leave request..."
        />
      </div>

      <div v-if="error" class="rounded-md bg-red-50 p-4">
        <p class="text-sm text-red-800">{{ error }}</p>
      </div>

      <div class="flex justify-end space-x-3">
        <router-link to="/leave-requests" class="btn-secondary">
          Cancel
        </router-link>
        <button
          type="submit"
          :disabled="isSubmitting"
          class="btn-primary"
        >
          <span v-if="isSubmitting">Submitting...</span>
          <span v-else>Submit Request</span>
        </button>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import axios from '../utils/axios';

const router = useRouter();

const form = ref({
  leave_type_id: '',
  start_date: '',
  end_date: '',
  reason: ''
});

const leaveTypes = ref([]);
const error = ref('');
const isSubmitting = ref(false);

const fetchLeaveTypes = async () => {
  try {
    const response = await axios.get('/api/leave-types');
    leaveTypes.value = response.data;
  } catch (error) {
    console.error('Error fetching leave types:', error);
  }
};

const submitRequest = async () => {
  error.value = '';
  isSubmitting.value = true;

  try {
    await axios.post('/api/leave-requests', form.value);
    router.push('/leave-requests');
  } catch (err) {
    if (err.response?.data?.message) {
      error.value = err.response.data.message;
    } else {
      error.value = 'An error occurred. Please try again.';
    }
  } finally {
    isSubmitting.value = false;
  }
};

onMounted(() => {
  fetchLeaveTypes();
});
</script>