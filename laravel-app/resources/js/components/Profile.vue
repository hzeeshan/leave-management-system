<template>
  <div class="space-y-6">
    <div>
      <h1 class="text-2xl font-bold text-gray-900">Profile</h1>
      <p class="mt-1 text-sm text-gray-600">Manage your personal information</p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
      <!-- Profile Information -->
      <form @submit.prevent="updateProfile" class="card">
        <h2 class="text-lg font-medium text-gray-900 mb-4">Personal Information</h2>
        <div class="space-y-4">
          <div>
            <label for="name" class="form-label">Full Name</label>
            <input
              id="name"
              v-model="profileForm.name"
              type="text"
              required
              class="form-input"
            />
          </div>
          <div>
            <label for="email" class="form-label">Email</label>
            <input
              id="email"
              v-model="profileForm.email"
              type="email"
              required
              class="form-input"
            />
          </div>
          <div>
            <label for="department" class="form-label">Department</label>
            <input
              id="department"
              v-model="profileForm.department"
              type="text"
              class="form-input"
            />
          </div>
          <div>
            <label for="position" class="form-label">Position</label>
            <input
              id="position"
              v-model="profileForm.position"
              type="text"
              class="form-input"
            />
          </div>
          <div class="flex justify-end">
            <button type="submit" class="btn-primary">
              Update Profile
            </button>
          </div>
        </div>
      </form>

      <!-- Change Password -->
      <form @submit.prevent="changePassword" class="card">
        <h2 class="text-lg font-medium text-gray-900 mb-4">Change Password</h2>
        <div class="space-y-4">
          <div>
            <label for="current_password" class="form-label">Current Password</label>
            <input
              id="current_password"
              v-model="passwordForm.current_password"
              type="password"
              required
              class="form-input"
            />
          </div>
          <div>
            <label for="password" class="form-label">New Password</label>
            <input
              id="password"
              v-model="passwordForm.password"
              type="password"
              required
              class="form-input"
            />
          </div>
          <div>
            <label for="password_confirmation" class="form-label">Confirm New Password</label>
            <input
              id="password_confirmation"
              v-model="passwordForm.password_confirmation"
              type="password"
              required
              class="form-input"
            />
          </div>
          <div class="flex justify-end">
            <button type="submit" class="btn-primary">
              Change Password
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useAuthStore } from '../stores/auth';

const authStore = useAuthStore();

const profileForm = ref({
  name: '',
  email: '',
  department: '',
  position: ''
});

const passwordForm = ref({
  current_password: '',
  password: '',
  password_confirmation: ''
});

const updateProfile = async () => {
  try {
    await authStore.updateProfile(profileForm.value);
    alert('Profile updated successfully!');
  } catch (error) {
    console.error('Error updating profile:', error);
    alert('Error updating profile');
  }
};

const changePassword = async () => {
  try {
    await authStore.changePassword(passwordForm.value);
    passwordForm.value = {
      current_password: '',
      password: '',
      password_confirmation: ''
    };
    alert('Password changed successfully!');
  } catch (error) {
    console.error('Error changing password:', error);
    alert('Error changing password');
  }
};

onMounted(() => {
  if (authStore.user) {
    profileForm.value = {
      name: authStore.user.name || '',
      email: authStore.user.email || '',
      department: authStore.user.department || '',
      position: authStore.user.position || ''
    };
  }
});
</script>