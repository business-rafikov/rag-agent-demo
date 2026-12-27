<script setup>
import { ref } from 'vue'
import { sendRequest } from '../api'

const emit = defineEmits(['done'])
const name = ref('')
const password = ref('')
const error = ref('')
const isBusy = ref(false)

async function login() {
  isBusy.value = true
  error.value = ''
  try {
    await sendRequest('login', 'POST', { name: name.value, password: password.value })
    emit('done')
  } catch (e) {
    error.value = e.message
  }
  isBusy.value = false
}
</script>

<template>
  <form class="login card" @submit.prevent="login">
    <h1>Log in</h1>
    <p>This demo answers questions about the documents of an invented company.</p>
    <label>
      Name
      <input v-model="name" autocomplete="username" required autofocus />
    </label>
    <label>
      Password
      <input v-model="password" type="password" autocomplete="current-password" required />
    </label>
    <p v-if="error" class="notice bad" role="alert">{{ error }}</p>
    <button type="submit" class="primary" :disabled="isBusy">Log in</button>
  </form>
</template>
