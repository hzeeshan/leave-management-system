<template>
  <div
    class="flex justify-center items-center px-4 py-12 min-h-screen bg-gray-50 sm:px-6 lg:px-8"
  >
    <div class="space-y-8 w-full max-w-md">
      <div>
        <h2 class="mt-6 text-3xl font-extrabold text-center text-gray-900">
          Sign in to your account
        </h2>
        <p class="mt-2 text-sm text-center text-gray-600">
          Or
          <button
            @click="showRegister = !showRegister"
            class="font-medium text-primary-600 hover:text-primary-500"
          >
            create a new account
          </button>
        </p>
      </div>

      <form class="mt-8 space-y-6" @submit.prevent="handleSubmit">
        <div v-show="showRegister" class="space-y-4">
          <div>
            <label for="name" class="form-label">Full Name</label>
            <input
              id="name"
              v-model="form.name"
              name="name"
              type="text"
              :required="showRegister"
              class="form-input"
              placeholder="John Doe"
            />
          </div>
          <div>
            <label for="department" class="form-label">Department</label>
            <input
              id="department"
              v-model="form.department"
              name="department"
              type="text"
              class="form-input"
              placeholder="Engineering"
            />
          </div>
          <div>
            <label for="position" class="form-label">Position</label>
            <input
              id="position"
              v-model="form.position"
              name="position"
              type="text"
              class="form-input"
              placeholder="Software Engineer"
            />
          </div>
        </div>

        <div class="space-y-4">
          <div>
            <label for="email" class="form-label">Email address</label>
            <input
              id="email"
              v-model="form.email"
              name="email"
              type="email"
              autocomplete="email"
              required
              class="form-input"
              placeholder="you@company.com"
            />
          </div>
          <div>
            <label for="password" class="form-label">Password</label>
            <input
              id="password"
              v-model="form.password"
              name="password"
              type="password"
              :autocomplete="showRegister ? 'new-password' : 'current-password'"
              required
              class="form-input"
            />
          </div>
          <div v-show="showRegister">
            <label for="password_confirmation" class="form-label"
              >Confirm Password</label
            >
            <input
              id="password_confirmation"
              v-model="form.password_confirmation"
              name="password_confirmation"
              type="password"
              autocomplete="new-password"
              :required="showRegister"
              class="form-input"
            />
          </div>
        </div>

        <div v-if="error" class="p-4 bg-red-50 rounded-md">
          <p class="text-sm text-red-800">{{ error }}</p>
        </div>

        <div class="space-y-3">
          <button
            type="submit"
            :disabled="authStore.isLoading"
            class="w-full btn-primary"
          >
            <span v-if="authStore.isLoading">Processing...</span>
            <span v-else>{{
              showRegister ? "Create Account" : "Sign In"
            }}</span>
          </button>

          <div class="relative">
            <div class="flex absolute inset-0 items-center">
              <div class="w-full border-t border-gray-300" />
            </div>
            <div class="flex relative justify-center text-sm">
              <span class="px-2 text-gray-500 bg-gray-50"
                >Or continue with</span
              >
            </div>
          </div>

          <a
            :href="`${baseURL}/auth/google`"
            class="flex justify-center items-center px-4 py-2 w-full text-sm font-medium text-gray-700 bg-white rounded-md border border-gray-300 shadow-sm hover:bg-gray-50"
          >
            <svg class="mr-2 w-5 h-5" viewBox="0 0 24 24">
              <path
                fill="#4285F4"
                d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"
              />
              <path
                fill="#34A853"
                d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"
              />
              <path
                fill="#FBBC05"
                d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"
              />
              <path
                fill="#EA4335"
                d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"
              />
            </svg>
            Sign in with Google
          </a>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref } from "vue";
import { useRouter } from "vue-router";
import { useAuthStore } from "../stores/auth";

const router = useRouter();
const authStore = useAuthStore();

const showRegister = ref(false);
const error = ref("");
const baseURL = window.location.origin;

const form = ref({
  name: "",
  email: "",
  password: "",
  password_confirmation: "",
  department: "",
  position: "",
});

const handleSubmit = async () => {
  error.value = "";

  try {
    if (showRegister.value) {
      await authStore.register(form.value);
    } else {
      await authStore.login({
        email: form.value.email,
        password: form.value.password,
      });
    }

    router.push("/dashboard");
  } catch (err) {
    if (err.response?.data?.message) {
      error.value = err.response.data.message;
    } else if (err.response?.data?.errors) {
      const errors = Object.values(err.response.data.errors).flat();
      error.value = errors.join(", ");
    } else {
      error.value = "An error occurred. Please try again.";
    }
  }
};

// Removed handleGoogleLogin - using direct href link instead to avoid Vue Router interference
</script>